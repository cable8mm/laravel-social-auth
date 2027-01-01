<?php

declare(strict_types=1);
use App\Models\User;
use Cable8mm\LaravelSocialAuth\Models\SocialAccount;

return [

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    */
    'user_model' => env('SOCIAL_AUTH_USER_MODEL', User::class),

    /*
    |--------------------------------------------------------------------------
    | Social Account Model
    |--------------------------------------------------------------------------
    */
    'social_account_model' => SocialAccount::class,

    /*
    |--------------------------------------------------------------------------
    | Social Accounts Table
    |--------------------------------------------------------------------------
    */
    'table' => env('SOCIAL_AUTH_TABLE', 'social_accounts'),

    /*
    |--------------------------------------------------------------------------
    | Providers
    |--------------------------------------------------------------------------
    */
    'providers' => [

        'google' => [
            'enabled' => (bool) env('GOOGLE_CLIENT_ID'),
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'), // optional for GIS JWT flow
            'one_tap' => (bool) env('GOOGLE_ONE_TAP', false),
            'js_sdk_url' => 'https://accounts.google.com/gsi/client',
            'name_mapping' => 'name', // maps provider name field → users.name
            'nickname_mapping' => null, // use nickname generator
        ],

        'kakao' => [
            'enabled' => (bool) env('KAKAO_JAVASCRIPT_KEY') && (bool) env('KAKAO_REST_API_KEY'),
            'client_id' => env('KAKAO_REST_API_KEY'),
            'js_client_id' => env('KAKAO_JAVASCRIPT_KEY'),
            'client_secret' => env('KAKAO_CLIENT_SECRET'),
            'redirect' => env('KAKAO_REDIRECT_URI'),
            'js_sdk_url' => 'https://t1.kakaocdn.net/kakao_js_sdk/2.7.2/kakao.min.js',
            'name_mapping' => null, // Kakao name is not auto-mapped
            'nickname_mapping' => null,
        ],

        'naver' => [
            'enabled' => (bool) env('NAVER_CLIENT_ID') && (bool) env('NAVER_CLIENT_SECRET'),
            'client_id' => env('NAVER_CLIENT_ID'),
            'client_secret' => env('NAVER_CLIENT_SECRET'),
            'redirect' => env('NAVER_REDIRECT_URI'),
            'js_sdk_url' => 'https://static.nid.naver.com/js/naveridlogin_js_sdk_2.0.2.js',
            'name_mapping' => 'name',
            'nickname_mapping' => 'nickname',
        ],

        'apple' => [
            'enabled' => (bool) env('APPLE_CLIENT_ID')
                && (bool) env('APPLE_TEAM_ID')
                && (bool) env('APPLE_KEY_ID')
                && (bool) env('APPLE_PRIVATE_KEY')
                && (bool) env('APPLE_REDIRECT_URI'),
            'client_id' => env('APPLE_CLIENT_ID'),
            'team_id' => env('APPLE_TEAM_ID'),
            'key_id' => env('APPLE_KEY_ID'),
            'private_key' => env('APPLE_PRIVATE_KEY'),
            'redirect' => env('APPLE_REDIRECT_URI'),
            'js_sdk_url' => 'https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js',
            'name_mapping' => 'name',
            'nickname_mapping' => null,
        ],

        'github' => [
            'enabled' => (bool) env('GITHUB_CLIENT_ID') && (bool) env('GITHUB_CLIENT_SECRET'),
            'client_id' => env('GITHUB_CLIENT_ID'),
            'client_secret' => env('GITHUB_CLIENT_SECRET'),
            'redirect' => env('GITHUB_REDIRECT_URI'),
            // GitHub App: grant "Email addresses" (read) under Account permissions; scopes do not apply.
            'authorize_url' => 'https://github.com/login/oauth/authorize',
            'name_mapping' => 'name',
            'nickname_mapping' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Button Order
    |--------------------------------------------------------------------------
    */
    'button_order' => ['naver', 'kakao', 'google', 'github', 'apple'],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    */
    'routes' => [
        'prefix' => 'social-auth',
        'middleware' => ['web'],
        'webhook_middleware' => [],
    ],

    'webhooks' => [
        'google' => [
            'jwks_url' => 'https://www.googleapis.com/oauth2/v3/certs',
        ],
        'kakao' => [
            'jwks_url' => 'https://kauth.kakao.com/.well-known/jwks.json',
        ],
        'apple' => [
            'jwks_url' => 'https://appleid.apple.com/auth/keys',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Redirects
    |--------------------------------------------------------------------------
    */
    'redirects' => [
        'login_success' => '/',
        'registration_consent' => '/social-auth/consent',
        'connect_success' => env('SOCIAL_AUTH_CONNECT_REDIRECT', '/profile'),
        'disconnect_success' => env('SOCIAL_AUTH_DISCONNECT_REDIRECT', '/profile'),
        'failure' => env('SOCIAL_AUTH_FAILURE_REDIRECT', '/login'),
        // true: a failed login or sign-up returns to the page it started from; 'failure' is the fallback.
        'failure_returns_to_origin' => false,
        'account_deleted' => '/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Terms / Consent
    |--------------------------------------------------------------------------
    */
    'consent' => [
        'layout' => 'layouts.app',
        // Provider-managed consent is opt-in. Each provider owns its term
        // codes, so applications must map them to the local consent keys.
        'providers' => [
            'naver' => [
                'enabled' => (bool) env('NAVER_LOGIN_PLUS', false),
                'term_codes' => [
                    'terms_of_service' => env('NAVER_TERMS_OF_SERVICE_CODE'),
                    'privacy_policy' => env('NAVER_PRIVACY_POLICY_CODE'),
                    'marketing' => env('NAVER_MARKETING_CODE'),
                ],
            ],
        ],
        'user_fields' => [
            'terms_of_service' => 'terms_accepted_at',
            'privacy_policy' => 'privacy_policy_accepted_at',
            'marketing' => 'marketing_accepted_at',
        ],
        // A null label uses the package translation (social-auth::views.consent.terms.<key>).
        'required_terms' => [
            'terms_of_service' => [
                'label' => null,
                'url' => env('SOCIAL_AUTH_TERMS_URL', '/terms'),
                'required' => true,
            ],
            'privacy_policy' => [
                'label' => null,
                'url' => env('SOCIAL_AUTH_PRIVACY_URL', '/privacy'),
                'required' => true,
            ],
        ],
        'optional_terms' => [
            'marketing' => [
                'label' => null,
                'url' => env('SOCIAL_AUTH_MARKETING_URL', null),
                'required' => false,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Verification Policy
    |--------------------------------------------------------------------------
    |
    | provider_email_verified (default): trust provider's verified flag
    | always_verified: set email_verified_at whenever email exists
    | never_verified: always leave email_verified_at null
    |
    */
    'email_verification_policy' => 'provider_email_verified',

    /*
    |--------------------------------------------------------------------------
    | Nickname Generator
    |--------------------------------------------------------------------------
    |
    | Can be:
    | - null (uses default: user_ + random)
    | - Closure (bound at runtime)
    | - class implementing NicknameGeneratorContract
    | - 'App\Models\User@generateNickname' style method
    |
    */
    'nickname_generator' => null,

    /*
    |--------------------------------------------------------------------------
    | Token Storage
    |--------------------------------------------------------------------------
    */
    'store_tokens' => true,

    /*
    |--------------------------------------------------------------------------
    | Profile Storage
    |--------------------------------------------------------------------------
    |
    | When false, only the provider and the provider's user ID are kept, with
    | the tokens if store_tokens is on. Email, name, nickname, avatar, and the
    | raw response never reach the session or the database.
    |
    */
    'store_profile' => true,

    /*
    |--------------------------------------------------------------------------
    | Remote Revoke
    |--------------------------------------------------------------------------
    |
    | When true, disconnect will attempt to revoke the token at the provider.
    | Requires store_tokens = true. Invalid combination is blocked at boot.
    |
    */
    'remote_revoke' => true,

    /*
    |--------------------------------------------------------------------------
    | Protect Last Login Method
    |--------------------------------------------------------------------------
    */
    'protect_last_login_method' => true,

    /*
    |--------------------------------------------------------------------------
    | Account Deletion
    |--------------------------------------------------------------------------
    |
    | When true, DELETE /social-auth/account lets signed-in users delete their
    | own user record. Off by default because it cannot be undone.
    | SocialAuth::deleteUser($user) works either way.
    |
    */
    'account_deletion' => false,

    /*
    |--------------------------------------------------------------------------
    | Delete the User after a Disconnect at Kakao
    |--------------------------------------------------------------------------
    |
    | When true, a verified Kakao notification that a user disconnected the app
    | or closed the Kakao account deletes the local user as deleteUser() does.
    | A user with another login method only loses the Kakao connection.
    | Needs the account status webhook of Kakao. Off by default because it
    | cannot be undone.
    |
    */
    'delete_user_on_kakao_unlink' => false,

    /*
    |--------------------------------------------------------------------------
    | Session Keys
    |--------------------------------------------------------------------------
    */
    'session' => [
        'pending_registration' => 'social_auth.pending_registration',
        'nonce' => 'social_auth.nonce',
        'state' => 'social_auth.state',
        'intended' => 'social_auth.intended',
        'origin' => 'social_auth.origin',
        'connect_intent' => 'social_auth.connect_intent',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    */
    'rate_limit' => [
        'callback' => '10,1', // 10 attempts per minute
        'connect' => '10,1',
    ],

];
