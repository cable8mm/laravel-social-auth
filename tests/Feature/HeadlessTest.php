<?php

declare(strict_types=1);

namespace Cable8mm\LaravelSocialAuth\Tests\Feature;

use Cable8mm\LaravelSocialAuth\Models\SocialAccount;
use Cable8mm\LaravelSocialAuth\Services\SocialLoginManager;
use Cable8mm\LaravelSocialAuth\Tests\Fixtures\User;
use Cable8mm\LaravelSocialAuth\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;

class HeadlessTest extends TestCase
{
    public function test_account_deletion_has_no_route_until_it_is_turned_on(): void
    {
        $this->assertFalse(Route::has('social-auth.account.destroy'));
    }

    public function test_client_config_lists_enabled_redirect_providers_without_secrets(): void
    {
        app()->setLocale('ko');

        $config = $this->app->make(SocialLoginManager::class)->clientConfig();

        $this->assertSame('/social-auth/state', $config['state_url']);
        $this->assertSame(['naver', 'kakao', 'google'], array_column($config['providers'], 'name'));
        $this->assertSame('test-kakao-javascript-key', $config['providers'][1]['client_id']);
        $this->assertSame('카카오 로그인', $config['providers'][1]['button_labels']['login']);
        $this->assertSame(route('social-auth.callback', 'kakao'), $config['providers'][1]['redirect_url']);
        $json = (string) json_encode($config);
        $this->assertStringNotContainsString('secret', $json);
        $this->assertStringNotContainsString('test-kakao-client-id', $json);
    }

    public function test_client_config_tells_where_google_gets_its_nonce_and_sends_its_credential(): void
    {
        $google = $this->app->make(SocialLoginManager::class)->clientConfig()['providers'][2];

        $this->assertSame('google', $google['name']);
        $this->assertSame(
            ['/social-auth/nonce', '/social-auth/google/callback', '/social-auth/google/connect'],
            [$google['nonce_url'], $google['callback_url'], $google['connect_url']],
        );
    }

    public function test_consent_data_holds_the_terms_but_no_profile_or_token(): void
    {
        $this->kakaoCallback();

        $response = $this->getJson(route('social-auth.consent'))->assertOk();

        $response->assertExactJsonStructure(['provider', 'provider_label', 'submit_url', 'terms' => ['*' => ['key', 'label', 'url', 'required']]]);
        $this->assertSame([true, true, false], array_column($response->json('terms'), 'required'));
        $this->assertStringNotContainsString('kakao-access-token', $response->content());
        $this->assertStringNotContainsString('user@example.com', $response->content());
    }

    public function test_consent_data_without_a_pending_registration_is_not_found(): void
    {
        $this->getJson(route('social-auth.consent'))->assertNotFound();
    }

    public function test_the_default_consent_screen_gives_way_to_the_applications_own(): void
    {
        config(['social-auth.redirects.registration_consent' => '/signup/terms']);
        $this->kakaoCallback()->assertRedirect('/signup/terms');

        $this->get(route('social-auth.consent'))->assertRedirect('/signup/terms');
    }

    public function test_without_profile_storage_only_the_id_and_tokens_are_kept(): void
    {
        config(['social-auth.store_profile' => false]);

        $this->kakaoCallback();
        $pending = (string) json_encode(session('social_auth.pending_registration'));
        $this->assertStringNotContainsString('user@example.com', $pending);
        $this->assertStringNotContainsString('Ryan', $pending);

        $this->post(route('social-auth.consent.submit'), ['terms_of_service' => 1, 'privacy_policy' => 1]);

        $account = SocialAccount::sole();
        $this->assertSame('1234567890', $account->provider_id);
        $this->assertSame('kakao-access-token', $account->access_token);
        $this->assertSame([null, null, null], [$account->email, $account->nickname, $account->avatar]);
        $this->assertSame([], $account->raw);
        $this->assertNull(User::sole()->email);
    }

