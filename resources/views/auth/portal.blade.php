@extends('layouts.app')

@section('content')
    <div class="auth-shell">
        <div class="card glass-card mx-auto auth-card" style="max-width: 560px;">
            <div class="card-body">
                <div id="auth-login-panel" class="auth-panel is-active" aria-hidden="false">
                    <h1 class="h4 mb-3 app-heading">Login to your account</h1>
                    <form method="POST" action="{{ route('login.post') }}" autocomplete="on">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label app-label">Email or Business Name</label>
                            <input type="text" name="identifier" value="{{ old('identifier', old('email')) }}"
                                class="form-control" placeholder="Email or Business Name" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label class="form-label app-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <div class="auth-actions">
                            <button type="submit" class="btn btn-primary app-btn-primary">Login</button>
                        </div>
                    </form>

                    <div class="auth-toggle">
                        <span class="app-muted">Don't have an account?</span>
                        <button type="button" class="btn btn-link auth-toggle__link" data-auth-toggle="register">
                            Register
                        </button>
                    </div>
                </div>

                <div id="auth-register-panel" class="auth-panel" aria-hidden="true">
                    <h1 class="h4 mb-3 app-heading">Register your business</h1>
                    <p class="text-muted app-muted mb-3">Create a new tenant and provision an isolated database for your
                        organization.</p>
                    <form method="POST" action="{{ route('register-business.store') }}" autocomplete="on">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label app-label">Business Name</label>
                            <input type="text" name="business_name" value="{{ old('business_name') }}"
                                class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label app-label">Domain</label>
                            <input type="text" name="domain" value="{{ old('domain') }}" class="form-control" required
                                placeholder="company1.app.test">
                        </div>

                        <div class="mb-3">
                            <label class="form-label app-label">Database Name <span
                                    class="text-muted app-muted">(optional)</span></label>
                            <input type="text" name="database_name" value="{{ old('database_name') }}"
                                class="form-control" placeholder="Leave blank to auto-generate">
                        </div>

                        <div class="mb-3">
                            <label class="form-label app-label">Email <span
                                    class="text-muted app-muted">(optional)</span></label>
                            <input type="email" name="owner_email" value="{{ old('owner_email') }}" class="form-control"
                                placeholder="Add email later in profile if you prefer">
                        </div>

                        <div class="mb-3">
                            <label class="form-label app-label">Password</label>
                            <input type="password" name="owner_password" class="form-control" required>
                        </div>

                        <div class="auth-actions">
                            <button class="btn btn-primary app-btn-primary">Register</button>
                        </div>
                    </form>

                    <div class="auth-toggle">
                        <span class="app-muted">Already have an account?</span>
                        <button type="button" class="btn btn-link auth-toggle__link" data-auth-toggle="login">
                            Login
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const loginPanel = document.getElementById('auth-login-panel');
            const registerPanel = document.getElementById('auth-register-panel');
            if (!loginPanel || !registerPanel) return;

            function show(which) {
                const showLogin = which === 'login';

                loginPanel.classList.toggle('is-active', showLogin);
                loginPanel.setAttribute('aria-hidden', showLogin ? 'false' : 'true');

                registerPanel.classList.toggle('is-active', !showLogin);
                registerPanel.setAttribute('aria-hidden', showLogin ? 'true' : 'false');

                const target = (showLogin ? loginPanel : registerPanel).querySelector('input,button,select,textarea');
                if (target && typeof target.focus === 'function') target.focus();
            }

            document.addEventListener('click', function(e) {
                const btn = e.target && e.target.closest ? e.target.closest('[data-auth-toggle]') : null;
                if (!btn) return;
                e.preventDefault();
                show(btn.getAttribute('data-auth-toggle'));
            });

            // If validation errors exist for registration fields, default to Register panel.
            const hasRegisterOld = Boolean(
                '{{ old('business_name') }}' ||
                '{{ old('domain') }}' ||
                '{{ old('database_name') }}' ||
                '{{ old('owner_email') }}'
            );
            if (hasRegisterOld) show('register');
        })();
    </script>
@endsection
