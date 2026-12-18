<div class="auth-provider-actions">
    <button
        class="secondary-button google-sign-in-button"
        type="button"
        data-supabase-google-sign-in
        data-supabase-url="{{ config('services.supabase.url') }}"
        data-supabase-key="{{ config('services.supabase.key') }}"
        data-redirect-url="{{ route('supabase.callback') }}"
    >
        <span class="google-mark" aria-hidden="true">G</span>
        <span>Lanjutkan dengan Google</span>
    </button>
    <p class="input-error google-auth-error" data-google-auth-error role="alert" hidden></p>
</div>
<div class="auth-divider" aria-hidden="true"><span>atau gunakan email</span></div>
