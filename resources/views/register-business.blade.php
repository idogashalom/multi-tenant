@extends('layouts.app')

@section('content')
    <div class="card glass-card mx-auto" style="max-width: 600px;">
        <div class="card-body">
            <h1 class="h4 mb-3 app-heading">Register your business</h1>
            <p class="text-muted app-muted">Create a new tenant and provision an isolated database for your organization.</p>
            <form method="POST" action="{{ route('register-business.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label app-label">Business Name</label>
                    <input type="text" name="business_name" value="{{ old('business_name') }}" class="form-control"
                        required>
                </div>
                <div class="mb-3">
                    <label class="form-label app-label">Domain</label>
                    <input type="text" name="domain" value="{{ old('domain') }}" class="form-control" required
                        placeholder="company1.app.test">
                </div>
                <div class="mb-3">
                    <label class="form-label app-label">Database Name <span
                            class="text-muted app-muted">(optional)</span></label>
                    <input type="text" name="database_name" value="{{ old('database_name') }}" class="form-control"
                        placeholder="Leave blank to auto-generate">
                </div>
                <div class="mb-3">
                    <label class="form-label app-label">Email <span class="text-muted app-muted">(optional)</span></label>
                    <input type="email" name="owner_email" value="{{ old('owner_email') }}" class="form-control"
                        placeholder="Add email later in profile if you prefer">
                </div>
                <div class="mb-3">
                    <label class="form-label app-label">Password</label>
                    <input type="password" name="owner_password" class="form-control" required>
                </div>
                <button class="btn btn-primary app-btn-primary">Register Business</button>
            </form>

            <div class="auth-toggle">
                <span class="app-muted">Already have an account?</span>
                <a href="{{ route('login') }}" class="auth-toggle__link">Login</a>
            </div>
        </div>
    </div>
@endsection
