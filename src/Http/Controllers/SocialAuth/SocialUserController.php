<?php

declare(strict_types=1);

namespace Cable8mm\LaravelSocialAuth\Http\Controllers\SocialAuth;

use Cable8mm\LaravelSocialAuth\Exceptions\SocialAuthException;
use Cable8mm\LaravelSocialAuth\Services\SocialLoginManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class SocialUserController extends Controller
{
    public function __construct(
        private readonly SocialLoginManager $manager,
    ) {}

    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if ($user === null) {
            throw SocialAuthException::unauthenticated();
        }

        try {
            $this->manager->deleteUser($user);
        } catch (SocialAuthException $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return redirect()->back(303)->with('error', $e->getMessage());
        }

        $redirect = config('social-auth.redirects.account_deleted', '/');

        if ($request->expectsJson()) {
            return response()->json(['status' => 'deleted', 'redirect' => $redirect]);
        }

        // 303 makes the browser follow a DELETE with a GET.
        return redirect()->to($redirect, 303)->with('success', __('social-auth::messages.account_deleted'));
    }
}
