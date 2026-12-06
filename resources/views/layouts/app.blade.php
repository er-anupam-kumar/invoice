<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SaaS Billing') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --navy: #102a43; --blue: #2563eb; --surface: #f5f7fb; }
        body { background: var(--surface); color: #1f2937; }
        .sidebar { width: 250px; min-height: 100vh; background: var(--navy); position: fixed; inset: 0 auto 0 0; }
        .sidebar a { color: #dbeafe; text-decoration: none; display: block; padding: .75rem 1rem; border-radius: .55rem; margin: .15rem .75rem; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,.12); color: #fff; }
        .main { margin-left: 250px; min-height: 100vh; }
        .topbar { background: #fff; border-bottom: 1px solid #e5e7eb; min-height: 64px; }
        .card { border: 0; border-radius: 14px; box-shadow: 0 8px 24px rgba(15,23,42,.06); }
        .metric { border-left: 4px solid var(--blue); }
        @media (max-width: 991.98px) { .sidebar { width: 76px; } .sidebar .label { display:none; } .main { margin-left:76px; } .sidebar a { text-align:center; } }
    </style>
</head>
<body>
@if(auth()->check())
<aside class="sidebar py-3">
    <div class="px-3 mb-4 text-white fw-bold">{{ config('app.name', 'BusinessSuite') }}</div>
    @if(auth()->user()->hasRole('Super Admin'))
        <a class="active" href="{{ route('super.dashboard') }}"><i class="bi bi-grid me-2"></i><span class="label">Dashboard</span></a>
        <a href="{{ route('super.vendors.index') }}"><i class="bi bi-building me-2"></i><span class="label">Vendors</span></a>
    @else
        <a class="active" href="{{ route('vendor.dashboard') }}"><i class="bi bi-grid me-2"></i><span class="label">Dashboard</span></a>
        <a href="{{ route('vendor.businesses.index') }}"><i class="bi bi-shop me-2"></i><span class="label">Businesses</span></a>
        <a href="{{ route('vendor.staff.index') }}"><i class="bi bi-person-badge me-2"></i><span class="label">Staff</span></a>
        <a href="{{ route('business.invoices.index') }}"><i class="bi bi-receipt me-2"></i><span class="label">Invoices</span></a>
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage products'))
            <a href="{{ route('business.products.index') }}"><i class="bi bi-box-seam me-2"></i><span class="label">Products</span></a>
        @endif
    @endif
</aside>
@endif
<main class="{{ auth()->check() ? 'main' : '' }}">
    @if(auth()->check())
    <nav class="topbar d-flex align-items-center justify-content-between px-4">
        <span class="fw-semibold">@yield('title')</span>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
        </form>
    </nav>
    @endif
    <div class="container-fluid p-4">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        @yield('content')
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
