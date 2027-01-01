<?php

declare(strict_types=1);

use Cable8mm\LaravelSocialAuth\Facades\SocialAuth;
use Cable8mm\LaravelSocialAuth\Models\SocialAccount;
use Cable8mm\LaravelSocialAuth\Services\SocialLoginManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Workbench\App\Http\Middleware\ApplyPlaygroundOptions;
use Workbench\App\Http\Middleware\RecordNotification;
use Workbench\App\Models\User;

Route::get('/', function () {
    return view('workbench::home', ['user' => auth()->user()]);
});

Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => '입력한 이메일 또는 비밀번호가 올바르지 않습니다.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended('/profile');
    });

    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::post('/register', function (Request $request) {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'password' => Hash::make($attributes['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/profile')->with('success', '회원가입이 완료되었습니다.');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', function (Request $request) {
        return view('profile', ['user' => $request->user()]);
    })->name('profile');

    Route::patch('/profile/credentials', function (Request $request) {
        $user = $request->user();
        $attributes = $request->validate([
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->email = $attributes['email'] ?: null;
        if (! empty($attributes['password'])) {
            $user->password = Hash::make($attributes['password']);
        }
        $user->save();

        return redirect('/profile')->with('success', '이메일과 비밀번호가 업데이트되었습니다.');
    })->name('profile.credentials.update');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    })->name('logout');
});

Route::get('/test/social-auth/prepare-consent', function () {
    Session::forget('url.intended');
    Session::put(config('social-auth.session.intended'), '/');
    Session::put(config('social-auth.session.pending_registration'), [
        'provider' => 'google',
        'provider_id' => 'dusk-google-user',
        'email' => 'dusk@example.com',
        'email_verified' => true,
        'name' => 'Dusk User',
        'nickname' => null,
        'avatar' => null,
        'access_token' => null,
        'refresh_token' => null,
        'token_expires_at' => null,
        'raw' => [],
    ]);

    return redirect()->route('social-auth.consent');
});

// React buttons, application-owned consent screen, and account deletion.
Route::get('/playground', function (Request $request) {
    $user = $request->user();

    return view('playground', [
        'user' => $user,
        'config' => SocialAuth::clientConfig(),
        'options' => ApplyPlaygroundOptions::chosen($request),
        'notifications' => RecordNotification::received(),
        'labels' => [
            'skip_profile' => '회원번호와 토큰만 저장 (store_profile)',
            'return_to_origin' => '실패하면 시작한 화면으로 (failure_returns_to_origin)',
            'own_consent' => '직접 만든 동의 화면 사용 (registration_consent)',
            'refuse_deletion' => '앱이 탈퇴를 거부 (deleting 이벤트)',
        ],
        'accounts' => $user === null ? [] : SocialAccount::query()->where('user_id', $user->getKey())->get()->map(fn (SocialAccount $account): array => [
            'provider' => $account->provider,
            'provider_id' => $account->provider_id,
            'email' => $account->email ?? '없음',
            'nickname' => $account->nickname ?? '없음',
            'avatar' => $account->avatar === null ? '없음' : '있음',
            'raw' => empty($account->raw) ? '없음' : implode(', ', array_keys($account->raw)),
            'access_token' => $account->access_token === null ? '없음' : '있음 (암호화)',
            'refresh_token' => $account->refresh_token === null ? '없음' : '있음 (암호화)',
            'token_expires_at' => $account->token_expires_at === null
                ? '없음'
                : $account->token_expires_at->toDateTimeString().($account->token_expires_at->isPast() ? ' (만료됨)' : ''),
        ])->all(),
    ]);
})->name('playground');

Route::post('/playground/options', function (Request $request) {
    $options = array_intersect(ApplyPlaygroundOptions::OPTIONS, (array) $request->input('options', []));

    return redirect()->route('playground')
        ->withCookie(cookie(ApplyPlaygroundOptions::COOKIE, implode(',', $options)))
        ->with('success', '설정을 적용했어요.');
})->name('playground.options');

Route::get('/playground/consent', function () {
    $form = SocialAuth::consentForm();

    return $form === null ? redirect()->route('playground') : view('playground-consent', ['form' => $form]);
});

// Starts like a button does, then returns with a state the server did not issue.
Route::get('/playground/fail', function () {
    app(SocialLoginManager::class)->rememberIntendedUrl('/playground');

    return redirect()->route('social-auth.callback', ['provider' => 'kakao', 'state' => 'wrong']);
})->name('playground.fail');

Route::post('/playground/expire', function (Request $request) {
    SocialAccount::query()->where('user_id', $request->user()->getKey())->update(['token_expires_at' => now()->subDay()]);

    return redirect()->route('playground')->with('success', '저장된 토큰을 만료된 것으로 바꿨어요.');
})->middleware('auth')->name('playground.expire');