    public function test_a_sign_up_without_an_email_needs_no_email_verified_at_column(): void
    {
        config(['social-auth.store_profile' => false]);
        Schema::dropColumns('users', 'email_verified_at');

        $this->kakaoCallback();
        $this->post(route('social-auth.consent.submit'), ['terms_of_service' => 1, 'privacy_policy' => 1])
            ->assertRedirect('/');

        $this->assertNotNull(User::sole()->terms_accepted_at);
    }

    public function test_turning_profile_storage_off_clears_the_profile_at_the_next_login(): void
    {
        config(['social-auth.store_profile' => false]);
        $account = SocialAccount::create([
            'user_id' => User::create(['name' => 'User'])->id,
            'provider' => 'kakao',
            'provider_id' => '1234567890',
            'email' => 'old@example.com',
            'nickname' => 'Old',
            'raw' => ['id' => 1],
        ]);

        $this->kakaoCallback();

        $account->refresh();
        $this->assertSame([null, null, null], [$account->email, $account->nickname, $account->raw]);
        $this->assertSame('kakao-access-token', $account->access_token);
    }

    public function test_a_failed_login_returns_to_its_origin_only_when_asked(): void
    {
        $this->getJson(route('social-auth.state', ['redirect' => '/series/1?a=1']));
        $this->get(route('social-auth.callback', ['provider' => 'kakao', 'state' => 'wrong']))
            ->assertRedirect('/login');

        config(['social-auth.redirects.failure_returns_to_origin' => true]);
        $this->getJson(route('social-auth.state', ['redirect' => '/series/1?a=1']));
        $this->get(route('social-auth.callback', ['provider' => 'kakao', 'state' => 'wrong']))
            ->assertRedirect('/series/1?a=1')
            ->assertSessionHas('error');
    }

    public function test_a_failed_login_never_returns_to_a_page_that_needs_a_login(): void
    {
        config(['social-auth.redirects.failure_returns_to_origin' => true]);
        $this->withSession(['url.intended' => 'http://localhost/members']);
        $this->getJson(route('social-auth.state', ['redirect' => '/sign-in']));

        $this->get(route('social-auth.callback', ['provider' => 'kakao', 'state' => 'wrong']))
            ->assertRedirect('/sign-in');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignAddresses(): array
    {
        return [
            'another host' => ['https://evil.example/a'],
            'no scheme' => ['//evil.example'],
            'backslash' => ['/\\evil.example'],
            'control character' => ["/\t/evil.example"],
        ];
    }

    #[DataProvider('foreignAddresses')]
    public function test_a_return_page_on_another_site_is_ignored(string $address): void
    {
        config(['social-auth.redirects.failure_returns_to_origin' => true]);
        $this->getJson(route('social-auth.state', ['redirect' => $address]));

        $this->assertNull(session('social_auth.origin'));
        $this->assertNull(session('social_auth.intended'));
    }

    /**
     * Shapes from Kakao's Login REST API reference, "토큰 요청" and "사용자 정보 조회".
     */
    private function kakaoCallback()
    {
        Http::fake([
            'https://kauth.kakao.com/oauth/token' => Http::response([
                'token_type' => 'bearer',
                'access_token' => 'kakao-access-token',
                'expires_in' => 43199,
                'refresh_token' => 'kakao-refresh-token',
                'refresh_token_expires_in' => 5184000,
            ]),
            'https://kapi.kakao.com/v2/user/me' => Http::response([
                'id' => 1234567890,
                'kakao_account' => [
                    'email' => 'user@example.com',
                    'is_email_valid' => true,
                    'is_email_verified' => true,
                    'profile' => ['nickname' => 'Ryan'],
                ],
            ]),
        ]);

        return $this->withSession(['social_auth.state' => 'issued'])
            ->get(route('social-auth.callback', ['provider' => 'kakao', 'code' => 'code', 'state' => 'issued']));
    }
}
