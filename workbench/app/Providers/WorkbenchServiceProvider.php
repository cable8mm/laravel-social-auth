<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Cable8mm\LaravelSocialAuth\Events\SocialAccountDisconnected;
use Cable8mm\LaravelSocialAuth\Events\SocialLoginFailed;
use Cable8mm\LaravelSocialAuth\Events\SocialUserDeleted;
use Cable8mm\LaravelSocialAuth\Exceptions\SocialAuthException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;
use Workbench\App\Http\Middleware\ApplyPlaygroundOptions;
use Workbench\App\Http\Middleware\RecordNotification;
use Workbench\App\Models\User;

class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Before the package registers its routes.
        Config::set('social-auth.account_deletion', true);
        Config::set('social-auth.routes.webhook_middleware', [RecordNotification::class]);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Config::set('cache.default', 'array');
        Config::set('social-auth.delete_user_on_kakao_unlink', true);
        Config::set('social-auth.user_model', User::class);
        Config::set('auth.providers.users.model', User::class);

        Route::pushMiddlewareToGroup('web', ApplyPlaygroundOptions::class);

        Event::listen(function (SocialUserDeleted $event): void {
            Log::info('social-auth user deleted', ['remote_revoked' => $event->remoteRevoked]);
            Session::flash('deletion', $event->remoteRevoked);
        });

        // Record redacted provider error details for live-boundary verification.
        Event::listen(function (SocialAccountDisconnected $event): void {
            Log::info('social-auth disconnected', [
                'provider' => $event->socialAccount->provider,
                'remote_revoked' => $event->remoteRevoked,
            ]);
        });

        Event::listen(function (SocialLoginFailed $event): void {
            $exception = $event->exception;

            Log::warning('social-auth login failed', [
                'provider' => $event->provider,
                'reason' => $event->reason,
                'technical_reason' => $exception instanceof SocialAuthException ? $exception->reason() : null,
                'provider_error' => $exception instanceof SocialAuthException ? $exception->providerError()?->toArray() : null,
            ]);
        });

        if (! app()->environment('testing')) {
            return;
        }

        $env = static fn (string $key, string $fallback): string => (string) (getenv($key) ?: env($key, $fallback));

        Config::set('social-auth.providers.google.enabled', true);
        Config::set('social-auth.providers.google.client_id', $env('GOOGLE_CLIENT_ID', 'dusk-google-client-id'));
        Config::set('social-auth.providers.kakao.enabled', true);
        Config::set('social-auth.providers.kakao.client_id', $env('KAKAO_REST_API_KEY', 'dusk-kakao-client-id'));
        Config::set('social-auth.providers.kakao.js_client_id', $env('KAKAO_JAVASCRIPT_KEY', 'dusk-kakao-javascript-key'));
        Config::set('social-auth.providers.naver.enabled', true);
        Config::set('social-auth.providers.naver.client_id', $env('NAVER_CLIENT_ID', 'dusk-naver-client-id'));
        Config::set(
            'social-auth.consent.providers.naver.enabled',
            filter_var($env('NAVER_LOGIN_PLUS', 'false'), FILTER_VALIDATE_BOOLEAN),
        );
        Config::set(
            'social-auth.consent.providers.naver.term_codes.terms_of_service',
            $env('NAVER_TERMS_OF_SERVICE_CODE', ''),
        );
        Config::set(
            'social-auth.consent.providers.naver.term_codes.privacy_policy',
            $env('NAVER_PRIVACY_POLICY_CODE', ''),
        );
        Config::set(
            'social-auth.consent.providers.naver.term_codes.marketing',
            $env('NAVER_MARKETING_CODE', ''),
        );
        // GitHub is enabled only for live verification, when real GitHub App keys are present.
        if ($env('GITHUB_CLIENT_ID', '') !== '' && $env('GITHUB_CLIENT_SECRET', '') !== '') {
            Config::set('social-auth.providers.github.enabled', true);
            Config::set('social-auth.providers.github.client_id', $env('GITHUB_CLIENT_ID', ''));
            Config::set('social-auth.providers.github.client_secret', $env('GITHUB_CLIENT_SECRET', ''));
            Config::set('social-auth.providers.github.redirect', $env('GITHUB_REDIRECT_URI', ''));
        }
        Config::set('social-auth.button_order', ['naver', 'kakao', 'google', 'github']);
    }
}
