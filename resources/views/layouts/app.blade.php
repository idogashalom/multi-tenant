<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Business SaaS') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('css/premium-theme.css') }}">
</head>

<body class="app-shell">
    <div class="app-bg">
        <div class="app-bg__glow app-bg__glow--a"></div>
        <div class="app-bg__glow app-bg__glow--b"></div>
        <div class="app-bg__glow app-bg__glow--c"></div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-dark app-navbar mb-4">
        <div class="container">
            <a class="navbar-brand app-brand" href="{{ route('dashboard') }}">Multi-Tenant System</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    @if (session('tenant_user_name'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('products.index') }}">Products</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('sales.index') }}">Sales</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('profile.edit') }}">Profile</a></li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-light app-btn-outline"
                                    type="submit">Logout</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Login</a></li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>

    <div class="container app-container">
        @if (session('success'))
            <div class="alert alert-success app-alert">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger app-alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger app-alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </div>
</body>

</html>
