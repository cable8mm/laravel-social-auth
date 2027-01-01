<?php

declare(strict_types=1);

namespace Cable8mm\LaravelSocialAuth\Http\Controllers\SocialAuth;

use Cable8mm\LaravelSocialAuth\Contracts\RegistrationConsentContract;
use Cable8mm\LaravelSocialAuth\Exceptions\SocialAuthException;
use Cable8mm\LaravelSocialAuth\Services\SocialLoginManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class SocialRegistrationController extends Controller
{
    public function __construct(
        private readonly SocialLoginManager $manager,
        private readonly RegistrationConsentContract $consent,
    ) {}

    public function create(Request $request): View|RedirectResponse|JsonResponse
    {
        $form = $this->manager->consentForm();

        if ($request->expectsJson()) {
            return $form === null
                ? response()->json(['error' => __('social-auth::messages.invalid_state')], 404)
                : response()->json($form);
        }

        if ($form === null) {
            return redirect()->to($this->manager->failureUrl());
        }

        // An application with its own consent screen may not have the layout the default view extends.
        $consentUrl = config('social-auth.redirects.registration_consent', '/social-auth/consent');
        if (trim((string) parse_url($consentUrl, PHP_URL_PATH), '/') !== trim($request->path(), '/')) {
            return redirect()->to($consentUrl);
        }

        return view('social-auth::consent', [
            'pending' => $this->manager->getPendingRegistration(),
            'terms' => $this->consent->allTerms(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $accepted = [];
        foreach ($request->all() as $key => $value) {
            if (str_starts_with($key, 'consent_')) {
                $accepted[substr($key, 8)] = (bool) $value;
            }
        }

        foreach (array_keys($this->consent->allTerms()) as $key) {
            if ($request->has($key)) {
                $accepted[$key] = (bool) $request->input($key);
            }
        }

        try {
            $result = $this->manager->completeRegistration($accepted);

            if ($request->expectsJson()) {
                return response()->json($result);
            }

            return redirect()->to($result['redirect']);
        } catch (SocialAuthException $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            // Missing consent keeps the pending registration, so the user can retry on the consent screen.
            // Any failure that cleared it cannot be retried there.
            return ($this->manager->hasPendingRegistration()
                ? redirect()->back()
                : redirect()->to($this->manager->failureUrl()))
                ->with('error', $e->getMessage());
        }
    }
}
