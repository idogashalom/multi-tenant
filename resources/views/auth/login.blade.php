@extends('layouts.app')

@section('content')
    {{-- Kept for backwards compatibility; /login now renders auth.portal --}}
    <div class="card glass-card mx-auto" style="max-width: 500px;">
        <div class="card-body">
            <h1 class="h4 mb-3 app-heading">Login to your account</h1>
            <form method="POST" action="{{ route('login.post') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label app-label">Email or Business Name</label>
                    <input type="text" name="identifier" value="{{ old('identifier', old('email')) }}" class="form-control"
                        placeholder="Email or Business Name" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label app-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="auth-actions">
                    <button type="submit" class="btn btn-primary app-btn-primary">Login</button>
                </div>

                <div class="auth-toggle">
                    <span class="app-muted">Don't have an account?</span>
                    <a href="{{ route('register-business') }}" class="auth-toggle__link">Register</a>
                </div>
            </form>
        </div>
    </div>
@endsection
