@extends('laravel-2fa::layout')

@php
    $recoveryEnabled = \Laravel2fa::isRecoveryCodesEnabled();
    $initialMode = 'code';
    if ($recoveryEnabled && $errors->has('recovery_code')) {
        $initialMode = 'recovery';
    } elseif ($emailBackup && ($errors->has('email_code') || session('laravel-2fa.status') === 'code-sent')) {
        $initialMode = 'email';
    }
@endphp

@section('title', trans('laravel-2fa::laravel-2fa.two_factor_authentication'))

@section('content')
    <h1>{{ trans('laravel-2fa::laravel-2fa.two_factor_authentication') }}</h1>

    @if (session('laravel-2fa.status') === 'code-sent')
        <p class="l2fa-status">{{ trans('laravel-2fa::laravel-2fa.new_code_sent', ['email' => $email]) }}</p>
    @endif

    <form method="POST" action="{{ $action }}" id="l2fa-challenge" data-mode="{{ $initialMode }}">
        @csrf

        <div id="l2fa-mode-code">
            @if ($method === 'email')
                <p class="l2fa-text">{{ trans('laravel-2fa::laravel-2fa.challenge_email_text', ['email' => $email]) }}</p>
            @else
                <p class="l2fa-text">{{ trans('laravel-2fa::laravel-2fa.challenge_totp_text') }}</p>
            @endif
            <label class="l2fa-label" for="l2fa-code">{{ trans('laravel-2fa::laravel-2fa.code') }}</label>
            <input class="l2fa-input" id="l2fa-code" type="text" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="12" autocomplete="one-time-code" autofocus>
            @error('code')
            <p class="l2fa-error">{{ $message }}</p>
            @enderror
        </div>

        @if ($emailBackup)
            <div id="l2fa-mode-email" class="l2fa-hidden">
                <p class="l2fa-text">{{ trans('laravel-2fa::laravel-2fa.challenge_email_text', ['email' => $email]) }}</p>
                <label class="l2fa-label" for="l2fa-email-code">{{ trans('laravel-2fa::laravel-2fa.code') }}</label>
                <input class="l2fa-input" id="l2fa-email-code" type="text" name="email_code" inputmode="numeric" pattern="[0-9 ]*" maxlength="12" autocomplete="one-time-code" disabled>
                @error('email_code')
                <p class="l2fa-error">{{ $message }}</p>
                @enderror
            </div>
        @endif

        @if ($recoveryEnabled)
            <div id="l2fa-mode-recovery" class="l2fa-hidden">
                <p class="l2fa-text">{{ trans('laravel-2fa::laravel-2fa.challenge_recovery_text') }}</p>
                <label class="l2fa-label" for="l2fa-recovery-code">{{ trans('laravel-2fa::laravel-2fa.recovery_code') }}</label>
                <input class="l2fa-input" id="l2fa-recovery-code" type="text" name="recovery_code" autocomplete="off" disabled>
                @error('recovery_code')
                <p class="l2fa-error">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div class="l2fa-submit">
            <button type="submit" class="l2fa-button">{{ trans('laravel-2fa::laravel-2fa.log_in') }}</button>
        </div>

        <div class="l2fa-actions">
            @if ($emailBackup)
                <button type="submit" form="l2fa-resend" class="l2fa-link" id="l2fa-toggle-email">{{ trans('laravel-2fa::laravel-2fa.send_code_by_email') }}</button>
            @endif
            @if ($recoveryEnabled)
                <button type="button" class="l2fa-link" id="l2fa-toggle-recovery" onclick="l2faSetMode('recovery')">{{ trans('laravel-2fa::laravel-2fa.use_recovery_code') }}</button>
            @endif
            @if ($recoveryEnabled || $emailBackup)
                <button type="button" class="l2fa-link l2fa-hidden" id="l2fa-toggle-code" onclick="l2faSetMode('code')">{{ trans('laravel-2fa::laravel-2fa.use_authentication_code') }}</button>
            @endif
        </div>
    </form>

    @if ($method === 'email' || $emailBackup)
        <form method="POST" action="{{ $resendAction }}" id="l2fa-resend">
            @csrf
            <div class="l2fa-actions" @if ($emailBackup) id="l2fa-resend-actions" @endif>
                <button type="submit" class="l2fa-link">{{ trans('laravel-2fa::laravel-2fa.send_new_code') }}</button>
            </div>
        </form>
    @endif
@endsection

@if ($recoveryEnabled || $emailBackup)
    @push('scripts')
        <script>
            function l2faSetMode(mode) {
                var modes = ['code', 'email', 'recovery'];
                var resendActions = document.getElementById('l2fa-resend-actions');

                for (var i = 0; i < modes.length; i++) {
                    var active = modes[i] === mode;
                    var block = document.getElementById('l2fa-mode-' + modes[i]);
                    var toggle = document.getElementById('l2fa-toggle-' + modes[i]);

                    if (block) {
                        var input = block.querySelector('input');

                        block.classList.toggle('l2fa-hidden', !active);
                        input.disabled = !active;

                        if (active) {
                            input.focus();
                        }
                    }

                    if (toggle) {
                        toggle.classList.toggle('l2fa-hidden', active);
                    }
                }

                if (resendActions) {
                    resendActions.classList.toggle('l2fa-hidden', mode !== 'email');
                }
            }

            l2faSetMode(document.getElementById('l2fa-challenge').getAttribute('data-mode'));
        </script>
    @endpush
@endif
