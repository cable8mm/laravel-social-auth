# cable8mm/laravel-social-auth

[![code-style](https://github.com/cable8mm/laravel-social-auth/actions/workflows/code-style.yml/badge.svg)](https://github.com/cable8mm/laravel-social-auth/actions/workflows/code-style.yml)
[![run-tests](https://github.com/cable8mm/laravel-social-auth/actions/workflows/run-tests.yml/badge.svg)](https://github.com/cable8mm/laravel-social-auth/actions/workflows/run-tests.yml)
![PHP Version](https://img.shields.io/packagist/dependency-v/cable8mm/laravel-social-auth/php)
![Laravel Version](https://img.shields.io/badge/laravel-%5E12.0%7C%5E13.0-orange?style=flat&logo=laravel)
![Packagist Version](https://img.shields.io/packagist/v/cable8mm/laravel-social-auth)
![Packagist Downloads](https://img.shields.io/packagist/dt/cable8mm/laravel-social-auth)
![Packagist License](https://img.shields.io/packagist/l/cable8mm/laravel-social-auth)

Laravel SNS 인증 패키지 (Google GIS · Kakao JS SDK · Naver JS SDK · Sign in with Apple · GitHub App).  
**Socialite를 사용하지 않습니다.** 서버에서 credential/token을 직접 검증합니다.

![workbench](docs/assets/workbench.png)

## 왜 이 패키지를 사용하는가

Laravel에서 SNS 로그인을 구현할 때 보통 `laravel/socialite`를 사용합니다. Socialite는 서버 중심의 OAuth redirect 흐름을 일관된 방식으로 제공하지만, provider가 제공하는 모바일·브라우저 전용 로그인 UX를 그대로 활용하기에는 한계가 있습니다.

예를 들어 카카오나 네이버의 공식 JavaScript SDK를 사용하면 모바일에서 다음과 같은 흐름을 사용할 수 있습니다.

- 카카오톡이나 네이버 앱이 설치되어 있으면 앱 인증으로 전환
- 앱이 없거나 전환할 수 없으면 웹 로그인으로 fallback
- 사용자가 카카오 계정의 아이디나 비밀번호를 직접 입력하지 않아도 인증 가능

서버 redirect 중심의 로그인에서는 이런 앱 전환이 provider의 공식 JS SDK만큼 자연스럽게 동작하지 않을 수 있습니다. 특히 모바일 사용자는 카카오 계정의 로그인 아이디 자체를 모르는 경우도 많습니다.

Google도 마찬가지로 일반 OAuth redirect 대신 Google Identity Services(GIS)의 버튼과 One Tap을 사용할 수 있습니다. Google 계정 선택 UI를 현재 화면에 표시하고, 로그인 상태에 따라 One Tap을 시도하려면 브라우저에서 GIS를 직접 실행해야 합니다.

이 패키지는 다음 구조를 사용합니다.

```text
브라우저 공식 JS SDK
        ↓ credential / authorization code
Laravel 서버 검증 및 provider REST API 교환
        ↓
Laravel session 로그인
```

즉, 사용성은 provider의 공식 JS SDK에 맡기고, 인증 결과 검증과 사용자·SNS 계정 연결은 Laravel 서버에서 처리합니다. 그 대신 provider마다 SDK와 응답 형식이 다르므로 Socialite보다 설정과 구현이 provider별로 구체적이라는 trade-off가 있습니다.

## 사용 중인 사이트

- [와이파이 노트](https://wifinote.net): Google, 카카오, 네이버 로그인
- [Yovie](https://etern.co.kr): 적용 작업 중

## 요구사항

- PHP 8.3+
- Laravel 12 or Laravel 13
- SNS 가입을 사용하는 경우 `users.name` / `users.email` / `users.password` nullable 필요

## 설치

```bash
composer require cable8mm/laravel-social-auth
```

Laravel 패키지 자동 발견이 활성화되어 있으면 Service Provider가 자동 등록됩니다.

수동 등록이 필요하면 `config/app.php`:

```php
'providers' => [
    Cable8mm\LaravelSocialAuth\SocialAuthServiceProvider::class,
],
```

### 설치 순서

#### 1. 설치 명령 실행

설정 파일과 SNS 가입에 필요한 `users.name` / `users.email` / `users.password` nullable migration을 한 번에 publish합니다. 브라우저용 JS는 publish하지 않고 Composer가 설치한 vendor 파일을 Vite에서 직접 import합니다.

```bash
php artisan social-auth:install
```

이 명령은 마이그레이션을 실행하지 않습니다. provider 키를 `.env`에 설정한 뒤 다음 단계에서 직접 실행합니다.

#### 2. provider 키 설정

Google, Kakao, Naver 개발자 콘솔에서 발급받은 키를 `.env`에 설정합니다. 자세한 항목은 [`.env 예시`](#env-예시)를 참고하세요.

#### 3. 마이그레이션 실행

```bash
php artisan migrate
```

패키지의 `social_accounts` migration은 Service Provider가 자동으로 로드합니다. 따라서 별도로 `social-auth-migrations`를 publish하지 않아도 됩니다.

#### 설정 파일만 수동으로 publish하는 경우

```bash
php artisan vendor:publish --tag=social-auth-config
```

#### Vite entry에 패키지 JS import

기존 `resources/js/app.js`에서 Composer가 설치한 vendor 파일을 직접 import합니다.

```js
import "../../vendor/cable8mm/laravel-social-auth/resources/js/social-auth.js";
```

패키지 업데이트 후에는 Vite build만 다시 실행하면 최신 JS가 반영됩니다.

### Tailwind CSS 설정

기본 버튼 UI는 Tailwind CSS 유틸리티 클래스로 구성되어 있습니다. 호스트 애플리케이션의 Tailwind CSS가 패키지 Blade 뷰를 스캔하도록 `resources/css/app.css`에 패키지 경로를 추가하세요.

```css
@import "tailwindcss";

@source '../../vendor/cable8mm/laravel-social-auth/resources/views';
```

뷰를 publish해서 `resources/views/vendor/social-auth`에 두는 경우에는 다음 source도 사용할 수 있습니다.

```css
@source '../views/vendor/social-auth';
```

패키지는 `@apply`나 별도의 `<style>` Blade 파일을 사용하지 않습니다. 따라서 Tailwind source 등록과 기존 Vite CSS entry만 필요합니다.

#### users 컬럼 migration만 수동으로 publish하는 경우

SNS 가입은 provider가 이름이나 이메일을 제공하지 않거나 비밀번호를 사용하지 않는 경우를 지원하므로 `users.name`, `users.email`, `users.password`가 nullable이어야 합니다. provider가 이름을 주지 않으면 패키지는 `users.name`을 null로 둡니다. 기본 이름이 필요하면 애플리케이션의 User 모델(예: `creating` 이벤트)에서 채우세요. 또한 약관에 동의한 시각을 저장할 다음 nullable timestamp 컬럼이 필요합니다. 이 단계는 필수입니다.

```bash
php artisan vendor:publish --tag=social-auth-user-columns
php artisan migrate
```

두 개의 migration이 publish됩니다. `make_user_name_nullable`은 `name`을 nullable로 변경하고, `make_user_credentials_nullable`은 `email`과 `password`를 nullable로 변경하고 다음 컬럼을 추가합니다.

- `terms_accepted_at`
- `privacy_policy_accepted_at`
- `marketing_accepted_at`

#### 4. 기본 뷰를 수정할 경우에만 views publish

기본 뷰를 그대로 사용하는 경우 이 단계는 건너뛰어도 됩니다.

```bash
php artisan vendor:publish --tag=social-auth-views
```

### users 컬럼 마이그레이션을 적용하지 않는 경우

애플리케이션의 `users` 테이블에서 이미 다음 조건을 만족한다면 `social-auth-user-columns` publish를 건너뛸 수 있습니다.

- `users.name`이 nullable
- `users.email`이 nullable
- `users.password`가 nullable
- `users.terms_accepted_at`, `users.privacy_policy_accepted_at`, `users.marketing_accepted_at` 컬럼이 존재

```php
$table->string('name')->nullable();
$table->string('email')->nullable()->unique();
$table->string('password')->nullable();
$table->string('nickname')->nullable(); // 선택. Naver 닉네임은 다른 회원과 겹칠 수 있으므로 unique 제약을 두지 마세요
$table->timestamp('terms_accepted_at')->nullable();
$table->timestamp('privacy_policy_accepted_at')->nullable();
$table->timestamp('marketing_accepted_at')->nullable();
```

패키지는 애플리케이션의 `users` 마이그레이션을 자동으로 변경하지 않습니다.

이미 이전 버전의 `social-auth-user-columns` migration을 실행한 애플리케이션은 기존 migration 파일을 다시 실행하지 않습니다. 그런 경우에는 동일한 세 컬럼을 추가하는 별도 애플리케이션 migration을 만들고 `php artisan migrate`를 실행하세요.

`users.name` nullable migration은 별도 파일이므로, 이전 버전을 설치한 애플리케이션도 `php artisan vendor:publish --tag=social-auth-user-columns`를 다시 실행하면 이미 publish된 migration은 건너뛰고 이 migration만 추가됩니다. 이후 `php artisan migrate`를 실행하세요.

## .env 예시

```env
GOOGLE_CLIENT_ID=your-google-client-id.apps.googleusercontent.com
GOOGLE_ONE_TAP=false

KAKAO_JAVASCRIPT_KEY=your-kakao-javascript-key
KAKAO_REST_API_KEY=your-kakao-rest-api-key
KAKAO_CLIENT_SECRET=your-kakao-client-secret
KAKAO_REDIRECT_URI=http://localhost:8000/social-auth/kakao/callback

NAVER_CLIENT_ID=your-naver-client-id
NAVER_CLIENT_SECRET=your-naver-client-secret
NAVER_REDIRECT_URI=http://localhost:8000/social-auth/naver/callback

APPLE_CLIENT_ID=your-apple-services-id
APPLE_TEAM_ID=your-apple-team-id
APPLE_KEY_ID=your-apple-key-id
APPLE_PRIVATE_KEY="-----BEGIN PRIVATE KEY-----\nyour-key\n-----END PRIVATE KEY-----"
APPLE_REDIRECT_URI=http://localhost:8000/social-auth/apple/callback

GITHUB_CLIENT_ID=your-github-app-client-id
GITHUB_CLIENT_SECRET=your-github-app-client-secret
GITHUB_REDIRECT_URI=http://localhost:8000/social-auth/github/callback

```

토큰 저장, provider 원격 revoke, 마지막 로그인 수단 보호, provider 이메일 검증 정책은 패키지의 보안 정책으로 항상 활성화됩니다. 별도의 `SOCIAL_AUTH_*` 환경 변수를 추가할 필요가 없습니다.

## Provider 콘솔 설정

### Google (Identity Services)

1. Google Cloud Console → OAuth 2.0 클라이언트 ID (웹)
2. 승인된 JavaScript 원본에 앱 도메인 추가
3. GIS 버튼 렌더링 전 `/social-auth/nonce` 에서 nonce를 받아 세션 저장 후 JWT `nonce` claim 비교 (replay 방지). 세션에 nonce가 없으면 callback을 거부합니다.

#### Google RISC 이벤트 수신

Google Cloud에서 RISC API와 Cross-Account Protection을 설정한 뒤 다음 endpoint를 이벤트 수신 URL로 등록합니다.

```text
https://your-domain.com/social-auth/google/events
```

패키지는 Google이 전송한 RISC SET JWT의 서명, issuer, audience, 이벤트 구조를 검증하고 `SocialAccountStatusChanged` 이벤트를 dispatch합니다. `sessions-revoked`, `tokens-revoked`, `account-disabled` 등의 실제 세션 종료나 계정 보호 정책은 애플리케이션 listener에서 처리하세요. 이 endpoint 등록에는 Service Account가 필요하지만, Service Account private key를 애플리케이션 사용자에게 공개하거나 저장소에 커밋하면 안 됩니다. [Google Cross-Account Protection](https://developers.google.com/identity/protocols/risc)

### Kakao

1. Kakao Developers 앱 등록, Web 도메인 / Redirect URI 등록
2. JavaScript 키와 REST API 키를 각각 `KAKAO_JAVASCRIPT_KEY`, `KAKAO_REST_API_KEY`에 설정
3. `http://localhost:8000`을 JavaScript SDK 도메인으로 등록
4. `http://localhost:8000/social-auth/kakao/callback`을 JavaScript 키와 REST API 키의 redirect URI로 등록
5. 동의 항목: 닉네임, 이메일(선택)

#### Kakao 계정 상태 변경 웹훅

Kakao Developers의 `카카오 로그인 > 웹훅 > 계정 상태 변경 웹훅`에 다음 URL을 등록합니다.

```text
https://your-domain.com/social-auth/kakao/events
```

패키지는 Kakao가 전송한 SET(Security Event Token)을 Kakao JWKS로 검증합니다. 검증에 성공하면 `202 Accepted`를 반환하고, 다음 기본 동작을 수행합니다.

- `tokens-revoked`, `sessions-revoked`: 해당 `social_accounts`의 access/refresh token 제거
- `account-purged`: 해당 Kakao SNS 연결만 제거
- 모든 유효 이벤트: `SocialAccountStatusChanged` 이벤트 dispatch

`delete_user_on_kakao_unlink`를 `true`로 설정하면 회원이 카카오에서 연결을 끊거나(`user-unlinked`) 카카오계정을 탈퇴했을 때(`user-unlinked`, `account-purged`) `users` 레코드까지 삭제합니다. 삭제 방식은 [회원 탈퇴](#회원-탈퇴)의 `deleteUser`와 같고, `deleting`에서 `false`를 반환하면 거부됩니다. 비밀번호나 다른 SNS 계정으로 로그인할 수 있는 사용자는 Kakao 연결만 제거합니다. 되돌릴 수 없으므로 기본값은 `false`입니다. 서비스가 직접 요청한 연결 해제(`UNLINK_FROM_SERVICE`)는 이미 처리된 일이므로 무시합니다.

처리 중 오류가 나면 `500`을 반환하고 그 알림을 처리한 것으로 기억하지 않으므로, Kakao가 다시 보낸 알림을 처리합니다.

그 밖의 로컬 `users` 삭제나 모든 로그인 세션 종료는 애플리케이션별 정책이 필요하므로 자동으로 수행하지 않습니다. 필요한 경우 이벤트 listener에서 처리하세요. Kakao 계정 상태 변경 웹훅은 `application/secevent+jwt` 요청을 사용하며, 패키지의 웹훅 경로에는 CSRF middleware를 적용하지 않습니다.

개발 중에는 `localhost`를 Kakao가 호출할 수 없으므로 터널 또는 배포된 공개 HTTPS 주소를 사용하고, Kakao Developers의 웹훅 테스트 도구에서 `계정 상태 변경` 이벤트를 전송해 확인하세요.

### Naver

1. Naver Developers 애플리케이션 등록
2. Callback URL 등록, Client ID / Secret 설정
3. `API 설정 > 연결끊기 Callback URL`에 다음 주소 등록

```text
https://your-domain.com/social-auth/naver/deauthorize
```

Naver가 사용자의 서비스 동의 철회 또는 Naver 회원 탈퇴를 알리면 패키지가 HMAC 서명과 암호화된 이용자 고유 ID를 검증한 뒤 해당 Naver SNS 연결만 제거하고 `204 No Content`를 반환합니다. 로컬 `users` 삭제는 자동으로 수행하지 않습니다.

#### Naver 로그인 플러스 약관 동의 대행

네이버 개발자센터에서 `네이버 로그인 플러스 > 서비스 약관 정보`를 설정하면 네이버 동의창에서 서비스 약관 동의를 받을 수 있습니다. 이 기능을 사용할 때는 패키지의 별도 `/social-auth/consent` 화면을 생략하도록 설정할 수 있습니다. 네이버에서 제공하는 약관 동의 내역은 `termCode`로 확인되므로, 애플리케이션의 약관 키와 네이버 약관 코드를 `config/social-auth.php`에 매핑해야 합니다.

패키지 설정 파일을 직접 수정하지 않으려면 `.env`에 다음 값을 설정하면 됩니다.

```env
NAVER_LOGIN_PLUS=true
NAVER_TERMS_OF_SERVICE_CODE=네이버_이용약관_termCode
NAVER_PRIVACY_POLICY_CODE=네이버_개인정보처리방침_termCode
NAVER_MARKETING_CODE=네이버_마케팅_termCode
```

설정 후에는 반드시 캐시를 삭제하세요.

```bash
php artisan optimize:clear
```

```php
'consent' => [
    'providers' => [
        'naver' => [
            'enabled' => true,
            'term_codes' => [
                'terms_of_service' => '네이버에서_발급한_이용약관_코드',
                'privacy_policy' => '네이버에서_발급한_개인정보처리방침_코드',
                'marketing' => '네이버에서_발급한_마케팅_코드',
            ],
        ],
    ],
],
```

`term_codes`는 애플리케이션마다 다르므로 패키지가 기본값을 제공하지 않습니다. 필수 약관의 코드가 없거나 네이버 약관 동의 내역을 확인하지 못하면 가입을 중단하고 로그인 실패 주소로 이동합니다. 확인된 동의 시각은 기존 `terms_accepted_at`, `privacy_policy_accepted_at`, `marketing_accepted_at` 컬럼에 저장됩니다. 네이버 로그인 플러스의 약관 동의 내역은 네이버의 agreement API를 통해 확인합니다. [네이버 공식 개발가이드](https://developers.naver.com/docs/login/devguide/devguide.md)

### GitHub

1. GitHub **Settings → Developer settings → GitHub Apps**에서 GitHub App을 등록합니다. OAuth App은 지원 대상이 아닙니다.
2. Callback URL에 `GITHUB_REDIRECT_URI`(`/social-auth/github/callback`)를 등록합니다. 로그인 용도라면 Webhook의 "Active"는 끄면 됩니다 (localhost는 Webhook URL로 등록할 수 없습니다).
3. **Permissions → Account permissions → Email addresses**를 **Read-only**로 설정합니다. 이 권한이 없으면 이메일 조회가 403으로 실패해 로그인할 수 없습니다. 권한을 나중에 추가했다면 이미 승인한 사용자는 **Settings → Applications → Authorized GitHub Apps**에서 승인을 취소한 뒤 다시 로그인해야 새 권한이 적용됩니다.
4. **Client ID**(`Iv`로 시작)와 **Client secrets**에서 생성한 client secret(40자)을 `.env`에 추가합니다. Private key(.pem)와 Webhook secret은 사용하지 않습니다.
5. GitHub는 공식 JS SDK가 없으므로 버튼을 누르면 GitHub 인가 화면으로 이동하고, Laravel 서버가 authorization code를 토큰으로 교환합니다.
6. 이메일은 GitHub 이메일 목록에서 `primary`이면서 `verified`인 주소만 사용하고 이 경우 인증 완료로 처리합니다. 없으면 email은 null입니다.
7. GitHub App의 user access token은 8시간, refresh token은 6개월 뒤 만료됩니다. 연결 해제 시 access token이 만료됐으면 refresh token으로 갱신한 뒤 GitHub grant를 삭제합니다. refresh token도 만료됐다면 로컬 연결만 해제되며, 사용자가 GitHub에서 직접 승인을 취소해야 합니다.
8. GitHub 측 승인 취소 웹훅(`github_app_authorization`)은 아직 수신하지 않습니다. [GitHub 공식 문서](https://docs.github.com/en/apps/creating-github-apps/authenticating-with-a-github-app/generating-a-user-access-token-for-a-github-app)

### Apple

1. Apple Developer에서 Sign in with Apple을 활성화한 App ID와 웹용 Services ID를 등록합니다.
2. Services ID에 `APPLE_REDIRECT_URI`를 등록하고 Team ID, Key ID, private key를 준비합니다.
3. `.env`에 Apple 설정을 추가합니다. private key는 줄바꿈을 `\\n`으로 표현할 수 있습니다.
4. Apple 버튼은 Sign in with Apple JS가 공식 wrapper를 렌더링하고 인증을 시작하며, Laravel 서버가 authorization code와 identity token을 검증합니다.

#### Apple Server-to-Server 알림

Apple Developer에서 Sign in with Apple이 활성화된 primary App ID의 서버 간 알림 endpoint로 다음 URL을 등록합니다.

```text
https://your-domain.com/social-auth/apple/events
```

Apple이 전달하는 `signedPayload` JWS의 서명, issuer, audience와 이벤트 구조를 검증합니다. 유효한 알림은 `SocialAccountStatusChanged` 이벤트로 전달됩니다.

- `consent-revoked`, `account-deleted`: 해당 Apple SNS 연결만 제거
- `email-enabled`, `email-disabled`: 이벤트만 전달

로컬 사용자 삭제와 전체 세션 종료는 애플리케이션 listener에서 처리하세요. Apple Developer에서 등록하는 endpoint는 공개 HTTPS 주소여야 하며 TLS 1.2 이상을 지원해야 합니다. 개발 중에는 localhost 대신 터널 또는 배포된 주소를 사용해야 합니다. [Apple 공식 문서](https://developer.apple.com/documentation/signinwithapple/processing-changes-for-sign-in-with-apple-accounts)

## 사용법

### 공통 layout 설정

Provider SDK와 One Tap 초기화 코드는 애플리케이션의 Vite entry에 한 번만 import합니다. `resources/js/app.js`에 다음 한 줄을 추가하세요.

```js
import "../../vendor/cable8mm/laravel-social-auth/resources/js/social-auth.js";
```

기존 layout의 `@vite(['resources/css/app.css', 'resources/js/app.js'])`는 그대로 사용합니다. 별도의 `@vite` entry를 추가할 필요가 없습니다.

One Tap 컴포넌트는 공통 layout에 한 번 추가합니다. 일반적인 Laravel 앱의 `resources/views/layouts/app.blade.php`라면 content 영역 아래에 다음처럼 배치합니다.

```blade
<body>
    @yield('content')

    <x-social-auth::one-tap />
</body>
```

`@yield('content')` 대신 `{{ $slot }}`을 사용하는 컴포넌트 layout이라면 `$slot` 아래에 One Tap 컴포넌트를 추가하세요.

### 로그인 / 회원가입 버튼

로그인 또는 회원가입 화면에서 버튼이 필요한 위치에만 버튼 컴포넌트를 추가합니다. JS asset은 `app.js`에서 이미 import했으므로 화면마다 별도의 script를 추가하지 않습니다.

```blade
<x-social-auth::buttons context="login" />
```

회원가입 화면에서는 context만 변경합니다.

```blade
<x-social-auth::buttons context="register" />
```

네이버 버튼은 패키지가 공식 색상과 문구를 기준으로 직접 렌더링하며, 네이버 JavaScript SDK는 클릭 후 인증 흐름을 시작하는 데 사용합니다. 따라서 SDK가 생성하는 고정 비율 이미지 때문에 다른 SNS 버튼과 크기가 어긋나는 문제가 발생하지 않습니다.

#### Laravel 기본 로그인 화면에 추가하는 예시

Laravel이 생성한 `resources/views/pages/auth/login.blade.php` 또는 프로젝트의 로그인 view에서 Passkey 영역과 이메일 로그인 폼 사이에 다음 코드를 넣으면 됩니다.

```blade
<x-social-auth::buttons context="login" />

{{-- <x-passkey-verify /> --}}

<div class="flex items-center gap-4 text-xs font-bold uppercase tracking-widest text-zinc-400">
    <span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-800"></span>
    <span>{{ __('이메일로 로그인') }}</span>
    <span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-800"></span>
</div>
```

이 코드는 소셜 로그인 버튼과 기존 이메일 로그인 폼을 시각적으로 구분합니다. `x-passkey-verify`를 사용하는 애플리케이션이라면 주석을 제거하고, 사용하지 않는다면 그대로 두거나 삭제하면 됩니다.

#### Laravel 기본 회원가입 화면에 추가하는 예시

`resources/views/auth/register.blade.php`에서 회원가입 폼과 함께 `context="register"`를 사용합니다. Provider별로 회원가입에 맞는 문구가 표시됩니다.

```blade
<x-social-auth::buttons context="register" />
```

로그인 화면에서는 `context="login"`, 회원가입 화면에서는 `context="register"`를 사용하며, 두 화면 모두 같은 callback과 계정 생성 흐름을 공유합니다. Google은 GIS가 `Sign up with Google`, Naver는 `네이버로 시작하기`, Kakao는 `카카오로 시작하기` 문구를 사용합니다.

소셜 인증 중 오류가 발생하면 패키지가 버튼 영역 아래에 인라인 오류 메시지를 표시합니다. 브라우저 `alert` 창을 사용하지 않으므로 사용자가 현재 화면과 입력 상태를 유지한 채 오류를 확인할 수 있습니다. 별도의 오류 UI 코드를 추가할 필요는 없습니다.

서버에서 일반 redirect로 전달된 오류까지 로그인 화면에 표시하려면 애플리케이션의 로그인 view에서 Laravel flash session을 표시하세요. 패키지의 기본 Workbench 로그인 화면은 이미 다음과 같이 처리합니다.

```blade
@if (session('error'))
    <div role="alert">{{ session('error') }}</div>
@endif
```

### Google One Tap

Google One Tap을 로그인하지 않은 사용자의 모든 화면에서 시도하려면 `.env`에서 활성화하고 공통 layout에 컴포넌트를 한 번 추가합니다.

```env
GOOGLE_ONE_TAP=true
```

```blade
<x-social-auth::one-tap />
```

위 컴포넌트는 공통 layout에 한 번만 추가합니다. 로그인하지 않은 사용자이고 `GOOGLE_ONE_TAP=true`일 때만 One Tap 표시를 시도합니다.

One Tap은 로그인된 사용자에게는 렌더링되지 않습니다. Google 계정 세션, 브라우저 설정, 이전에 닫은 기록, 도메인 보안 조건에 따라 Google이 프롬프트를 표시하지 않을 수 있습니다. 기존 Google 로그인 버튼은 계속 fallback으로 사용할 수 있습니다.

### 약관 동의

신규 SNS 사용자는 pending 세션 저장 후 `/social-auth/consent` 로 이동합니다.  
필수 약관 URL은 `config/social-auth.php` 의 `consent` 섹션에서 설정합니다. 약관 이름은 기본적으로 `social-auth::views.consent.terms.<key>` 번역을 사용하며, 약관의 `label`에 문자열을 지정하면 그 값이 우선합니다.

기본 동의 화면에는 `모두 선택` 체크박스가 제공됩니다. 이를 선택하면 필수·선택 약관이 모두 체크되고, 개별 약관을 하나라도 해제하면 `모두 선택`도 자동으로 해제됩니다.

기본 동의 화면은 애플리케이션의 `layouts.app` 레이아웃을 사용합니다. 다른 레이아웃을 사용하는 경우 `config/social-auth.php`의 `consent.layout` 값을 변경하세요. 패키지 화면을 직접 수정하려면 `social-auth-views` 태그로 views를 publish할 수 있습니다.

동의가 완료되면 기본적으로 다음과 같이 `users` 테이블에 동의 시각이 저장됩니다. 동의하지 않은 항목은 `null`입니다.

```php
'consent' => [
    'user_fields' => [
        'terms_of_service' => 'terms_accepted_at',
        'privacy_policy' => 'privacy_policy_accepted_at',
        'marketing' => 'marketing_accepted_at',
    ],
],
```

애플리케이션의 컬럼명이 다르면 이 매핑을 변경할 수 있습니다. 특정 동의 값을 저장하지 않으려면 해당 매핑을 `null`로 설정하세요. 패키지는 `$fillable` 설정과 관계없이 이 값을 저장합니다.

### 프로필 연결/해제

로그인한 사용자가 기존 계정에 SNS 계정을 추가하거나 해제하려면, 인증된 화면에 다음 컴포넌트를 추가합니다. 일반적으로 `resources/views/profile.blade.php` 또는 프로필 설정 화면에 배치합니다.

```blade
@auth
    <x-social-auth::connected-accounts />
@endauth
```

연결 버튼을 클릭하면 회원가입 약관 화면으로 이동하지 않고 현재 로그인한 사용자에게 해당 SNS 계정을 연결합니다. 연결이 완료되거나 오류가 발생한 뒤 이동할 기본 경로는 `/profile`입니다.

프로필 화면의 경로가 다르면 `config/social-auth.php`에서 변경할 수 있습니다.

```php
'redirects' => [
    'connect_success' => '/settings/accounts',
    'disconnect_success' => '/settings/accounts',
],
```

`connect_success`와 `disconnect_success`에는 애플리케이션의 실제 계정 설정 또는 프로필 경로를 지정하세요. `SOCIAL_AUTH_CONNECT_REDIRECT` 또는 `SOCIAL_AUTH_DISCONNECT_REDIRECT` 환경 변수가 설정되어 있으면 해당 값이 우선합니다. 설정을 변경한 뒤 설정 캐시를 사용하는 환경에서는 다음 명령을 실행합니다.

```bash
php artisan config:clear
```

### React / Inertia에서 사용

Blade 버튼 없이 카카오, 네이버, Google, GitHub 로그인을 시작할 수 있습니다. Apple은 Blade 컴포넌트를 사용하세요.

서버에서 공개 설정을 화면에 전달합니다. secret과 REST API 키는 들어 있지 않습니다.

```php
return Inertia::render('login', [
    'socialAuth' => SocialAuth::clientConfig(),
]);
```

React 버튼:

```jsx
import { SocialLoginButton } from "../../vendor/cable8mm/laravel-social-auth/resources/js/react.js";

<SocialLoginButton
    config={socialAuth}
    provider="kakao"
    onError={() => setMessage("로그인을 시작하지 못했어요.")}
/>;
```

- `context`: `login`(기본), `register`, `connect`
- `redirect`: 로그인 후 돌아갈 주소. 기본값은 현재 화면입니다.
- `className`을 주면 기본 스타일을, `children`을 주면 아이콘과 문구를 대체합니다.
- 사용하지 않는 provider의 버튼은 그려지지 않습니다.

기본 스타일을 쓰려면 Tailwind CSS source에 JS 폴더를 추가하세요.

```css
@source '../../vendor/cable8mm/laravel-social-auth/resources/js';
```

#### Google 버튼

Google은 자체 SDK가 버튼을 직접 그리므로 `className`과 `children`으로 모양을 바꿀 수 없습니다. 대신 [Google의 버튼 옵션](https://developers.google.com/identity/gsi/web/reference/js-reference#GsiButtonConfiguration)을 전달합니다.

```jsx
import { GoogleLoginButton } from "../../vendor/cable8mm/laravel-social-auth/resources/js/react.js";

<GoogleLoginButton
    config={socialAuth}
    button={{ theme: "filled_black", shape: "pill" }}
    onError={() => setMessage("로그인하지 못했어요.")}
/>;
```

- `width`를 생략하면 버튼을 감싼 요소의 너비를 따릅니다. Google은 400px까지 허용합니다.
- 버튼이 화면에 나타날 때 Google SDK를 불러옵니다. 미리 불러오지 않으려면 로그인 창을 열 때 렌더링하세요.
- 한 화면에서는 마지막에 그린 Google 버튼 하나만 동작합니다. 같은 화면에서 Blade의 Google 버튼이나 One Tap과 함께 쓰지 마세요.
- 카카오톡 같은 앱 안의 브라우저에서는 Google이 로그인을 지원하지 않으므로 버튼을 그리지 않습니다. `supportsGoogle()`로 확인할 수 있습니다.
- `Cross-Origin-Opener-Policy`를 사용한다면 `same-origin-allow-popups`로 설정해야 로그인 창이 열립니다.

React가 아니면 `client.js`의 `renderGoogleButton(config, element, options)`을 사용합니다. 반환된 함수를 호출하면 버튼을 더 이상 사용하지 않습니다.

React가 아니거나 버튼을 직접 만들면 함수만 사용합니다.

```js
import { startLogin } from "../../vendor/cable8mm/laravel-social-auth/resources/js/client.js";

await startLogin(socialAuth, "kakao", { redirect: "/series/1" });
```

#### 약관 동의 화면 직접 만들기

`config/social-auth.php`의 `redirects.registration_consent`를 애플리케이션의 주소로 바꾸고, 그 화면에 약관 목록을 전달합니다.

```php
Route::get('/signup/terms', function () {
    $form = SocialAuth::consentForm(); // 가입 대기 중이 아니면 null

    return $form === null
        ? redirect('/')
        : Inertia::render('signup-terms', ['form' => $form]);
});
```

`form.terms`의 각 항목은 `key`, `label`, `url`, `required`를 가집니다. 동의한 항목의 `key`를 `1`로 담아 `form.submit_url`에 `POST`하면 가입이 완료됩니다. 프로필과 토큰은 `form`에 들어 있지 않습니다.

#### 실패하면 시작한 화면으로 돌아가기

`redirects.failure_returns_to_origin`을 `true`로 설정하면 로그인이나 가입에 실패했을 때 로그인을 시작한 화면으로 돌아갑니다. 시작한 화면을 모르면 `redirects.failure`로 이동합니다. 두 경우 모두 세션 flash `error`에 안내 문구가 담깁니다.

### 회원 탈퇴

`disconnect`는 마지막 로그인 수단을 해제하지 않습니다. 탈퇴에는 `deleteUser`를 사용하세요.

```php
SocialAuth::deleteUser($user);
```

- 연결된 모든 SNS 계정과 `users` 레코드를 삭제하고, 지금 로그인한 사용자라면 로그아웃합니다.
- 그다음 provider에 연결 끊기를 시도합니다. 실패해도 탈퇴는 완료되며, 결과는 반환값과 `SocialUserDeleted` 이벤트의 `remoteRevoked`에서 확인할 수 있습니다.
- 애플리케이션 데이터는 foreign key의 cascade나 User 모델의 `deleting` 이벤트로 삭제하세요. `deleting`에서 `false`를 반환하면 탈퇴가 거부되고 아무것도 바뀌지 않습니다.

`account_deletion`을 `true`로 설정하면 로그인한 사용자가 직접 탈퇴하는 `DELETE /social-auth/account`(`social-auth.account.destroy`)가 등록됩니다. 되돌릴 수 없으므로 기본값은 `false`입니다. 이 주소는 비밀번호를 다시 묻지 않습니다. 확인이 필요하면 직접 만든 컨트롤러에서 `deleteUser`를 호출하세요.

### 프로필을 저장하지 않기

`store_profile`을 `false`로 설정하면 provider의 회원번호와 토큰만 저장합니다. 이메일, 이름, 닉네임, 프로필 사진, 원본 응답은 세션에도 데이터베이스에도 남지 않습니다. 이미 저장된 `social_accounts`의 프로필은 그 사용자가 다음에 로그인할 때 지워집니다. `users`에 저장된 값은 바꾸지 않습니다.

### 이벤트

- `SocialUserRegistered`
- `SocialUserLoggedIn`
- `SocialAccountConnected`
- `SocialAccountDisconnected`
- `SocialUserDeleted`: `deleteUser`로 탈퇴가 끝난 뒤 dispatch됩니다. `userId`와 provider별 연결 끊기 결과 `remoteRevoked`를 제공합니다.
- `SocialLoginFailed`: 연결 흐름이 아닌 SNS 로그인/가입 callback이 실패할 때 한 번 dispatch됩니다. `provider`, `reason`, `exception` 속성을 제공합니다.

| `reason`                  | 의미                                                                 |
| ------------------------- | -------------------------------------------------------------------- |
| `existing_email_unlinked` | 같은 이메일의 기존 계정이 있어 자동 병합을 거부함                    |
| `invalid_credential`      | provider credential, authorization code, state, nonce 검증 실패      |
| `consent_rejected`        | provider-managed consent(네이버 로그인 플러스 등)의 필수 약관 확인 실패 |
| `provider_error`          | provider API 서버 오류 등 그 밖의 실패                               |

```php
use Cable8mm\LaravelSocialAuth\Events\SocialLoginFailed;
use Cable8mm\LaravelSocialAuth\Exceptions\SocialAuthException;
use Illuminate\Support\Facades\Event;

Event::listen(function (SocialLoginFailed $event) {
    logger()->info('Social login failed', [
        'provider' => $event->provider,
        'reason' => $event->reason,
        'detail' => $event->exception instanceof SocialAuthException
            ? $event->exception->reason()
            : null,
        // 제공자가 돌려준 오류 정보 (비밀값 제거됨). 예: ['status' => 400, 'error' => 'invalid_grant', 'error_code' => 'KOE320', ...]
        'provider_error' => $event->exception instanceof SocialAuthException
            ? $event->exception->providerError()?->toArray()
            : null,
    ]);
});
```

### 다국어 메시지

예외 메시지(JSON 응답의 `error`, 리디렉트의 `error` flash), 연결/해제 성공 flash, 기본 Blade 화면의 문구는 애플리케이션의 locale(`app.locale`)에 맞춰 번역됩니다. 패키지는 영어(`en`)와 한국어(`ko`) 번역을 제공하며, 그 밖의 locale은 Laravel의 `fallback_locale`을 따릅니다.

문구를 바꾸거나 다른 언어를 추가하려면 번역 파일을 publish합니다.

```bash
php artisan vendor:publish --tag=social-auth-lang
```

publish된 파일은 `lang/vendor/social-auth/{locale}/`에 생성됩니다. 바꾸고 싶은 key만 남겨 두어도 나머지 key는 패키지 번역을 그대로 사용합니다.

`messages.php` key (`:provider`에는 `providers.php`에서 번역한 provider 이름이 들어갑니다.)

| Key                             | 사용 위치                                       | 매개변수    |
| ------------------------------- | ----------------------------------------------- | ----------- |
| `invalid_configuration`         | `SocialAuthException::invalidConfiguration()`   | `:message`  |
| `provider_not_enabled`          | `providerNotEnabled()`                          | `:provider` |
| `provider_not_found`            | `providerNotFound()`                            | `:provider` |
| `verification_failed`           | `verificationFailed()`                          | `:provider` |
| `provider_request_failed`       | `providerRequestFailed()`                       | `:provider` |
| `account_already_linked`        | `accountAlreadyLinked()`                        | `:provider` |
| `already_connected`             | `alreadyConnected()`                            | `:provider` |
| `not_connected`                 | `notConnected()`                                | `:provider` |
| `cannot_disconnect_last_method` | `cannotDisconnectLastMethod()`                  |             |
| `consent_required`              | `consentRequired()`                             |             |
| `email_already_registered`      | `emailAlreadyRegistered()`                      |             |
| `provider_consent_required`     | `providerConsentRequired()`                     | `:provider` |
| `unauthenticated`               | `unauthenticated()`                             |             |
| `invalid_state`                 | `invalidState()`                                |             |
| `invalid_nonce`                 | `invalidNonce()`                                |             |
| `connected`                     | SNS 계정 연결 성공 flash                        | `:provider` |
| `disconnected`                  | SNS 계정 연결 해제 성공 flash                   | `:provider` |

`providers.php` key: `naver`, `kakao`, `google`, `github`, `apple`. 등록되지 않은 provider는 key의 첫 글자를 대문자로 바꿔 표시합니다.

`views.php` key (Blade 화면 문구)

| Key                                     | 사용 위치                                                   | 매개변수    |
| --------------------------------------- | ----------------------------------------------------------- | ----------- |
| `buttons.{google,kakao,naver}.login`    | `<x-social-auth::buttons context="login" />` 버튼 문구      |             |
| `buttons.{google,kakao,naver}.register` | `context="register"` 버튼 문구                              |             |
| `buttons.{google,kakao,naver}.connect`  | `context="connect"` 버튼 문구 (연결된 SNS 계정 목록)        |             |
| `consent.eyebrow`                       | 약관 동의 화면 상단 문구                                    | `:provider` |
| `consent.title`                         | 약관 동의 화면 제목                                         |             |
| `consent.intro`                         | 약관 동의 화면 안내 문구                                    |             |
| `consent.select_all`                    | 모두 선택 체크박스                                          |             |
| `consent.legend`                        | 약관 목록 legend (스크린 리더용)                            |             |
| `consent.required` / `consent.optional` | 약관별 필수/선택 표시                                       |             |
| `consent.view_original`                 | 약관 원문 링크                                              |             |
| `consent.terms.<key>`                   | 약관 이름 (config의 `label`이 null일 때)                    |             |
| `consent.submit`                        | 동의하고 가입 완료 버튼                                     |             |
| `connected_accounts.title`              | 연결된 SNS 계정 목록 제목                                   |             |
| `connected_accounts.connected`          | 연결됨 상태                                                 |             |
| `connected_accounts.not_connected`      | 미연결 상태                                                 |             |
| `connected_accounts.disconnect`         | 연결 해제 버튼                                              |             |
| `naver_callback.checking`               | Naver callback 화면의 진행 문구                             |             |
| `naver_callback.failed`                 | Naver callback 화면의 실패 문구                             | `:provider` |

버튼 문구는 provider별 브랜드 표기를 따르기 위해 provider·context마다 별도 key로 둡니다. Apple 버튼 문구는 Sign in with Apple JS가 직접 표시하므로 key가 없습니다. 연결된 SNS 계정 목록과 약관 동의 화면의 provider 이름은 `providers.php`를 사용합니다.

사용자에게 보이는 메시지에는 provider가 알려 준 기술적 실패 원인이 들어가지 않습니다. 원인은 `SocialAuthException::reason()`(예: `Token exchange failed`)과 `providerError()`로 확인할 수 있습니다. 웹훅 endpoint의 `invalid_request` 같은 기계용 응답 코드는 번역하지 않습니다.

### Facade

```php
use Cable8mm\LaravelSocialAuth\Facades\SocialAuth;

SocialAuth::enabledProviders();
SocialAuth::generateNonce();
```

## 계정 정책 요약

| 정책                    | 기본 동작                                      |
| ----------------------- | ---------------------------------------------- |
| 자동 이메일 병합        | 금지                                           |
| SNS 가입                | pending → 약관 동의 후 생성                    |
| password                | 항상 null                                      |
| email_verified_at       | provider 검증 플래그 따름, 이메일이 없으면 열이 없어도 됨 |
| Kakao name              | users.name 자동 매핑 안 함                     |
| provider 이름 없음      | users.name = null (기본값은 애플리케이션 몫)   |
| nickname                | Naver는 provider 닉네임, 그 외는 generator     |
| 마지막 로그인 수단 해제 | 기본 거부                                      |
| remote revoke           | 기본 활성화 (provider별 지원 범위 내에서 시도) |

## 보안

- Google: JWKS 서명 + iss/aud/exp/sub + nonce (세션 nonce 필수)
- Apple: state + identity token nonce (세션 nonce 필수)
- Kakao/Naver: CSRF state + 서버 token/profile 검증
- 토큰 로그 금지, raw 민감 필드 제거
- session regenerate, rate limit
- 웹훅: 검증된 Kakao/Google SET의 `jti`와 Naver 연결 끊기 callback의 `signature`를 30일간 기억해 같은 전달이 다시 오면 무시. 처리에 실패한 전달은 기억하지 않음
- Naver 연결 끊기 callback: `timestamp`(Unix 초)가 서버 시각과 5분 넘게 차이 나면 거부. Naver는 callback을 한 번만 보내고 재시도하지 않으므로 서버 시각이 맞아야 합니다
- 토큰은 암호화되어 저장되며, 연결 해제 시 provider 원격 revoke를 시도한 뒤 로컬 연결을 삭제

## 테스트

```bash
composer install
vendor/bin/phpunit
```

### 패키지 개발자 로컬 환경

Workbench에서 실제 Provider 로그인이나 브라우저 테스트를 실행하려면 로컬 환경 파일을 만듭니다. `.env`는 secret을 포함하므로 Git에 커밋하지 않고, 예시 파일을 복사해서 사용합니다. Workbench도 Laravel 앱과 같은 Vite asset 흐름을 사용합니다.

```bash
cp .env.example .env
```

`.env`에 Google, Kakao, Naver 개발자 콘솔에서 발급받은 값을 입력합니다. 모든 Provider는 `http://localhost:8000`을 기준으로 동작하도록 예시가 작성되어 있습니다.

개발자 콘솔에는 다음 주소를 등록해야 합니다.

- Google: Authorized JavaScript origin `http://localhost:8000`
- Kakao: JavaScript SDK domain `http://localhost:8000`
- Kakao: JavaScript key와 REST API key 양쪽에 `http://localhost:8000/social-auth/kakao/callback` 등록
- Naver: Callback URL `http://localhost:8000/social-auth/naver/callback`

키를 입력한 뒤 Workbench 서버를 실행합니다.

```bash
composer serve
```

브라우저에서 `http://localhost:8000`을 열어 실제 Provider 로그인을 확인할 수 있습니다. Provider 키가 없는 경우 해당 Provider 버튼은 표시되지 않습니다.

`http://localhost:8000/playground`에서는 React 버튼과 `startLogin()`, 직접 만든 동의 화면, 프로필 저장 끄기, 실패 후 복귀, 회원 탈퇴를 시험할 수 있습니다. 로그인한 뒤 `토큰 만료시키기`와 `탈퇴`를 차례로 누르면 토큰을 갱신하고 나서 연결을 끊는지 확인할 수 있습니다. 탈퇴하면 실제 provider 계정과 Workbench 앱의 연결도 끊깁니다.

### Workbench + Laravel Dusk

패키지의 브라우저 테스트는 Testbench Workbench 애플리케이션을 대상으로 실행합니다. 기본 `composer test`에는 ChromeDriver가 필요한 브라우저 테스트를 포함하지 않습니다.

처음 한 번 ChromeDriver를 설치합니다.

```bash
vendor/bin/testbench-dusk dusk:chrome-driver --detect
```

그 다음 Workbench 데이터베이스를 새로 만들고 브라우저 테스트를 실행합니다.

```bash
composer test:browser
```

브라우저 테스트는 다음을 검증합니다.

- 실제 Workbench HTTP 서버에서 SNS 버튼이 Naver → Kakao → Google → Apple 순서로 렌더링되는지
- 세션에 저장된 pending social registration이 약관 동의 화면을 거쳐 가입 완료되는지
- 가입 완료 후 세션 인증과 redirect가 유지되는지

실제 provider 계정 인증은 외부 provider 경계에 의존하므로 이 테스트에 포함하지 않습니다. 실제 provider 검증은 별도의 opt-in live E2E 환경에서 수행해야 합니다.

## 실제 Provider 로그인

개발 환경에서 **실제 Google/Kakao/Naver/Apple 계정 E2E 로그인은 수행하지 않았습니다.**
단위·기능 테스트는 HTTP fake 및 JWT 자체 서명으로 검증합니다.  
배포 전 콘솔 키로 실제 연동 확인을 권장합니다.

## License

MIT
