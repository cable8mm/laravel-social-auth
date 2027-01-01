<?php

declare(strict_types=1);

namespace Cable8mm\LaravelSocialAuth\Tests\Feature;

use Cable8mm\LaravelSocialAuth\Models\SocialAccount;
use Cable8mm\LaravelSocialAuth\Tests\Fixtures\User;
use Cable8mm\LaravelSocialAuth\Tests\TestCase;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;

class KakaoAccountStatusWebhookTest extends TestCase
{
    private const JWKS_URL = 'https://kauth.kakao.com/.well-known/jwks.json';

    private const USER_UNLINKED = 'https://schemas.openid.net/secevent/oauth/event-type/user-unlinked';

    private const REST_API_KEY = 'test-kakao-client-id';

    /** @return array{private: string, n: string, e: string} */
    private function generateKeyPair(): array
    {
        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($resource, $privateKey);
        $details = openssl_pkey_get_details($resource);

        return [
            'private' => $privateKey,
            'n' => $this->base64UrlEncode($details['rsa']['n']),
            'e' => $this->base64UrlEncode($details['rsa']['e']),
        ];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /** @param array{private: string, n: string, e: string} $key */
    private function makeSet(array $key, array $events): string
    {
        Cache::flush();
        Http::fake([
            self::JWKS_URL => Http::response([
                'keys' => [[
                    'kty' => 'RSA',
                    'use' => 'sig',
                    'alg' => 'RS256',
                    'kid' => 'kakao-test-key',
                    'n' => $key['n'],
                    'e' => $key['e'],
                ]],
            ]),
        ]);

        return JWT::encode([
            'iss' => 'https://kauth.kakao.com',
            'aud' => self::REST_API_KEY,
            'jti' => 'webhook-'.uniqid(),
            'iat' => time(),
            'toe' => time(),
            'app_id' => 'test-app-id',
            'events' => $events,
        ], $key['private'], 'RS256', 'kakao-test-key');
    }

    public function test_tokens_revoked_clears_local_tokens(): void
    {
        $user = User::query()->create(['email' => 'user@example.com']);
        $account = SocialAccount::query()->create([
            'user_id' => $user->id,
            'provider' => 'kakao',
            'provider_id' => 'kakao-user-1',
            'access_token' => 'access-token',
            'refresh_token' => 'refresh-token',
        ]);
        $set = $this->makeSet($this->generateKeyPair(), [
            'https://schemas.openid.net/secevent/oauth/event-type/tokens-revoked' => [
                'subject' => [
                    'subject_type' => 'iss-sub',
                    'iss' => 'https://kauth.kakao.com',
                    'sub' => 'kakao-user-1',
                ],
                'reason' => 'user',
            ],
        ]);

        $response = $this->call(
            'POST',
            route('social-auth.webhooks.kakao'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/secevent+jwt'],
            $set,
        );

        $response->assertStatus(202);
        $account->refresh();
        $this->assertNull($account->access_token);
        $this->assertNull($account->refresh_token);
    }

    public function test_account_purged_removes_only_the_social_account(): void
    {
        $user = User::query()->create(['email' => 'user@example.com']);
        SocialAccount::query()->create([
            'user_id' => $user->id,
            'provider' => 'kakao',
            'provider_id' => 'kakao-user-2',
        ]);
        $set = $this->makeSet($this->generateKeyPair(), [
            'https://schemas.openid.net/secevent/risc/event-type/account-purged' => [
                'subject' => [
                    'subject_type' => 'iss-sub',
                    'iss' => 'https://kauth.kakao.com',
                    'sub' => 'kakao-user-2',
                ],
            ],
        ]);

        $response = $this->call(
            'POST',
            route('social-auth.webhooks.kakao'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/secevent+jwt'],
            $set,
        );
        $response->assertStatus(202);

        $this->assertDatabaseMissing('social_accounts', [
            'provider' => 'kakao',
            'provider_id' => 'kakao-user-2',
        ]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_replayed_delivery_does_not_remove_a_relinked_account(): void
    {
        $user = User::query()->create(['email' => 'user@example.com']);
        $link = fn () => SocialAccount::query()->create([
            'user_id' => $user->id,
            'provider' => 'kakao',
            'provider_id' => 'kakao-user-3',
        ]);
        $link();
        $set = $this->makeSet($this->generateKeyPair(), [
            'https://schemas.openid.net/secevent/risc/event-type/account-purged' => [
                'subject' => [
                    'subject_type' => 'iss-sub',
                    'iss' => 'https://kauth.kakao.com',
                    'sub' => 'kakao-user-3',
                ],
            ],
        ]);
        $deliver = fn () => $this->call(
            'POST',
            route('social-auth.webhooks.kakao'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/secevent+jwt'],
            $set,
        );

        $deliver()->assertStatus(202);
        $this->assertDatabaseMissing('social_accounts', ['provider_id' => 'kakao-user-3']);

        $link();
        $deliver()->assertStatus(202);

        $this->assertDatabaseHas('social_accounts', ['provider_id' => 'kakao-user-3']);
    }

    /**
     * The events and reasons follow https://developers.kakao.com/docs/ko/kakaologin/callback.
     *
     * @return array<string, array{string, array<string, string>}>
     */
    public static function endedConnections(): array
    {
        return [
            'disconnected' => [self::USER_UNLINKED, ['reason' => 'UNLINK_FROM_APPS']],
            'closed Kakao account' => [self::USER_UNLINKED, ['reason' => 'ACCOUNT_DELETE']],
            'purged' => ['https://schemas.openid.net/secevent/risc/event-type/account-purged', []],
        ];
    }

    /** @param array<string, string> $details */
    #[DataProvider('endedConnections')]
    public function test_an_ended_connection_deletes_the_user_when_the_application_wants_it(string $event, array $details): void
    {
        config(['social-auth.delete_user_on_kakao_unlink' => true]);
        $user = $this->kakaoUser();
        $other = $this->kakaoUser('kakao-user-5');

        $this->report($event, $details)->assertStatus(202);

        $this->assertModelMissing($user);
        $this->assertSame([$other->id], SocialAccount::query()->pluck('user_id')->all());
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'unlink'));
    }

    public function test_a_disconnect_changes_nothing_without_the_setting(): void
    {
        $user = $this->kakaoUser();

        $this->report(self::USER_UNLINKED, ['reason' => 'UNLINK_FROM_APPS'])->assertStatus(202);

        $this->assertModelExists($user);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_a_disconnect_by_the_application_itself_does_not_hit_a_new_sign_up(): void
    {
        config(['social-auth.delete_user_on_kakao_unlink' => true]);
        $user = $this->kakaoUser();

        $this->report(self::USER_UNLINKED, ['reason' => 'UNLINK_FROM_SERVICE'])->assertStatus(202);

        $this->assertModelExists($user);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_a_user_with_another_login_method_only_loses_the_connection(): void
    {
        config(['social-auth.delete_user_on_kakao_unlink' => true]);
        $user = $this->kakaoUser();
        SocialAccount::query()->create(['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'google-1']);

        $this->report(self::USER_UNLINKED, ['reason' => 'UNLINK_FROM_APPS'])->assertStatus(202);

        $this->assertModelExists($user);
        $this->assertSame(['google'], SocialAccount::query()->pluck('provider')->all());
    }

    public function test_the_application_can_refuse_the_deletion(): void
    {
        config(['social-auth.delete_user_on_kakao_unlink' => true]);
        $user = $this->kakaoUser();
        User::deleting(fn (): bool => false);

        $this->report(self::USER_UNLINKED, ['reason' => 'UNLINK_FROM_APPS'])->assertStatus(202);

        $this->assertModelExists($user);
        $this->assertNull(SocialAccount::query()->sole()->access_token);
    }

    public function test_a_report_that_failed_is_handled_when_it_comes_again(): void
    {
        config(['social-auth.delete_user_on_kakao_unlink' => true]);
        $user = $this->kakaoUser();
        $fails = true;
        User::deleting(function () use (&$fails): void {
            if ($fails) {
                throw new \RuntimeException('The database is gone.');
            }
        });
        $set = $this->makeSet($this->generateKeyPair(), $this->event(self::USER_UNLINKED, ['reason' => 'UNLINK_FROM_APPS']));

        $this->deliver($set)->assertServerError();
        $this->assertModelExists($user);

        $fails = false;
        $this->deliver($set)->assertStatus(202);
        $this->assertModelMissing($user);
    }

    public function test_a_forged_report_changes_nothing(): void
    {
        config(['social-auth.delete_user_on_kakao_unlink' => true]);
        $user = $this->kakaoUser();
        $events = $this->event(self::USER_UNLINKED, ['reason' => 'UNLINK_FROM_APPS']);
        $this->makeSet($this->generateKeyPair(), $events);
        $forged = JWT::encode([
            'iss' => 'https://kauth.kakao.com', 'aud' => self::REST_API_KEY, 'jti' => 'forged', 'events' => $events,
        ], $this->generateKeyPair()['private'], 'RS256', 'kakao-test-key');

        $this->deliver($forged)->assertStatus(400);

        $this->assertModelExists($user);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_invalid_kakao_webhook_is_rejected(): void
    {
        $this->call(
            'POST',
            route('social-auth.webhooks.kakao'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/secevent+jwt'],
            'invalid-set',
        )->assertStatus(400);
    }

    private function kakaoUser(string $number = 'kakao-user-4'): User
    {
        $user = User::query()->create(['name' => 'Member']);
        SocialAccount::query()->create([
            'user_id' => $user->id, 'provider' => 'kakao', 'provider_id' => $number, 'access_token' => 'access-token',
        ]);

        return $user;
    }

    /**
     * @param  array<string, string>  $details
     * @return array<string, array<string, mixed>>
     */
    private function event(string $type, array $details): array
    {
        return [$type => [
            'subject' => ['subject_type' => 'iss-sub', 'iss' => 'https://kauth.kakao.com', 'sub' => 'kakao-user-4'], ...$details,
        ]];
    }

    /** @param array<string, string> $details */
    private function report(string $type, array $details): TestResponse
    {
        return $this->deliver($this->makeSet($this->generateKeyPair(), $this->event($type, $details)));
    }

    private function deliver(string $set): TestResponse
    {
        return $this->call('POST', route('social-auth.webhooks.kakao'), [], [], [], ['CONTENT_TYPE' => 'application/secevent+jwt'], $set);
    }
}
