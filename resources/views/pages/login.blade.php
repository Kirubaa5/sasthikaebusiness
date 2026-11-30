<x-layout title="Sign in">
<x-page-heading title="Sign in to Sasthika." eyebrow="CUSTOMER AUTHENTICATION"/>
<section class="shell section section-topless">
    <div class="auth-panel" style="max-width: 500px; margin: 0 auto; background: var(--color-surface, #fff); padding: 2.5rem; border-radius: 12px; border: 1px solid var(--color-border, #e2e8f0); text-align: center;">
        <h2>Continue with Google</h2>
        <p class="muted" style="margin-bottom: 2rem;">Securely sign in or create your customer account with your verified Google profile to manage saved addresses and place orders.</p>

        @if($errors->has('google'))
            <div class="notice notice-error" style="margin-bottom: 1.5rem; color: #b91c1c; background: #fef2f2; padding: 0.75rem; border-radius: 6px;">
                {{ $errors->first('google') }}
            </div>
        @endif

        <a href="{{ route('auth.google.redirect') }}" class="button button-full" style="display: inline-flex; align-items: center; justify-content: center; gap: 0.75rem; background: #1a1a1a; color: #fff; padding: 0.875rem 1.5rem; border-radius: 8px; text-decoration: none; font-weight: 500;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M23.545 12.29c0-.85-.075-1.7-.227-2.53H12v4.79h6.474c-.28 1.5-1.113 2.77-2.368 3.62v3.01h3.822c2.243-2.066 3.545-5.11 3.545-8.89z" fill="#4285F4"/><path d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.822-3.01c-1.08.72-2.45 1.16-4.108 1.16-3.16 0-5.83-2.14-6.79-5.02H1.26v3.13C3.26 21.31 7.34 24 12 24z" fill="#34A853"/><path d="M5.21 14.22c-.25-.72-.39-1.49-.39-2.22s.14-1.5.39-2.22V6.65H1.26C.46 8.24 0 10.06 0 12s.46 3.76 1.26 5.35l3.95-3.13z" fill="#FBBC05"/><path d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.43-3.43C17.95 1.19 15.24 0 12 0 7.34 0 3.26 2.69 1.26 6.65l3.95 3.13c.96-2.88 3.63-5.03 6.79-5.03z" fill="#EA4335"/></svg>
            Continue with Google
        </a>

        <div style="margin-top: 2rem; font-size: 0.875rem;">
            <a class="text-link" href="{{ route('shop') }}">Return to seed catalog <x-icon name="arrow-right" /></a>
        </div>
    </div>
</section>
</x-layout>
