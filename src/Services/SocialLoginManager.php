<?php

declare(strict_types=1);

namespace Cable8mm\LaravelSocialAuth\Services;

use Cable8mm\LaravelSocialAuth\Contracts\NicknameGeneratorContract;
use Cable8mm\LaravelSocialAuth\Contracts\ProviderContract;
use Cable8mm\LaravelSocialAuth\Contracts\RegistrationConsentContract;
use Cable8mm\LaravelSocialAuth\Data\ProviderUser;
use Cable8mm\LaravelSocialAuth\Events\SocialAccountConnected;
use Cable8mm\LaravelSocialAuth\Events\SocialAccountDisconnected;
use Cable8mm\LaravelSocialAuth\Events\SocialUserDeleted;
use Cable8mm\LaravelSocialAuth\Events\SocialUserLoggedIn;
use Cable8mm\LaravelSocialAuth\Events\SocialUserRegistered;
use Cable8mm\LaravelSocialAuth\Exceptions\SocialAuthException;
use Cable8mm\LaravelSocialAuth\Models\SocialAccount;
use Cable8mm\LaravelSocialAuth\Providers\AppleProvider;
use Cable8mm\LaravelSocialAuth\Providers\GitHubProvider;
use Cable8mm\LaravelSocialAuth\Providers\GoogleProvider;
use Cable8mm\LaravelSocialAuth\Providers\KakaoProvider;
use Cable8mm\LaravelSocialAuth\Providers\NaverProvider;
use Cable8mm\LaravelSocialAuth\Support\ProviderLabel;
use Carbon\CarbonImmutable;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class SocialLoginManager
{
    /** @var array<string, ProviderContract> */
    private array $providers = [];

    public function __construct(
        private readonly SocialAccountService $accountService,
        private readonly RegistrationConsentContract $consentService,
        private readonly NicknameGeneratorContract $nicknameGenerator,
    ) {
        $this->bootProviders();
    }

    private function bootProviders(): void
    {
        $map = [
            'google' => GoogleProvider::class,
            'kakao' => KakaoProvider::class,
            'naver' => NaverProvider::class,
            'apple' => AppleProvider::class,
            'github' => GitHubProvider::class,
        ];

        foreach ($map as $name => $class) {
            $config = config("social-auth.providers.{$name}", []);
            $this->providers[$name] = new $class($config);
        }
    }

    public function provider(string $name): ProviderContract
    {
        if (! isset($this->providers[$name])) {
            throw SocialAuthException::providerNotFound($name);
        }

        return $this->providers[$name];
    }

    /**
     * @return list<string>
     */
    public function enabledProviders(): array
    {
        $order = config('social-auth.button_order', ['naver', 'kakao', 'google']);
        $enabled = [];

        foreach ($order as $name) {
            if (isset($this->providers[$name]) && $this->providers[$name]->isEnabled()) {
                $enabled[] = $name;
            }
        }

        // Include any enabled providers not in order
        foreach ($this->providers as $name => $provider) {
            if ($provider->isEnabled() && ! in_array($name, $enabled, true)) {
                $enabled[] = $name;
            }
        }

        return $enabled;
    }

    /**
     * Handle login / registration callback from provider.
     *
     * @param  array<string, mixed>  $payload
     * @return array{status: string, user?: Model, redirect?: string}
     */
    public function handleCallback(string $providerName, array $payload): array
    {
        $provider = $this->provider($providerName);

        if (! $provider->isEnabled()) {
            throw SocialAuthException::providerNotEnabled($providerName);
        }

        $providerUser = $this->verify($provider, $payload);

        // Existing linked account → login
        $existingAccount = $this->accountService->findByProvider(
            $providerUser->provider,
            $providerUser->providerId
        );

        if ($existingAccount !== null) {
            $user = $existingAccount->user;
            $this->accountService->updateTokens($existingAccount, $providerUser);
            $this->loginUser($user);
            event(new SocialUserLoggedIn($user, $existingAccount));

            return [
                'status' => 'logged_in',
                'user' => $user,
                'redirect' => $this->consumeIntendedUrl(),
            ];
        }

        // Do not expose the consent flow when this verified provider email
        // already belongs to a local account. Linking must be an explicit
        // action from that account's authenticated profile.
        if ($provider instanceof NaverProvider) {
            $providerUser = $provider->withProviderConsent($providerUser);
        }

        $this->ensureEmailIsAvailable($providerUser);

        $providerConsentTimestamps = $this->providerConsentTimestamps($providerUser);
        if ($providerConsentTimestamps !== null) {
            return $this->finishRegistration($providerUser, [], $providerConsentTimestamps);
        }

        // No automatic merge by email — always go to pending registration
        $this->storePendingRegistration($providerUser);

        return [
            'status' => 'pending_consent',
            'redirect' => config('social-auth.redirects.registration_consent', '/social-auth/consent'),
        ];
    }

    /**
     * Complete registration after consent.
     *
     * @param  array<string, bool>  $consents
     */
    public function completeRegistration(array $consents): array
    {
        $pending = $this->getPendingRegistration();
        if ($pending === null) {
            throw SocialAuthException::verificationFailed('unknown', 'No pending registration found');
        }

        if (! $this->consentService->validate($consents)) {
            throw SocialAuthException::consentRequired();
        }

        $providerUser = $this->hydrateProviderUser($pending);

        try {
            return $this->finishRegistration($providerUser, $consents);
        } catch (UniqueConstraintViolationException) {
            // Another request registered this email or linked this provider account after the callback.
            $this->clearPendingRegistration();

            throw $this->accountService->findByProvider($providerUser->provider, $providerUser->providerId) !== null
                ? SocialAuthException::accountAlreadyLinked($providerUser->provider)
                : SocialAuthException::emailAlreadyRegistered();
        }
    }

    /**
     * Remember the page from which social authentication was started.
     */
    public function rememberIntendedUrl(?string $url): void
    {
        // Kept apart from the intended URL: that one may be a page only signed-in users can open.
        $origin = $this->localUrl($url);
        if ($origin !== null) {
            Session::put($this->originKey(), $origin);
        }

        $middlewareUrl = Session::get('url.intended');
        if (is_string($middlewareUrl) && $middlewareUrl !== '') {
            $url = $middlewareUrl;
        }

        $url = $this->localUrl($url);
        if ($url === null) {
            return;
        }

        Session::put(
            config('social-auth.session.intended', 'social_auth.intended'),
            $url,
        );
    }

    /**
     * Where a failed login or sign-up goes: the page it started from when the application asks for that.
     */
    public function failureUrl(): string
    {
        $failure = config('social-auth.redirects.failure', '/login');
        $origin = Session::pull($this->originKey());

        return config('social-auth.redirects.failure_returns_to_origin', false) && is_string($origin)
            ? $origin
            : $failure;
    }

    /**
     * Reduce a URL to a path on this host, or null when it is not one.
     */
    private function localUrl(?string $url): ?string
    {
        // Browsers read a backslash as a slash and drop control characters, so "/\\host" would leave the site.
        if (! is_string($url) || $url === '' || preg_match('/[\x00-\x1F\\\\]/', $url) === 1) {
            return null;
        }

        $parsed = parse_url($url);
        if ($parsed === false) {
            return null;
        }

        if (isset($parsed['host'])) {
            if ($parsed['host'] !== request()->getHost()) {
                return null;
            }

            $url = ($parsed['path'] ?? '/')
                .(isset($parsed['query']) ? '?'.$parsed['query'] : '')
                .(isset($parsed['fragment']) ? '#'.$parsed['fragment'] : '');
        }

        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        // Pages rendered on the consent screen (e.g. the layout's One Tap)
        // must not replace the page the sign-up started from.
        $consentPath = parse_url(config('social-auth.redirects.registration_consent', '/social-auth/consent'), PHP_URL_PATH);
        if (rtrim((string) parse_url($url, PHP_URL_PATH), '/') === rtrim((string) $consentPath, '/')) {
            return null;
        }

        return $url;
    }

    private function originKey(): string
    {
        return config('social-auth.session.origin', 'social_auth.origin');
    }

    /**
     * Consume the intended URL after successful login or registration.
     */
    public function consumeIntendedUrl(): string
    {
        Session::forget($this->originKey());

        $url = Session::pull(config('social-auth.session.intended', 'social_auth.intended'))
            ?? Session::pull('url.intended');

        return is_string($url) && $url !== ''
            ? $url
            : config('social-auth.redirects.login_success', '/');
    }

    /**
     * Connect a social account to the currently authenticated user.
     *
     * @param  array<string, mixed>  $payload
     */
    public function connect(string $providerName, array $payload, Model $user): SocialAccount
    {
        $provider = $this->provider($providerName);

        if (! $provider->isEnabled()) {
            throw SocialAuthException::providerNotEnabled($providerName);
        }

        $providerUser = $this->verify($provider, $payload);

        // Already connected to this user?
        if ($this->accountService->findForUser($user, $providerName) !== null) {
            throw SocialAuthException::alreadyConnected($providerName);
        }

        // Linked to someone else?
        $this->accountService->ensureNotLinkedToOtherUser($providerUser, $user);

        $account = $this->accountService->createForUser($user, $providerUser);
        event(new SocialAccountConnected($account, $user));

        return $account;
    }

    /**
     * Disconnect a social account from the user.
     */
    public function disconnect(string $providerName, Model $user): void
    {
        $account = $this->accountService->findForUser($user, $providerName);

        if ($account === null) {
            throw SocialAuthException::notConnected($providerName);
        }

        if (! $this->accountService->canDisconnect($user, $account)) {
            throw SocialAuthException::cannotDisconnectLastMethod();
        }

        $remoteRevoked = $this->attemptRemoteRevoke($account);

        $this->accountService->delete($account);
        event(new SocialAccountDisconnected($account, $user, $remoteRevoked));
    }

    /**
     * Delete the user with every connected social account, then unlink those accounts at their providers.
     *
     * Unlike disconnect, this also works for the last login method. The application's own data is its
     * responsibility: use foreign keys or the User model's "deleting" event, which can also return
     * false to refuse the deletion.
     *
     * @return array<string, bool> provider => whether the provider confirmed the revoke
     */
    public function deleteUser(Model $user): array
    {
        $userId = $user->getKey();
        $accounts = $this->accountService->listForUser($user);
        $guard = Auth::guard();
        $isCurrentUser = $guard instanceof StatefulGuard && $guard->id() !== null && $user->is($guard->user());

        DB::transaction(function () use ($user, $accounts): void {
            // Not left to the foreign key: a soft-deleted user would keep the accounts and block a new sign-up.
            foreach ($accounts as $account) {
                $this->accountService->delete($account);
            }

            if ($user->delete() !== true) {
                throw SocialAuthException::accountDeletionRefused();
            }
        });

        if ($isCurrentUser) {
            // SessionGuard::logout() saves a new remember token, which would insert the deleted user again.
            $guard instanceof SessionGuard ? $guard->logoutCurrentDevice() : $guard->logout();
            Session::invalidate();
            Session::regenerateToken();
        }

        // After the local deletion, so a refused deletion leaves the provider connections as they were.
        $remoteRevoked = [];
        foreach ($accounts as $account) {
            $remoteRevoked[$account->provider] = $this->attemptRemoteRevoke($account);
        }

        event(new SocialUserDeleted($userId, $remoteRevoked));

        return $remoteRevoked;
    }

    /**
     * Follow a provider that already ended the connection: delete the user who has no other way to sign in,
     * or else only the social account. An application that refuses the deletion keeps both, without the tokens.
     */
    public function endConnection(SocialAccount $account): void
    {
        $user = $account->user;

        if ($user === null || $this->accountService->hasOtherLoginMethod($user)) {
            $this->accountService->delete($account);

            return;
        }

        // The tokens ended with the connection, so there is nothing left to revoke at the provider.
        $this->accountService->clearTokens($account);

        try {
            $this->deleteUser($user);
        } catch (SocialAuthException) {
            // Sending the report again would not change the decision of the application.
        }
    }

    /**
     * What an application's own consent screen needs, or null when no registration is pending.
     *
     * @return array{provider: string, provider_label: string, terms: list<array{key: string, label: string, url: ?string, required: bool}>, submit_url: string}|null
     */
    public function consentForm(): ?array
    {
        $pending = $this->getPendingRegistration();
        if ($pending === null) {
            return null;
        }

        $terms = [];
        foreach ($this->consentService->allTerms() as $key => $term) {
            $translation = 'social-auth::views.consent.terms.'.$key;
            $terms[] = [
                'key' => $key,
                'label' => $term['label'] ?? (Lang::has($translation) ? __($translation) : $key),
                'url' => $term['url'] ?? null,
                'required' => in_array($key, $this->consentService->requiredTerms(), true),
            ];
        }

        // Only these fields: the pending registration also holds the profile and the tokens.
        return [
            'provider' => $pending['provider'],
            'provider_label' => ProviderLabel::for($pending['provider']),
            'terms' => $terms,
            'submit_url' => route('social-auth.consent.submit', absolute: false),
        ];
    }

    /**
     * Public settings for resources/js/client.js. Apple renders its own button and is left out.
     *
     * @return array{state_url: string, providers: list<array<string, mixed>>}
     */
    public function clientConfig(): array
    {
        $providers = [];

        foreach ($this->enabledProviders() as $name) {
            if (! in_array($name, ['kakao', 'naver', 'google', 'github'], true)) {
                continue;
            }

            $provider = $this->provider($name);
            $config = $provider->getConfig();

            $providers[] = [
                'name' => $name,
                'label' => ProviderLabel::for($name),
                'button_labels' => [
                    'login' => __("social-auth::views.buttons.{$name}.login"),
                    'register' => __("social-auth::views.buttons.{$name}.register"),
                    'connect' => __("social-auth::views.buttons.{$name}.connect"),
                ],
                'client_id' => $config['js_client_id'] ?? $provider->getClientId(),
                'sdk_url' => $provider->getJsSdkUrl() ?: null,
                'authorize_url' => $config['authorize_url'] ?? null,
                'redirect_url' => ($config['redirect'] ?? null) ?: route('social-auth.callback', $name),
                // Google signs in on the page, with a nonce in place of the state.
                ...($name === 'google' ? [
                    'nonce_url' => route('social-auth.nonce', absolute: false),
                    'callback_url' => route('social-auth.callback', $name, absolute: false),
                    'connect_url' => route('social-auth.connect', $name, absolute: false),
                ] : []),
            ];
        }

        return [
            'state_url' => route('social-auth.state', absolute: false),
            'providers' => $providers,
        ];
    }

    public function generateNonce(): string
    {
        $nonce = Str::random(32);
        Session::put(config('social-auth.session.nonce', 'social_auth.nonce'), $nonce);

        return $nonce;
    }

    public function generateState(): string
    {
        $state = Str::random(40);
        Session::put(config('social-auth.session.state', 'social_auth.state'), $state);

        return $state;
    }

    public function storePendingRegistration(ProviderUser $providerUser): void
    {
        Session::put(
            config('social-auth.session.pending_registration', 'social_auth.pending_registration'),
            $providerUser->toArray()
        );
    }

    public function getPendingRegistration(): ?array
    {
        return Session::get(
            config('social-auth.session.pending_registration', 'social_auth.pending_registration')
        );
    }

    public function clearPendingRegistration(): void
    {
        Session::forget(
            config('social-auth.session.pending_registration', 'social_auth.pending_registration')
        );
    }

    public function hasPendingRegistration(): bool
    {
        return $this->getPendingRegistration() !== null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function verify(ProviderContract $provider, array $payload): ProviderUser
    {
        $providerUser = $provider->verify($payload);

        // Dropped here so the profile never reaches the session or the database.
        return config('social-auth.store_profile', true) ? $providerUser : $providerUser->withoutProfile();
    }

    private function attemptRemoteRevoke(SocialAccount $account): bool
    {
        if (! config('social-auth.remote_revoke', false) || ! $account->access_token) {
            return false;
        }

        try {
            return $this->provider($account->provider)->revoke($account);
        } catch (\Throwable) {
            // The local removal does not depend on the provider.
            return false;
        }
    }

    private function ensureEmailIsAvailable(ProviderUser $providerUser): void
    {
        if ($providerUser->email === null || $providerUser->email === '') {
            return;
        }

        $userModel = config('social-auth.user_model');

        if ($userModel::query()->where('email', $providerUser->email)->exists()) {
            $this->clearPendingRegistration();

            throw SocialAuthException::emailAlreadyRegistered();
        }
    }

    /**
     * @return array<string, CarbonImmutable>|null
     */
    private function providerConsentTimestamps(ProviderUser $providerUser): ?array
    {
        $config = config("social-auth.consent.providers.{$providerUser->provider}", []);
        if (! is_array($config) || ! ($config['enabled'] ?? false)) {
            return null;
        }

        $termCodes = is_array($config['term_codes'] ?? null) ? $config['term_codes'] : [];
        $agreements = $providerUser->consents;
        $timestamps = [];

        foreach ($this->consentService->allTerms() as $term => $definition) {
            $termCode = $termCodes[$term] ?? null;
            if (! is_string($termCode) || $termCode === '') {
                if ($definition['required'] ?? false) {
                    throw SocialAuthException::providerConsentRequired($providerUser->provider);
                }

                continue;
            }

            $agreeDate = $agreements[$termCode] ?? null;
            if (! is_string($agreeDate) || $agreeDate === '') {
                if ($definition['required'] ?? false) {
                    throw SocialAuthException::providerConsentRequired($providerUser->provider);
                }

                continue;
            }

            try {
                $timestamps[$term] = $this->parseProviderConsentDate($agreeDate);
            } catch (\Throwable) {
                throw SocialAuthException::providerConsentRequired($providerUser->provider);
            }
        }

        return $timestamps;
    }

    private function parseProviderConsentDate(string $agreeDate): CarbonImmutable
    {
        foreach (['h:i:s.v A m/d/Y', 'h:i:s A m/d/Y'] as $format) {
            $parsed = CarbonImmutable::createFromFormat($format, $agreeDate);
            if ($parsed !== false) {
                return $parsed;
            }
        }

        return CarbonImmutable::parse($agreeDate);
    }

    /**
     * @param  array<string, bool>  $consents
     * @param  array<string, CarbonImmutable>  $consentTimestamps
     * @return array{status: string, user: Model, social_account: SocialAccount|null, redirect: string}
     */
    private function finishRegistration(
        ProviderUser $providerUser,
        array $consents,
        array $consentTimestamps = [],
    ): array {
        // Double-check not linked in the meantime; a pending registration for a linked account cannot complete.
        try {
            $this->accountService->ensureNotLinkedToOtherUser($providerUser);
        } catch (SocialAuthException $e) {
            $this->clearPendingRegistration();

            throw $e;
        }

        $user = DB::transaction(function () use ($providerUser, $consents, $consentTimestamps) {
            $user = $this->createUser($providerUser, $consents, $consentTimestamps);
            $account = $this->accountService->createForUser($user, $providerUser);
            $eventConsents = $consents;
            foreach (array_keys($consentTimestamps) as $term) {
                $eventConsents[$term] = true;
            }
            event(new SocialUserRegistered($user, $account, $eventConsents));

            return $user;
        });

        $this->clearPendingRegistration();
        $this->loginUser($user);

        $account = $this->accountService->findByProvider($providerUser->provider, $providerUser->providerId);

        return [
            'status' => 'registered',
            'user' => $user,
            'social_account' => $account,
            'redirect' => $this->consumeIntendedUrl(),
        ];
    }

    /**
     * @param  array<string, bool>  $consents
     */
    private function createUser(ProviderUser $providerUser, array $consents, array $consentTimestamps = []): Model
    {
        $userModel = config('social-auth.user_model');
        $provider = $this->provider($providerUser->provider);
        $mapped = $provider->mapProfile($providerUser);

        $nickname = $mapped['nickname'] ?? null;
        if (empty($nickname)) {
            $nickname = $this->nicknameGenerator->generate($providerUser);
        }

        $emailVerifiedAt = null;
        $policy = config('social-auth.email_verification_policy', 'provider_email_verified');

        if ($providerUser->email) {
            $emailVerifiedAt = match ($policy) {
                'always_verified' => now(),
                'never_verified' => null,
                default => $providerUser->emailVerified ? now() : null,
            };
        }

        /** @var Model $user */
        $user = $userModel::query()->create([
            // No provider name stays null; a default name is the application's decision.
            'name' => $mapped['name'] ?? null,
            'email' => $providerUser->email,
            'password' => null,
            'nickname' => $nickname,
        ]);

        // Without a verified email nothing is written, so applications that keep no email need no such column.
        $userFields = $emailVerifiedAt === null ? [] : ['email_verified_at' => $emailVerifiedAt];

        foreach (config('social-auth.consent.user_fields', []) as $term => $field) {
            if (is_string($field) && $field !== '') {
                $userFields[$field] = $consentTimestamps[$term]
                    ?? (! empty($consents[$term]) ? now() : null);
            }
        }

        // Security-sensitive fields and consent fields are commonly guarded
        // by Laravel application's User model. Persist the package's explicit
        // decisions without relying on $fillable.
        $user->forceFill($userFields)->save();

        return $user;
    }

    private function loginUser(Model $user): void
    {
        /** @var StatefulGuard $guard */
        $guard = Auth::guard();
        $guard->login($user, true);
        Session::regenerate();
    }

    private function hydrateProviderUser(array $data): ProviderUser
    {
        $expiresAt = null;
        if (! empty($data['token_expires_at'])) {
            $expiresAt = new \DateTimeImmutable($data['token_expires_at']);
        }

        return new ProviderUser(
            provider: $data['provider'],
            providerId: $data['provider_id'],
            email: $data['email'] ?? null,
            emailVerified: (bool) ($data['email_verified'] ?? false),
            name: $data['name'] ?? null,
            nickname: $data['nickname'] ?? null,
            avatar: $data['avatar'] ?? null,
            accessToken: $data['access_token'] ?? null,
            refreshToken: $data['refresh_token'] ?? null,
            tokenExpiresAt: $expiresAt,
            raw: $data['raw'] ?? [],
            consents: $data['consents'] ?? [],
        );
    }
}
