@extends('layouts.app')

@section('content')
    <div class="workbench-auth-shell">
        <div class="workbench-auth-card">
            <p class="workbench-kicker">Playground</p>
            <h1>직접 만든 동의 화면</h1>
            @if (session('error'))
                <div class="workbench-alert workbench-alert--error" role="alert">{{ session('error') }}</div>
            @endif
            <div class="mt-4" data-react="consent" data-props="{{ json_encode(['form' => $form, 'csrf' => csrf_token()]) }}"></div>
        </div>
    </div>
    @vite('resources/js/playground.jsx')
@endsection
