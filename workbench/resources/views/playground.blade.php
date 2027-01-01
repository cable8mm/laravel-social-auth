@extends('layouts.app')

@section('content')
    <div class="workbench-shell">
        <header class="workbench-header">
            <div>
                <p class="workbench-kicker">Playground</p>
                <h1>React 로그인과 탈퇴 시험</h1>
            </div>
            <div class="workbench-header__actions">
                @if ($user)
                    <span class="workbench-status workbench-status--signed-in" data-testid="playground-user">로그인됨: 사용자 {{ $user->id }}</span>
                @else
                    <span class="workbench-status">로그인되지 않음</span>
                @endif
                <a class="workbench-link" href="{{ url('/') }}">홈</a>
            </div>
        </header>

        <main class="workbench-card">
            @foreach (['success', 'error'] as $kind)
                @if (session($kind))
                    <div class="workbench-alert workbench-alert--{{ $kind }}" role="status">{{ session($kind) }}</div>
                @endif
            @endforeach
            @if (session('deletion'))
                <div class="workbench-alert workbench-alert--success" data-testid="deletion-result">
                    @foreach (session('deletion') as $provider => $revoked)
                        {{ $provider }} 연결 끊기: {{ $revoked ? '성공' : '실패' }}
                    @endforeach
                </div>
            @endif

            <h2>1. 설정</h2>
            <form method="POST" action="{{ route('playground.options') }}" class="workbench-form mt-4">
                @csrf
                @foreach ($labels as $option => $label)
                    <label class="workbench-checkbox">
                        <input type="checkbox" name="options[]" value="{{ $option }}" @checked(in_array($option, $options, true))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
                <button class="workbench-secondary-button" type="submit">설정 적용</button>
            </form>

            <div class="workbench-divider"></div>

            @guest
                <h2>2. 로그인</h2>
                <div class="mt-4" data-react="login" data-props="{{ json_encode(['config' => $config, 'context' => 'login']) }}"></div>
                <p class="workbench-muted"><a class="workbench-link" href="{{ route('playground.fail') }}">로그인 실패 만들기</a></p>
            @else
                <h2>2. 저장된 SNS 계정</h2>
                @forelse ($accounts as $account)
                    <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 text-sm" data-testid="stored-account">
                        @foreach ($account as $name => $value)
                            <dt class="text-zinc-500">{{ $name }}</dt>
                            <dd class="break-all">{{ $value }}</dd>
                        @endforeach
                    </dl>
                @empty
                    <p class="workbench-muted">연결된 SNS 계정이 없어요.</p>
                @endforelse

                <div class="workbench-divider"></div>

                <h2>3. 토큰 만료와 탈퇴</h2>
                <p class="workbench-muted">토큰을 만료시킨 뒤 탈퇴하면, 토큰을 갱신하고 나서 연결을 끊는지 볼 수 있어요.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('playground.expire') }}">
                        @csrf
                        <button class="workbench-secondary-button" type="submit">토큰 만료시키기</button>
                    </form>
                    <form method="POST" action="{{ route('social-auth.account.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <button class="workbench-secondary-button" type="submit">탈퇴</button>
                    </form>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="workbench-secondary-button" type="submit">로그아웃</button>
                    </form>
                </div>
            @endguest

            <div class="workbench-divider"></div>

            <h2>받은 웹훅 알림</h2>
            <p class="workbench-muted">카카오에서 연결을 끊으면 알림이 오고, 카카오로만 로그인하는 사용자는 삭제돼요. 알림이 온 뒤 새로고침해 주세요.</p>
            @forelse ($notifications as $notification)
                <p class="mt-3 text-sm" data-testid="notification">
                    {{ $notification['time'] }} · {{ $notification['path'] }}<br>
                    {{ implode(', ', $notification['events']) ?: '읽을 수 없는 알림' }} · 응답 {{ $notification['status'] }} · 삭제된 사용자 {{ $notification['deleted'] }}명
                </p>
            @empty
                <p class="workbench-muted">아직 받은 알림이 없어요.</p>
            @endforelse
        </main>
    </div>
    @vite('resources/js/playground.jsx')
@endsection
