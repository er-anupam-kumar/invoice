@extends('layouts.app')
@section('title', 'Sign in')

@push('styles')
<style>
    .login-page {
        min-height: calc(100vh - 3rem);
        margin: -1.5rem;
        padding: clamp(1rem, 3vw, 2.5rem);
        display: grid;
        place-items: center;
        background:
            radial-gradient(circle at 8% 12%, rgba(37, 99, 235, .09), transparent 28rem),
            radial-gradient(circle at 92% 88%, rgba(20, 184, 166, .09), transparent 25rem),
            #f3f6fb;
    }

    .login-card {
        width: min(1120px, 100%);
        min-height: 640px;
        display: grid;
        grid-template-columns: 1.03fr .97fr;
        overflow: hidden;
        background: #fff;
        border: 1px solid rgba(148, 163, 184, .2);
        border-radius: 30px;
        box-shadow: 0 30px 80px rgba(15, 23, 42, .12);
    }

    .login-story {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: clamp(2rem, 4vw, 4rem);
        color: #f8fafc;
        background: linear-gradient(145deg, #102a43 0%, #163b5d 58%, #1e40af 150%);
    }

    .login-story::before,
    .login-story::after {
        position: absolute;
        z-index: -1;
        content: "";
        border: 1px solid rgba(255, 255, 255, .09);
        border-radius: 50%;
        pointer-events: none;
    }

    .login-story::before {
        width: 420px;
        height: 420px;
        top: 24%;
        left: -26%;
        box-shadow: 0 0 0 42px rgba(255, 255, 255, .025), 0 0 0 84px rgba(255, 255, 255, .02);
    }

    .login-story::after {
        width: 260px;
        height: 260px;
        right: -14%;
        bottom: -16%;
        background: rgba(37, 99, 235, .18);
        filter: blur(2px);
    }

    .login-brand {
        display: inline-flex;
        align-items: center;
        gap: .75rem;
        color: #fff;
        text-decoration: none;
    }

    .login-brand-mark {
        width: 46px;
        height: 46px;
        display: grid;
        place-items: center;
        border: 1px solid rgba(255, 255, 255, .22);
        border-radius: 15px;
        background: rgba(255, 255, 255, .12);
        font-size: 1.35rem;
    }

    .login-brand-name {
        font-size: 1.25rem;
        font-weight: 750;
        letter-spacing: -.03em;
    }

    .login-story-copy {
        position: relative;
        max-width: 29rem;
        margin-block: auto;
        padding-block: 4rem 2rem;
    }

    .login-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        padding: .45rem .75rem;
        border: 1px solid rgba(255, 255, 255, .18);
        border-radius: 999px;
        background: rgba(255, 255, 255, .08);
        color: #dbeafe;
        font-size: .78rem;
        font-weight: 650;
        letter-spacing: .04em;
    }

    .login-story h1 {
        margin: 1rem 0;
        font-size: clamp(2.4rem, 4.5vw, 3.75rem);
        font-weight: 750;
        line-height: 1.04;
        letter-spacing: -.055em;
    }

    .login-story-copy > p {
        max-width: 27rem;
        margin: 0;
        color: rgba(226, 232, 240, .82);
        font-size: 1.05rem;
        line-height: 1.7;
    }

    .login-features {
        display: grid;
        gap: .8rem;
        margin: 1.75rem 0 0;
        padding: 0;
        list-style: none;
    }

    .login-features li {
        display: flex;
        align-items: center;
        gap: .7rem;
        color: #e2e8f0;
        font-size: .93rem;
    }

    .login-features i {
        color: #5eead4;
        font-size: 1.1rem;
    }

    .login-panel {
        display: grid;
        place-items: center;
        padding: clamp(2rem, 5vw, 5rem);
    }

    .login-form {
        width: min(100%, 410px);
    }

    .login-form h2 {
        margin-bottom: .55rem;
        color: #102a43;
        font-size: clamp(1.8rem, 3vw, 2.15rem);
        font-weight: 750;
        letter-spacing: -.045em;
    }

    .login-form-intro {
        margin-bottom: 2rem;
        color: #64748b;
        line-height: 1.6;
    }

    .login-field {
        margin-bottom: 1.2rem;
    }

    .login-field-label {
        display: block;
        margin-bottom: .5rem;
        color: #334155;
        font-size: .88rem;
        font-weight: 650;
    }

    .login-input-wrap {
        position: relative;
    }

    .login-input-icon {
        position: absolute;
        top: 50%;
        left: 1rem;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 1rem;
        pointer-events: none;
    }

    .login-input {
        min-height: 3.35rem;
        padding: .75rem 1rem .75rem 2.85rem;
        border: 1px solid #dbe3ee;
        border-radius: 12px;
        background: #f8fafc;
        color: #172033;
        transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
    }

    .login-input::placeholder {
        color: #a0aec0;
    }

    .login-input:focus {
        border-color: #3b82f6;
        background: #fff;
        box-shadow: 0 0 0 .22rem rgba(59, 130, 246, .14);
    }

    .login-remember {
        margin: .25rem 0 1.5rem;
    }

    .login-remember .form-check-input {
        width: 1.1rem;
        height: 1.1rem;
        margin-top: .15rem;
        border-color: #cbd5e1;
        cursor: pointer;
    }

    .login-remember .form-check-input:checked {
        border-color: #2563eb;
        background-color: #2563eb;
    }

    .login-remember .form-check-label {
        color: #475569;
        font-size: .88rem;
        cursor: pointer;
    }

    .login-submit {
        min-height: 3.35rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: .65rem;
        border: 0;
        border-radius: 12px;
        background: linear-gradient(100deg, #1d4ed8, #2563eb);
        box-shadow: 0 10px 22px rgba(37, 99, 235, .2);
        font-weight: 700;
        transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease;
    }

    .login-submit:hover {
        transform: translateY(-1px);
        background: linear-gradient(100deg, #1e40af, #1d4ed8);
        box-shadow: 0 13px 25px rgba(37, 99, 235, .25);
    }

    .login-submit:focus-visible {
        outline: 3px solid rgba(37, 99, 235, .3);
        outline-offset: 3px;
    }

    .login-footer {
        margin-top: 2rem;
        color: #94a3b8;
        font-size: .78rem;
        text-align: center;
    }

    @media (min-width: 768px) and (max-height: 820px) {
        .login-page {
            padding: .75rem;
        }

        .login-card {
            min-height: 0;
        }

        .login-story {
            padding: 1.5rem 2rem;
        }

        .login-story-copy {
            padding-block: 1.25rem .75rem;
        }

        .login-story h1 {
            margin: .7rem 0;
            font-size: clamp(2rem, 3.2vw, 2.85rem);
        }

        .login-story-copy > p {
            font-size: .95rem;
            line-height: 1.5;
        }

        .login-features {
            gap: .55rem;
            margin-top: 1rem;
        }

        .login-panel {
            padding: 1.5rem;
        }

        .login-form-intro {
            margin-bottom: 1.25rem;
        }

        .login-field {
            margin-bottom: .85rem;
        }

        .login-input,
        .login-submit {
            min-height: 3rem;
        }

        .login-input {
            padding-block: .55rem;
        }

        .login-remember {
            margin: .1rem 0 1rem;
        }

        .login-footer {
            margin-top: 1.25rem;
        }
    }

    @media (min-width: 768px) and (max-height: 680px) {
        .login-story {
            padding: 1rem 1.5rem;
        }

        .login-story-copy {
            padding-block: .65rem;
        }

        .login-story h1 {
            font-size: 2rem;
        }

        .login-features {
            display: none;
        }

        .login-panel {
            padding: 1rem 1.5rem;
        }
    }

    @media (max-width: 767.98px) {
        .login-page {
            padding: 1rem;
        }

        .login-card {
            width: min(540px, 100%);
            min-height: 0;
            grid-template-columns: 1fr;
            border-radius: 24px;
        }

        .login-story {
            padding: 1.5rem 1.5rem 1.25rem;
        }

        .login-brand-mark {
            width: 40px;
            height: 40px;
            border-radius: 13px;
        }

        .login-story-copy {
            margin: 0;
            padding-block: 1.5rem 0;
        }

        .login-story h1 {
            margin: .75rem 0 .5rem;
            font-size: clamp(1.8rem, 7vw, 2.25rem);
        }

        .login-story-copy > p {
            font-size: .94rem;
        }

        .login-features {
            display: none;
        }

        .login-panel {
            padding: 1.75rem 1.5rem;
        }
    }

    @media (max-width: 575.98px) {
        .login-page {
            min-height: calc(100vh - 1.5rem);
            margin: -.75rem;
            padding: .5rem;
        }

        .login-card {
            border-radius: 20px;
        }

        .login-story {
            padding: 1.25rem 1.25rem 1rem;
        }

        .login-panel {
            padding: 1.5rem 1.25rem;
        }

        .login-form-intro {
            margin-bottom: 1.5rem;
        }
    }

    @media (max-height: 680px) {
        .login-page {
            padding: .5rem;
        }

        .login-card {
            min-height: 0;
        }

        .login-story {
            padding: .75rem 1.25rem;
        }

        .login-features {
            display: none;
        }

        .login-brand-mark {
            width: 36px;
            height: 36px;
        }

        .login-panel {
            padding: 1rem 1.25rem;
        }

        .login-form h2 {
            margin-bottom: .3rem;
            font-size: 1.65rem;
        }

        .login-form-intro {
            margin-bottom: .85rem;
        }

        .login-field {
            margin-bottom: .65rem;
        }

        .login-input,
        .login-submit {
            min-height: 2.8rem;
        }

        .login-input {
            padding-block: .45rem;
        }

        .login-remember {
            margin: 0 0 .8rem;
        }

        .login-footer {
            margin-top: .85rem;
        }
    }

    @media (max-height: 540px) {
        .login-panel {
            padding-block: .65rem;
        }

        .login-form-intro,
        .login-footer {
            display: none;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .login-input,
        .login-submit {
            transition: none;
        }

        .login-submit:hover {
            transform: none;
        }
    }
</style>
@endpush

@section('content')
<div class="login-page">
    <div class="login-card">
        <section class="login-story" aria-label="About {{ config('app.name', 'MyBill') }}">
            <a class="login-brand" href="{{ route('login') }}" aria-label="{{ config('app.name', 'MyBill') }} home">
                <span class="login-brand-mark"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i></span>
                <span class="login-brand-name">{{ config('app.name', 'MyBill') }}</span>
            </a>

            <div class="login-story-copy">
                <span class="login-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> Billing, made simpler</span>
                <h1>Your business,<br>in good balance.</h1>
                <p>Create polished invoices, keep an eye on payments, and bring your day-to-day billing together in one clear workspace.</p>

                <ul class="login-features">
                    <li><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Professional invoices in a few clicks</span></li>
                    <li><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Customers, products, and payments in sync</span></li>
                </ul>
            </div>

        </section>

        <section class="login-panel" aria-labelledby="login-heading">
            <div class="login-form">
                <h2 id="login-heading">Welcome back</h2>
                <p class="login-form-intro">Sign in to continue to your workspace.</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="login-field">
                        <label class="login-field-label" for="email">Email address</label>
                        <div class="login-input-wrap">
                            <i class="bi bi-envelope login-input-icon" aria-hidden="true"></i>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                class="form-control login-input @error('email') is-invalid @enderror"
                                placeholder="you@example.com"
                                autocomplete="username"
                                required
                                autofocus
                                aria-describedby="@error('email')email-error @enderror">
                        </div>
                        @error('email')
                            <div class="invalid-feedback d-block" id="email-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="login-field">
                        <label class="login-field-label" for="password">Password</label>
                        <div class="login-input-wrap">
                            <i class="bi bi-lock login-input-icon" aria-hidden="true"></i>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="form-control login-input @error('password') is-invalid @enderror"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                                aria-describedby="@error('password')password-error @enderror">
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block" id="password-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check login-remember">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="remember"
                            id="remember"
                            @checked(old('remember'))>
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>

                    <button class="btn btn-primary w-100 login-submit" type="submit">
                        <span>Sign in</span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <p class="login-footer">© {{ now()->year }} {{ config('app.name', 'MyBill') }}. All your billing, in one place.</p>
            </div>
        </section>
    </div>
</div>
@endsection
