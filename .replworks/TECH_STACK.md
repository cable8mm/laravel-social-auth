# TECH_STACK

## 1. Languages, runtimes, frameworks, and libraries

- PHP: `^8.3`.
- PHP extensions: `ext-openssl`, `ext-json`.
- Laravel components: `illuminate/support`, `illuminate/http`, `illuminate/database`, `illuminate/session`, `illuminate/encryption`, `illuminate/events`, `illuminate/auth`, `illuminate/routing`, `illuminate/validation`, `illuminate/view`: `^12.0|^13.0`.
- `firebase/php-jwt`: `^7.0`. Use for JWT signature verification and JWKS parsing.
- HTTP client: Laravel `Http` facade. `guzzlehttp/guzzle` MUST NOT be declared directly.
- Authentication: Laravel session authentication.
- UI: Blade with Tailwind CSS v4 utility classes. The host application builds Tailwind CSS.
- Browser code: JavaScript ES modules with `.d.ts` type files.
- `react`: provided by the host application. The package MUST NOT declare it. Only `resources/js/react.js` MUST import it.
- Workbench npm dev dependencies: Vite, Tailwind CSS, `react`, `react-dom`.
- Dev dependencies:
  - `orchestra/testbench`: `^10.11|^11.2`.
  - `orchestra/testbench-dusk`: `^10.11|^11.4`.
  - `laravel/dusk`: `^8.6`.
  - `phpunit/phpunit`: `^11.0`.
  - `laravel/pint`: `^1.18`.
  - `mockery/mockery`: `^1.6`.
- Node.js for JavaScript tests: 20.19 or later, no npm packages.
- A new dependency MUST be added to this section before it is added to the code.
- External service endpoints:
  - Google JWKS: `https://www.googleapis.com/oauth2/v3/certs`.
  - Google Identity Services SDK: `https://accounts.google.com/gsi/client`.
  - Kakao token: `https://kauth.kakao.com/oauth/token`.
  - Kakao profile: `https://kapi.kakao.com/v2/user/me`.
  - Kakao unlink: `https://kapi.kakao.com/v1/user/unlink`, with `Authorization: Bearer`.
  - Kakao JWKS: `https://kauth.kakao.com/.well-known/jwks.json`.
  - Kakao JS SDK: `https://t1.kakaocdn.net/kakao_js_sdk/2.7.2/kakao.min.js`.
  - Naver profile: `https://openapi.naver.com/v1/nid/me`.
  - Naver Login Plus agreement: `https://openapi.naver.com/v1/nid/agreement`.
  - Naver token revocation: `POST https://nid.naver.com/oauth2.0/revoke`, with `token_type_hint=access_token`.
  - Naver JS SDK: `https://static.nid.naver.com/js/naveridlogin_js_sdk_2.0.2.js`.
  - Apple authorization, token, and revoke: `https://appleid.apple.com`.
  - Apple JWKS: `https://appleid.apple.com/auth/keys`.
  - Apple JS SDK: `https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js`.
  - GitHub authorize: `https://github.com/login/oauth/authorize`.
  - GitHub token and refresh: `https://github.com/login/oauth/access_token`.
  - GitHub API: `https://api.github.com/user`, `/user/emails`, `/applications/{client_id}/grant`, the last with HTTP Basic authentication.

## 2. Framework- or tool-mandated paths and file names

