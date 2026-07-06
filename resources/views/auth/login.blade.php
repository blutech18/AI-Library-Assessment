@extends('layouts.app')
@section('title', 'Sign in')

@section('content')
<style>
    /* AdaptiveHub Login Page Layout Guide Implementation */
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
    .lw-pw-toggle { position: absolute; right: 8px; width: 32px; height: 32px; border-radius: 8px; border: none; background: transparent; color: #9ca3af; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: color .2s, background .2s; }
    .lw-pw-toggle:hover { color: #374151; background: #f3f4f6; }
    .lw-input.password { padding-right: 44px; }

    .lw-forgot-wrap { text-align: center; margin-top: -4px; margin-bottom: 4px; }
    .lw-forgot-wrap a { font-size: 13px; font-weight: 600; color: hsl(228, 100%, 50%); text-decoration: none; transition: color .2s; }
    .lw-forgot-wrap a:hover { color: hsl(228, 80%, 42%); }

    .lw-btn { background: linear-gradient(135deg, hsl(228,100%,62%), hsl(228,72%,45%)); box-shadow: 0 4px 24px -4px hsla(228, 100%, 59%, 0.45), 0 1px 4px -1px hsla(228, 72%, 35%, 0.2); border-radius: 12px; padding: 14px; border: none; color: #fff; font-size: 14px; font-weight: 700; font-family: inherit; cursor: pointer; transition: background .2s, box-shadow .2s, transform .2s, opacity .2s; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; }
    .lw-btn:hover:not(:disabled) { background: linear-gradient(135deg, hsl(228,100%,57%), hsl(228,72%,40%)); box-shadow: 0 6px 28px -4px hsla(228, 100%, 59%, 0.55), 0 2px 8px -2px hsla(228, 72%, 35%, 0.25); transform: translateY(-1px); }
    .lw-btn:active:not(:disabled) { transform: translateY(0) scale(.99); }
    .lw-btn:disabled { opacity: .4; cursor: not-allowed; box-shadow: none; }
    
    .lw-spinner { display: none; width: 18px; height: 18px; border: 2.5px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: lw-spin .8s linear infinite; }
    .lw-btn.lw-loading .lw-spinner { display: block; }
    .lw-btn.lw-loading .lw-btn-arrow { display: none; }

    .lw-role-note { font-size: 11.5px; font-weight: 400; line-height: 1.65; text-align: center; color: #6b7280; margin-top: 16px; margin-bottom: 0; }
    
    .lw-divider { display: flex; align-items: center; text-align: center; margin: 24px 0 16px 0; color: #9ca3af; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
    .lw-divider::before, .lw-divider::after { content: ''; flex: 1; border-bottom: 1px solid #e5e7eb; }
    .lw-divider::before { margin-right: 12px; }
    .lw-divider::after { margin-left: 12px; }

    .lw-guest-btn { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 13px 16px; border: 1.5px solid #e5e7eb; border-radius: 12px; background: transparent; color: #4b5563; font-size: 14px; font-weight: 600; text-decoration: none; transition: border-color .2s, background .2s, color .2s; }
    .lw-guest-btn:hover { border-color: #d1d5db; background: #f9fafb; color: #111827; }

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
        .lw-guest-btn { padding: 10.5px 14px; }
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
                    <p class="lw-logo-name">Adaptive Library</p>
                    <p class="lw-logo-tag">Academic Library Platform</p>
                </div>
            </div>

            <div class="lw-hero">
                <div class="lw-ai-badge">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    AI-Powered Library
                </div>
                <h1>Knowledge that<br>empowers<br><span>every reader.</span></h1>
                <p>A smarter way for schools to manage resources, catalog materials, and deliver personalized book recommendations.</p>

                <div>
                    <div class="lw-feat">
                        <div class="lw-feat-icon">
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                        </div>
                        <div>
                            <h3>Smart Cataloging</h3>
                            <p>AI-powered extraction and classification of materials.</p>
                        </div>
                    </div>
                    <div class="lw-feat">
                        <div class="lw-feat-icon">
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                        </div>
                        <div>
                            <h3>Rich Collection</h3>
                            <p>Structured books, guides, and materials across all subjects.</p>
                        </div>
                    </div>
                    <div class="lw-feat">
                        <div class="lw-feat-icon">
                            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                        </div>
                        <div>
                            <h3>Circulation Management</h3>
                            <p>Seamlessly manage checkouts, returns, and members.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lw-lp-footer">
                &copy; 2026 Adaptive Library &middot; v1.0.0
            </div>
        </div>

        <!-- RIGHT PANEL -->
        <div class="lw-right">
            <div class="lw-mob-logo">
                <div class="lw-mob-icon">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.83 5.48 9.25 5 7.5 5S4.17 5.48 3 6.25v13C4.17 18.48 5.75 18 7.5 18s3.33.48 4.5 1.25m0-13C13.17 5.48 14.75 5 16.5 5c1.75 0 3.33.48 4.5 1.25v13C19.83 18.48 18.25 18 16.5 18c-1.75 0-3.33.48-4.5 1.25" /></svg>
                </div>
                <h2>Adaptive Library</h2>
            </div>

            <div class="lw-card">
                <div class="lw-card-head">
                    <h2>Welcome back</h2>
                    <p>Sign in to your school account to continue.</p>
                </div>

                <form class="lw-form" id="loginForm" method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="lw-field">
                        <label for="email">Email or username</label>
                        <input type="email" id="email" name="email" class="lw-input" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" autofocus>
                        @error('email')
                            <div class="lw-error">&bull; {{ $message }}</div>
                        @enderror
                    </div>

                    <div class="lw-field">
                        <label for="password">Password</label>
                        <div class="lw-input-wrap">
                            <input type="password" id="password" name="password" class="lw-input password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" autocomplete="current-password">
                            <button type="button" class="lw-pw-toggle" id="pwToggle" aria-label="Toggle password visibility">
                                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                            </button>
                        </div>
                        @error('password')
                            <div class="lw-error">&bull; {{ $message }}</div>
                        @enderror
                    </div>

                    <div class="lw-forgot-wrap">
                        <a href="javascript:void(0)" onclick="alert('Password reset is not available yet. Please contact your administrator.')">Forgot Password?</a>
                    </div>

                    <button type="submit" class="lw-btn" id="submitBtn" disabled>
                        <div class="lw-spinner"></div>
                        <span id="btnText">Sign In</span>
                        <svg class="lw-btn-arrow" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                    </button>

                    <div class="lw-divider">OR</div>
                    <a href="{{ route('books.index') }}" class="lw-guest-btn">
                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        Continue as Guest
                    </a>

                    <div class="lw-register-link">
                        Don't have an account? <a href="{{ route('register') }}">Register now</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('loginForm');
        const email = document.getElementById('email');
        const password = document.getElementById('password');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const pwToggle = document.getElementById('pwToggle');
        
        const checkForm = () => {
            submitBtn.disabled = !(email.value.trim() && password.value.trim());
        };

        email.addEventListener('input', checkForm);
        password.addEventListener('input', checkForm);
        checkForm(); // init check

        pwToggle.addEventListener('click', () => {
            const isPw = password.type === 'password';
            password.type = isPw ? 'text' : 'password';
            pwToggle.innerHTML = isPw 
                ? '<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>'
                : '<svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>';
        });

        form.addEventListener('submit', (e) => {
            if (submitBtn.disabled) { e.preventDefault(); return; }
            submitBtn.classList.add('lw-loading');
            submitBtn.disabled = true;
            btnText.innerText = 'Signing in...';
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
