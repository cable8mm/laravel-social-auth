<?php

declare(strict_types=1);

namespace Cable8mm\LaravelSocialAuth\Tests\Feature;

use Cable8mm\LaravelSocialAuth\Events\SocialAccountDisconnected;
use Cable8mm\LaravelSocialAuth\Events\SocialUserDeleted;
use Cable8mm\LaravelSocialAuth\Models\SocialAccount;
use Cable8mm\LaravelSocialAuth\Services\SocialLoginManager;
use Cable8mm\LaravelSocialAuth\Tests\Fixtures\User;
use Cable8mm\LaravelSocialAuth\Tests\TestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

class AccountDeletionTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('social-auth.account_deletion', true);
    }

    public function test_the_only_kakao_account_can_be_deleted_with_its_user(): void
    {
        Event::fake([SocialUserDeleted::class]);
        $this->fakeKakao();
        $user = $this->kakaoUser();

        $this->actingAs($user)->delete(route('social-auth.account.destroy'))
            ->assertStatus(303)
            ->assertRedirect('/')
            ->assertSessionHas('success');

        // Logging out must not write the deleted user back.
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('social_accounts', 0);
        $this->assertGuest();
        Http::assertSent(fn ($request) => $request->url() === 'https://kapi.kakao.com/v1/user/unlink');
        Event::assertDispatched(SocialUserDeleted::class, fn ($event) => $event->userId === $user->id
            && $event->remoteRevoked === ['kakao' => true]);
    }

    public function test_a_session_login_with_a_remember_token_is_not_written_back(): void
    {
        $this->fakeKakao();
        $user = $this->kakaoUser();
        Auth::guard()->login($user, true);

        $this->app->make(SocialLoginManager::class)->deleteUser($user);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_an_expired_kakao_token_is_refreshed_before_the_unlink(): void
    {
        $this->fakeKakao();
        $user = $this->kakaoUser(['token_expires_at' => now()->subDay(), 'refresh_token' => 'kakao-refresh-token']);

        $revoked = $this->app->make(SocialLoginManager::class)->deleteUser($user);

        $this->assertSame(['kakao' => true], $revoked);
        Http::assertSent(fn ($request) => $request->url() === 'https://kauth.kakao.com/oauth/token'
            && $request['grant_type'] === 'refresh_token'
            && $request['refresh_token'] === 'kakao-refresh-token'
            && $request['client_id'] === 'test-kakao-client-id'
            && $request['client_secret'] === 'test-kakao-secret');
        Http::assertSent(fn ($request) => $request->url() === 'https://kapi.kakao.com/v1/user/unlink'
            && $request->hasHeader('Authorization', 'Bearer refreshed-access-token'));
    }

    public function test_disconnecting_also_refreshes_an_expired_kakao_token(): void
    {
        Event::fake([SocialAccountDisconnected::class]);
        $this->fakeKakao();
        $user = $this->kakaoUser(['token_expires_at' => now()->subDay(), 'refresh_token' => 'kakao-refresh-token']);
        $user->update(['password' => 'secret']);

        $this->app->make(SocialLoginManager::class)->disconnect('kakao', $user);

        Event::assertDispatched(SocialAccountDisconnected::class, fn ($event) => $event->remoteRevoked);
    }

    public function test_a_refused_refresh_still_deletes_the_user(): void
    {
        Http::fake(['https://kauth.kakao.com/oauth/token' => Http::response([], 400)]);
        $user = $this->kakaoUser(['token_expires_at' => now()->subDay(), 'refresh_token' => 'kakao-refresh-token']);

        $revoked = $this->app->make(SocialLoginManager::class)->deleteUser($user);

        $this->assertSame(['kakao' => false], $revoked);
        $this->assertDatabaseCount('users', 0);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'unlink'));
    }

    public function test_the_application_can_refuse_and_nothing_changes(): void
    {
        Http::fake();
        Event::fake([SocialUserDeleted::class]);
        $user = $this->kakaoUser();
        User::deleting(fn (): bool => false);

        $this->actingAs($user)->deleteJson(route('social-auth.account.destroy'))->assertUnprocessable();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('social_accounts', 1);
        $this->assertAuthenticatedAs($user);
        Http::assertNothingSent();
        Event::assertNotDispatched(SocialUserDeleted::class);
    }

    public function test_deleting_another_user_keeps_the_current_session(): void
    {
        $this->fakeKakao();
        $operator = User::create(['name' => 'Operator', 'password' => 'secret']);
        $user = $this->kakaoUser();
        $this->actingAs($operator);

        $this->app->make(SocialLoginManager::class)->deleteUser($user);

        $this->assertAuthenticatedAs($operator);
        $this->assertDatabaseHas('users', ['id' => $operator->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_guests_cannot_call_the_route(): void
    {
        $this->deleteJson(route('social-auth.account.destroy'))->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $account
     */
    private function kakaoUser(array $account = []): User
    {
        $user = User::create(['name' => null, 'email' => null, 'password' => null]);

        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'kakao',
            'provider_id' => '1234567890',
            'access_token' => 'kakao-access-token',
            ...$account,
        ]);

        return $user;
    }

    /**
     * Shapes from the "토큰 갱신" and "연결 해제" sections of Kakao's Login REST API reference, read on 2027-01-01.
     */
    private function fakeKakao(): void
    {
        Http::fake([
            'https://kauth.kakao.com/oauth/token' => Http::response([
                'access_token' => 'refreshed-access-token',
                'token_type' => 'bearer',
                'expires_in' => 43199,
            ]),
            'https://kapi.kakao.com/v1/user/unlink' => Http::response(['id' => 1234567890]),
        ]);
    }
}
