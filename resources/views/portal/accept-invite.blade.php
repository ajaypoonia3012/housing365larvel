@extends('layouts.app')

@section('title', 'Activate Your Housing365 Portal')

@section('content')
<section class="pt-28 pb-20 bg-[#F8FAFD] min-h-screen">
    <div class="max-w-md mx-auto px-4">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-xl p-8">
            <div class="flex justify-center mb-5">
                <x-brand-logo layout="stacked" badge="PORTAL" height="104px" />
            </div>
            <h1 class="font-display text-2xl font-bold text-brand-navy mb-2 text-center">Activate Portal Access</h1>
            <p class="text-sm text-slate-500 mb-6">
                Welcome, <strong>{{ $contact->full_name }}</strong> ({{ $contact->email }}). Set your password to sign in to the Housing365 Portal.
            </p>

            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-red-50 text-red-700 text-xs space-y-1">
                    @foreach($errors->all() as $error)
                        <div>&bull; {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('portal.invite.accept', $token) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="invite-password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Password *</label>
                    <div class="relative">
                        <input id="invite-password" type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 pr-11 text-sm">
                        <button type="button"
                                data-password-toggle="invite-password"
                                aria-label="Show password"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-brand-navy focus:outline-none">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label for="invite-password-confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Confirm Password *</label>
                    <div class="relative">
                        <input id="invite-password-confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 pr-11 text-sm">
                        <button type="button"
                                data-password-toggle="invite-password-confirmation"
                                aria-label="Show password"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-brand-navy focus:outline-none">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow transition">
                    Activate &amp; Open Portal
                </button>
            </form>

            <div class="mt-5 pt-4 border-t border-slate-100 text-center text-xs text-slate-500 flex items-center justify-center gap-3">
                <a href="{{ url('/portal/login') }}" class="font-semibold text-brand-cyan hover:underline">Sign In to Portal</a>
                <span>&bull;</span>
                <a href="{{ url('/portal/password-reset/request') }}" class="font-semibold text-brand-cyan hover:underline">Forgot Password?</a>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-password-toggle'));
            if (!input) return;
            var reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            btn.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            btn.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            var icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-eye', !reveal);
                icon.classList.toggle('fa-eye-slash', reveal);
            }
            input.focus();
        });
    });
});
</script>
@endsection