- PSR-4: `Cable8mm\LaravelSocialAuth\` -> `src/`.
- PSR-4 (dev): `Cable8mm\LaravelSocialAuth\Tests\` -> `tests/`.
- Service provider: `Cable8mm\LaravelSocialAuth\SocialAuthServiceProvider`, registered in `composer.json` under `extra.laravel.providers`.
- Facade alias: `SocialAuth`, registered under `extra.laravel.aliases`.
- Configuration file: `config/social-auth.php`.
- Routes: `routes/web.php`.
- Translations: `lang/{en,ko}/`, namespace `social-auth`.
- Blade views: `resources/views/`, namespace `social-auth`; anonymous components in `resources/views/components/`.
- Automatically loaded migrations: `database/migrations/`.
- Publish-only migrations: `database/migrations/stubs/`. They MUST NOT be loaded automatically.
- Browser code imported from `vendor` by the host application: `resources/js/social-auth.js`, `resources/js/client.js`, `resources/js/react.js`. It MUST NOT be published.
- Tests: `tests/Unit/`, `tests/Feature/`, `tests/Browser/`, `tests/js/`.
- PHPUnit configuration: `phpunit.xml.dist`.
- Testbench configuration: `testbench.yaml`; Workbench application: `workbench/`.
- CI workflows: `.github/workflows/`.

## 3. Coding conventions

- Every PHP file MUST declare `strict_types=1`.
- PHP code MUST pass Laravel Pint with the `laravel` preset.
- Value objects MUST be `final` and use `readonly` properties.
- An abstraction MUST have two concrete uses.
- User-facing PHP strings MUST use `__('social-auth::messages.<key>')`, with the key in both `lang/en/messages.php` and `lang/ko/messages.php`.
- Blade copy MUST use `__('social-auth::views.<key>')`, with the key in both `lang/en/views.php` and `lang/ko/views.php`.
- Provider names in views and messages MUST use `ProviderLabel::for()`. `ucfirst()` MUST NOT be used in views.
- Blade views MUST be styled with Tailwind CSS utility classes only.
- Blade views MUST NOT contain a `<style>` block, and the package MUST NOT use `@apply`.
- Page background, fonts, and colors outside the package markup MUST NOT be set by the package.
- `resources/js/react.js` MUST use `createElement` and MUST NOT use JSX.

## 4. Testing rules

- PHP tests MUST use PHPUnit with `orchestra/testbench`, in-memory SQLite, and array session and cache drivers.
- PHP test files MUST be named `*Test.php` and placed in the `Unit` or `Feature` suite.
- Browser tests MUST use Laravel Dusk against the local Workbench application.
- JavaScript tests MUST use the built-in Node.js test runner and be named `*.test.mjs`.
- Kakao, Naver, Apple, and GitHub HTTP calls in the default suite MUST use `Http::fake()`.
- A fake response MUST have the shape of a recorded live response or of the Provider's documented schema.
- Google credential tests MUST sign a JWT with an RSA key generated at test time and serve the matching JWKS through `Http::fake()`.
- Live Provider authentication MUST NOT be part of the default suite.
- Commands that MUST pass:
  - `vendor/bin/phpunit`
  - `vendor/bin/pint --test`
  - `composer test:js`
  - `composer test:browser`, when a browser-visible flow changes.
- Coverage is not used.

## 5. Configuration rules

- All settings MUST be in `config/social-auth.php`.
- `env()` MUST be used only in `config/social-auth.php`.
- Provider secrets MUST come from environment variables.
- Environment variables:
  - Google: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_ONE_TAP`.
  - Kakao: `KAKAO_REST_API_KEY`, `KAKAO_JAVASCRIPT_KEY`, `KAKAO_CLIENT_SECRET`, `KAKAO_REDIRECT_URI`.
  - Naver: `NAVER_CLIENT_ID`, `NAVER_CLIENT_SECRET`, `NAVER_REDIRECT_URI`, `NAVER_LOGIN_PLUS`, `NAVER_TERMS_OF_SERVICE_CODE`, `NAVER_PRIVACY_POLICY_CODE`, `NAVER_MARKETING_CODE`.
  - Apple: `APPLE_CLIENT_ID`, `APPLE_TEAM_ID`, `APPLE_KEY_ID`, `APPLE_PRIVATE_KEY`, `APPLE_REDIRECT_URI`.
  - GitHub: `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`, `GITHUB_REDIRECT_URI`.
  - Package: `SOCIAL_AUTH_USER_MODEL`, `SOCIAL_AUTH_TABLE`, `SOCIAL_AUTH_CONNECT_REDIRECT`, `SOCIAL_AUTH_DISCONNECT_REDIRECT`, `SOCIAL_AUTH_FAILURE_REDIRECT`, `SOCIAL_AUTH_TERMS_URL`, `SOCIAL_AUTH_PRIVACY_URL`, `SOCIAL_AUTH_MARKETING_URL`.
- `name_mapping` and `nickname_mapping` MUST be set per Provider under `providers.*`.
- `nickname_generator` MUST accept `null`, a Closure, a `Class@method` string, or a class name.
- `email_verification_policy` MUST be `provider_email_verified` (default), `always_verified`, or `never_verified`.
- `consent.user_fields` maps each term key to a `users` column: `terms_of_service` -> `terms_accepted_at`, `privacy_policy` -> `privacy_policy_accepted_at`, `marketing` -> `marketing_accepted_at`. `null` turns storage of that value off.
- `consent.providers.naver.term_codes` maps Naver `termCode` values to term keys.
- A term `label` of `null` MUST use the translation `social-auth::views.consent.terms.<key>`.
- Invalid combinations MUST be rejected at boot by `SocialAuthServiceProvider::validateConfiguration()` with a translated `SocialAuthException::invalidConfiguration()`.
- `store_tokens=false` with `remote_revoke=true` MUST be rejected.
- Each invalid-combination rule MUST have a test in `tests/Unit/ConfigValidationTest.php`.
- Publish tags: `social-auth-lang` for translations, `social-auth-user-columns` for the nullable user-column migrations.
- The migration that makes `users.name` nullable MUST be a separate file from the migration that makes email and password nullable and adds the consent columns.

## 6. Build, packaging, and release rules

- Package manager: Composer. `composer.lock` MUST NOT be committed.
- Distribution: Packagist, as `cable8mm/laravel-social-auth`, type `library`.
- License: MIT.
- Releases: a GitHub release with a `v<semver>` tag.
- `CHANGELOG.md` is updated by the `update-changelog` workflow and MUST NOT be edited by hand.
- CI: GitHub Actions.
  - `run-tests`: PHPUnit on PHP 8.3, 8.4, and 8.5 with Laravel 12 and 13.
  - `code-style`: Laravel Pint.
- Development-only directories MUST be marked `export-ignore` in `.gitattributes`.
- The host application's Vite entry MUST import the browser code, and its Tailwind CSS entry MUST scan the package views.
- `php artisan social-auth:install` MUST publish the configuration and the user-column migrations and MUST NOT run migrations.

## 7. Security rules

- Access and refresh tokens MUST use the Eloquent `encrypted` cast.
- `access_token`, `refresh_token`, and `raw` MUST be in the model's `$hidden`.
- The session MUST be regenerated at sign-in with `Session::regenerate()`.
- Callback and connect routes MUST use the `throttle` middleware with the `rate_limit` settings.
- Connect, disconnect, and account deletion routes MUST use the `auth` middleware.
- State, nonce, and signature comparison MUST use `hash_equals()`.
- `SocialAuthException` messages MUST NOT contain Provider error details. The details MUST be available only through `providerError()` and `reason()`.

## 8. Non-goals

- Laravel Socialite, Socialite-based Provider extensions, and Socialite-shaped abstractions.
- Pest.
- API and token guards.
- A GitHub JavaScript SDK.
- GitHub OAuth Apps.
