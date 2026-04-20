@extends('layouts.app')

@section('content')
    <div class="card glass-card mx-auto" style="max-width: 600px;">
        <div class="card-body">
            <h1 class="h4 mb-3 app-heading">Edit Profile</h1>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label app-label">Name</label>
                    <input type="text" name="name" value="{{ old('name', optional($user)->name) }}" class="form-control"
                        required>
                </div>

                <div class="mb-3">
                    <label class="form-label app-label">Email <span class="text-muted app-muted">(optional)</span></label>
                    <input type="email" name="email" value="{{ old('email', optional($user)->email) }}"
                        class="form-control" placeholder="Leave blank if you don't want to set an email">
                </div>

                <div class="mb-3">
                    <label class="form-label app-label">Current Password <span class="text-muted app-muted">(required to
                            change password)</span></label>
                    <input type="password" name="current_password" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label app-label">New Password <span class="text-muted app-muted">(leave blank to keep
                            current)</span></label>
                    <input type="password" name="password" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label app-label">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control">
                </div>

                <button class="btn btn-primary app-btn-primary">Update Profile</button>
            </form>
        </div>
    </div>
@endsection
