@extends('layouts.app')
@section('title', 'Register')

@section('content')
<style>
    /* AdaptiveHub Layout Guide Implementation */
    .lw-container * { box-sizing: border-box; }
    
    .lw { display: flex; flex-direction: row; min-height: 100vh; overflow: hidden; font-family: 'Inter', 'Plus Jakarta Sans', sans-serif; background: #fff; color: #111827; position: absolute; inset: 0; z-index: 50; }
    
    /* LEFT PANEL */
    .lw-left { width: 52%; display: flex; flex-direction: column; justify-content: space-between; padding: 48px 64px; overflow: hidden; background: linear-gradient(145deg, hsl(228,100%,59%) 0%, hsl(228,80%,42%) 45%, hsl(228,72%,22%) 100%); position: relative; color: white; animation: lw-slideLeft 0.55s cubic-bezier(0.22,1,0.36,1) both; }
    
    @media (min-width: 1280px) {
        .lw-left { width: 55%; padding: 64px; }
    }
    @media (max-width: 1023px) {
        .lw-left { display: none; }
    }

    /* Blobs */
    .lw-blob { position: absolute; border-radius: 50%; pointer-events: none; z-index: 0; }
    .lw-b1 { top: -140px; right: -140px; width: 500px; height: 500px; background: rgba(255,255,255,.07); animation: lw-float1 4s ease-in-out infinite; }
    .lw-b2 { bottom: -100px; right: -60px; width: 300px; height: 300px; background: rgba(255,255,255,.05); animation: lw-float2 5s ease-in-out infinite; }
    .lw-b3 { bottom: 30%; left: -120px; width: 240px; height: 240px; background: rgba(255,255,255,.04); animation: lw-float3 3.5s ease-in-out infinite 0.5s; }

    .lw-grid { position: absolute; inset: 0; opacity: 0.04; pointer-events: none; background-image: linear-gradient(rgba(255,255,255,.5) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.5) 1px, transparent 1px); background-size: 48px 48px; z-index: 0; }

    .lw-logo { z-index: 1; display: flex; align-items: center; gap: 12px; }
    .lw-logo-icon { width: 44px; height: 44px; border-radius: 13px; background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.20); display: flex; align-items: center; justify-content: center; transition: transform .2s, box-shadow .2s; }
    .lw-logo-icon:hover { transform: scale(1.08); box-shadow: 0 0 0 3px rgba(255,255,255,.2), 0 8px 24px -4px rgba(0,0,0,.3); }
    .lw-logo-name { font-size: 15px; font-weight: 800; letter-spacing: -.02em; margin: 0; line-height: 1.2; }
    .lw-logo-tag { font-size: 11px; font-weight: 500; color: rgba(255,255,255,.55); margin: 0; }

    .lw-hero { z-index: 1; margin: auto 0; }
    .lw-ai-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.20); font-size: 11px; font-weight: 600; letter-spacing: .09em; text-transform: uppercase; margin-bottom: 16px; }
    .lw-hero h1 { font-size: 2.6rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; margin: 0 0 16px 0; }
    .lw-hero h1 span { color: rgba(255,255,255,.70); }
    @media (min-width: 1280px) { .lw-hero h1 { font-size: 3rem; } }
    .lw-hero p { font-size: .9rem; font-weight: 500; line-height: 1.7; max-width: 340px; margin: 0 0 28px 0; color: rgba(255,255,255,.8); }

    .lw-feat { display: flex; align-items: flex-start; gap: 16px; margin-bottom: 16px; animation: lw-featureIn 0.4s ease-out both; }
    .lw-feat:nth-child(1) { animation-delay: 0.3s; }
    .lw-feat:nth-child(2) { animation-delay: 0.4s; }
    .lw-feat:nth-child(3) { animation-delay: 0.5s; }
    
    .lw-feat-icon { width: 42px; height: 42px; border-radius: 10px; background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: background .2s, transform .2s; }
    .lw-feat:hover .lw-feat-icon { background: rgba(255,255,255,.22); transform: scale(1.1); }
    .lw-feat h3 { font-size: 13px; font-weight: 600; margin: 0 0 4px 0; }
    .lw-feat p { font-size: 12px; font-weight: 400; line-height: 1.5; color: rgba(255,255,255,.50); margin: 0; }

    .lw-lp-footer { z-index: 1; font-size: 11px; color: rgba(255,255,255,.30); }

    /* RIGHT PANEL */
    .lw-right { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px 48px; overflow-y: auto; background: #fff; }
    @media (max-width: 1023px) { .lw-right { padding: 40px; } }
    @media (max-width: 639px) { .lw-right { padding: 32px 24px 48px; } }

    .lw-mob-logo { display: none; align-items: center; gap: 12px; margin-bottom: 40px; animation: lw-slideDown 0.4s ease-out both; }
    @media (max-width: 1023px) { .lw-mob-logo { display: flex; } }
    .lw-mob-icon { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, hsl(228,100%,62%), hsl(228,72%,45%)); display: flex; align-items: center; justify-content: center; color: white; }
    .lw-mob-logo h2 { font-size: 16px; font-weight: 800; margin: 0; letter-spacing: -.02em; color: #111827; }

    .lw-card { width: 100%; max-width: 400px; animation: lw-slideUp 0.5s cubic-bezier(0.22,1,0.36,1) both 0.1s; }
    @media (max-width: 639px) { .lw-card { max-width: 100%; } }

    .lw-card-head { margin-bottom: 32px; }
    .lw-card-head h2 { font-size: 1.75rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.2; margin: 0 0 8px 0; color: #111827; }
    @media (max-width: 639px) { .lw-card-head h2 { font-size: 1.5rem; } }
    .lw-card-head p { font-size: 14px; font-weight: 500; color: #6b7280; margin: 0; }

    .lw-form { display: flex; flex-direction: column; gap: 20px; }
    .lw-field { display: flex; flex-direction: column; gap: 8px; position: relative; }
    .lw-field label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .09em; color: #6b7280; }
    
    .lw-input { width: 100%; border: 1.5px solid #e5e7eb; background: rgba(249,250,251,.5); border-radius: 12px; padding: 13px 16px; font-size: 14px; font-weight: 500; font-family: inherit; color: #111827; transition: border-color .2s, box-shadow .2s, background .2s; outline: none; }
    .lw-input:hover { border-color: rgba(209,213,219,.8); background: rgba(249,250,251,.7); }
    .lw-input:focus { border-color: hsl(228, 100%, 59%, .5); box-shadow: 0 0 0 3px hsl(228, 100%, 59%, .15); background: #fff; }
    
    .lw-input-wrap { position: relative; display: flex; align-items: center; }

    .lw-btn { background: linear-gradient(135deg, hsl(228,100%,62%), hsl(228,72%,45%)); box-shadow: 0 4px 24px -4px hsla(228, 100%, 59%, 0.45), 0 1px 4px -1px hsla(228, 72%, 35%, 0.2); border-radius: 12px; padding: 14px; border: none; color: #fff; font-size: 14px; font-weight: 700; font-family: inherit; cursor: pointer; transition: background .2s, box-shadow .2s, transform .2s, opacity .2s; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; }
    .lw-btn:hover:not(:disabled) { background: linear-gradient(135deg, hsl(228,100%,57%), hsl(228,72%,40%)); box-shadow: 0 6px 28px -4px hsla(228, 100%, 59%, 0.55), 0 2px 8px -2px hsla(228, 72%, 35%, 0.25); transform: translateY(-1px); }
    .lw-btn:active:not(:disabled) { transform: translateY(0) scale(.99); }
    .lw-btn:disabled { opacity: .4; cursor: not-allowed; box-shadow: none; }
    
    .lw-spinner { display: none; width: 18px; height: 18px; border: 2.5px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: lw-spin .8s linear infinite; }
    .lw-btn.lw-loading .lw-spinner { display: block; }
    .lw-btn.lw-loading .lw-btn-arrow { display: none; }

    .lw-role-note { font-size: 11.5px; font-weight: 400; line-height: 1.65; text-align: center; color: #6b7280; margin-top: 16px; margin-bottom: 0; }
    
    .lw-register-link { text-align: center; margin-top: 24px; font-size: 13px; font-weight: 500; color: #6b7280; }
    .lw-register-link a { font-weight: 700; color: hsl(228, 100%, 50%); text-decoration: none; transition: color .2s; margin-left: 4px; }
    .lw-register-link a:hover { color: hsl(228, 80%, 42%); }

    .lw-error { font-size: 12px; color: #dc2626; margin-top: 4px; font-weight: 500; }
    .lw-alert { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 12px 16px; border-radius: 12px; font-size: 13px; font-weight: 500; margin-bottom: 24px; }

    /* Animations */
    @keyframes lw-slideLeft { from { opacity: 0; transform: translateX(-32px); } to { opacity: 1; transform: translateX(0); } }
    @keyframes lw-slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes lw-slideDown { from { opacity: 0; transform: translateY(-12px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes lw-featureIn { from { opacity: 0; transform: translateX(-16px); } to { opacity: 1; transform: translateX(0); } }
    @keyframes lw-float1 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(-30px, 38px); } }
    @keyframes lw-float2 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(26px, -34px); } }
    @keyframes lw-float3 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(-20px, -28px); } }
    @keyframes lw-spin { to { transform: rotate(360deg); } }

    @media (max-height: 750px) {
        .lw-left { padding: 32px 48px; }
        .lw-hero h1 { font-size: 2.1rem; margin-bottom: 8px; }
        .lw-hero p { margin-bottom: 16px; }
        .lw-feat { margin-bottom: 10px; }
        .lw-feat-icon { width: 36px; height: 36px; }
        
        .lw-right { padding: 24px 32px; }
        .lw-card-head { margin-bottom: 20px; }
        .lw-card-head h2 { font-size: 1.5rem; }
        .lw-form { gap: 14px; }
        .lw-field { gap: 6px; }
        .lw-input { padding: 10px 14px; }
        .lw-divider { margin: 16px 0 12px 0; }
        .lw-register-link { margin-top: 16px; }
        .lw-btn { padding: 11px; }
    }

    @media (prefers-reduced-motion) {
        .lw-left, .lw-card, .lw-mob-logo, .lw-feat { animation: none !important; opacity: 1 !important; transform: none !important; }
        .lw-blob { animation: none !important; }
    }
</style>

<div class="lw-container">
    <div class="lw" id="loginWrapper">
        <!-- LEFT PANEL -->
        <div class="lw-left">
            <div class="lw-blob lw-b1"></div>
            <div class="lw-blob lw-b2"></div>
            <div class="lw-blob lw-b3"></div>
            <div class="lw-grid"></div>

            <div class="lw-logo">
                <div class="lw-logo-icon">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.83 5.48 9.25 5 7.5 5S4.17 5.48 3 6.25v13C4.17 18.48 5.75 18 7.5 18s3.33.48 4.5 1.25m0-13C13.17 5.48 14.75 5 16.5 5c1.75 0 3.33.48 4.5 1.25v13C19.83 18.48 18.25 18 16.5 18c-1.75 0-3.33.48-4.5 1.25" />
                    </svg>
                </div>
                <div>
                    <p class="lw-logo-name">Bleu Open Library</p>
                    <p class="lw-logo-tag">Academic Library Platform</p>
                </div>
            </div>

            <div class="lw-hero">
                <div class="lw-ai-badge">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    Join the Community
                </div>
                <h1>Empower your<br>academic<br><span>journey.</span></h1>
                <p>Register your school account to access our rich collection, track checkouts, and receive AI-driven recommendations.</p>

                <div>
                    <div class="lw-feat">
                        <div class="lw-feat-icon">
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                        </div>
                        <div>
                            <h3>Vast Library Access</h3>
                            <p>Explore thousands of structured materials instantly.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lw-lp-footer">
                &copy; 2026 Bleu Open Library &middot; v1.0.0
            </div>
        </div>

        <!-- RIGHT PANEL -->
        <div class="lw-right">
            <div class="lw-mob-logo">
                <div class="lw-mob-icon">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.83 5.48 9.25 5 7.5 5S4.17 5.48 3 6.25v13C4.17 18.48 5.75 18 7.5 18s3.33.48 4.5 1.25m0-13C13.17 5.48 14.75 5 16.5 5c1.75 0 3.33.48 4.5 1.25v13C19.83 18.48 18.25 18 16.5 18c-1.75 0-3.33.48-4.5 1.25" /></svg>
                </div>
                <h2>Bleu Open Library</h2>
            </div>

            <div class="lw-card">
                <div class="lw-card-head">
                    <h2>Create account</h2>
                    <p>Join the Bleu Open Library community.</p>
                </div>

                <form class="lw-form" id="registerForm" method="POST" action="{{ route('register') }}">
                    @csrf
                    
                    <div class="lw-field">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" class="lw-input" value="{{ old('name') }}" placeholder="Enter your full name" required autofocus>
                        @error('name')<div class="lw-error">&bull; {{ $message }}</div>@enderror
                    </div>

                    <div class="lw-field">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" class="lw-input" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email">
                        @error('email')<div class="lw-error">&bull; {{ $message }}</div>@enderror
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="lw-field">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" class="lw-input" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;" required autocomplete="new-password">
                        </div>

                        <div class="lw-field">
                            <label for="password_confirmation">Confirm</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="lw-input" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;" required autocomplete="new-password">
                        </div>
                    </div>
                    @error('password')<div class="lw-error" style="margin-top: -12px;">&bull; {{ $message }}</div>@enderror

                    <button type="submit" class="lw-btn" id="submitBtn" disabled style="margin-top: 8px;">
                        <div class="lw-spinner"></div>
                        <span id="btnText">Create Account</span>
                        <svg class="lw-btn-arrow" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                    </button>

                    <p class="lw-role-note">
                        Register a free account to access our vast catalog, manage your reservations, and borrow books.
                    </p>

                    <div class="lw-register-link">
                        Already have an account? <a href="{{ route('login') }}">Sign in</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('registerForm');
        const name = document.getElementById('name');
        const email = document.getElementById('email');
        const password = document.getElementById('password');
        const passwordConf = document.getElementById('password_confirmation');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        
        const checkForm = () => {
            submitBtn.disabled = !(name.value.trim() && email.value.trim() && password.value.trim() && passwordConf.value.trim());
        };

        name.addEventListener('input', checkForm);
        email.addEventListener('input', checkForm);
        password.addEventListener('input', checkForm);
        passwordConf.addEventListener('input', checkForm);
        checkForm(); // init check

        form.addEventListener('submit', (e) => {
            if (submitBtn.disabled) { e.preventDefault(); return; }
            submitBtn.classList.add('lw-loading');
            submitBtn.disabled = true;
            btnText.innerText = 'Creating account...';
        });
        
        // Exit animation on links
        document.querySelectorAll('a').forEach(a => {
            a.addEventListener('click', (e) => {
                const href = a.getAttribute('href');
                if (href && !href.startsWith('javascript:') && !href.startsWith('#')) {
                    e.preventDefault();
                    const wrapper = document.getElementById('loginWrapper');
                    wrapper.style.transition = 'opacity 0.09s ease, transform 0.09s ease';
                    wrapper.style.opacity = '0';
                    wrapper.style.transform = 'translateY(-6px)';
                    setTimeout(() => window.location.href = href, 100);
                }
            });
        });
    });
</script>
@endsection
