<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'MyBill') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    @stack('styles')
    <style>
        :root { --navy: #102a43; --blue: #2563eb; --surface: #f5f7fb; }
        body { background: var(--surface); color: #1f2937; }
        .sidebar { width: 250px; height: 100vh; overflow-x: hidden; overflow-y: auto; overscroll-behavior: contain; background: var(--navy); position: fixed; inset: 0 auto 0 0; z-index: 1030; }
        .sidebar a { color: #dbeafe; text-decoration: none; display: block; padding: .75rem 1rem; border-radius: .55rem; margin: .15rem .75rem; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,.12); color: #fff; }
        .main { margin-left: 250px; min-height: 100vh; }
        .topbar { background: #fff; border-bottom: 1px solid #e5e7eb; min-height: 64px; }
        .card { border: 0; border-radius: 14px; box-shadow: 0 8px 24px rgba(15,23,42,.06); }
        .metric { border-left: 4px solid var(--blue); }
        .sidebar-backdrop { position: fixed; inset: 0; z-index: 1040; background: rgba(15,23,42,.5); }
        .sidebar-backdrop[hidden] { display: none; }
        .sidebar-open { overflow: hidden; }
        @media (max-width: 991.98px) {
            .sidebar { width: min(280px, 85vw); transform: translateX(-100%); transition: transform .2s ease; z-index: 1045; }
            .sidebar.is-open { transform: translateX(0); }
            .main { margin-left: 0; }
            .topbar { min-height: 56px; padding-right: .75rem !important; padding-left: .75rem !important; gap: .75rem; }
            .topbar form { flex-shrink: 0; }
        }
        @media (max-width: 575.98px) {
            .container-fluid { padding: .75rem !important; }
            .card { border-radius: 12px; }
            .card-body { padding: 1rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .sidebar { transition: none; }
        }
    </style>
</head>
<body>
@if(auth()->check())
<aside class="sidebar py-3" id="app-sidebar">
    <div class="px-3 mb-4 text-white fw-bold">{{ config('app.name', 'MyBill') }}</div>
    @if(auth()->user()->hasRole('Super Admin'))
        <a class="{{ request()->routeIs('super.dashboard') ? 'active' : '' }}" href="{{ route('super.dashboard') }}"><i class="bi bi-grid me-2"></i><span class="label">Dashboard</span></a>
        <a class="{{ request()->routeIs('super.maintenance.*') ? 'active' : '' }}" href="{{ route('super.maintenance.index') }}"><i class="bi bi-tools me-2"></i><span class="label">Server maintenance</span></a>
        <a href="{{ route('super.vendors.index') }}"><i class="bi bi-building me-2"></i><span class="label">Vendors</span></a>
        <a href="{{ route('super.subscriptions.index') }}"><i class="bi bi-credit-card me-2"></i><span class="label">Plans & subscriptions</span></a>
    @else
        <a class="active" href="{{ route('vendor.dashboard') }}"><i class="bi bi-grid me-2"></i><span class="label">Dashboard</span></a>
        <a href="{{ route('vendor.businesses.index') }}"><i class="bi bi-shop me-2"></i><span class="label">Businesses</span></a>
        <a href="{{ route('vendor.staff.index') }}"><i class="bi bi-person-badge me-2"></i><span class="label">Staff</span></a>
        <a href="{{ route('vendor.subscription.index') }}"><i class="bi bi-credit-card me-2"></i><span class="label">Subscription</span></a>
        <a href="{{ route('business.invoices.index') }}"><i class="bi bi-receipt me-2"></i><span class="label">Invoices</span></a>
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage customers'))
            <a href="{{ route('business.customers.index') }}"><i class="bi bi-people me-2"></i><span class="label">Customers</span></a>
        @endif
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage suppliers'))
            <a href="{{ route('business.suppliers.index') }}"><i class="bi bi-truck me-2"></i><span class="label">Suppliers</span></a>
        @endif
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage purchases'))
            <a href="{{ route('business.purchases.index') }}"><i class="bi bi-bag-check me-2"></i><span class="label">Purchases</span></a>
        @endif
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage payments'))
            <a href="{{ route('business.payments.index') }}"><i class="bi bi-cash-coin me-2"></i><span class="label">Payments</span></a>
        @endif
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage expenses'))
            <a href="{{ route('business.expenses.index') }}"><i class="bi bi-wallet2 me-2"></i><span class="label">Expenses</span></a>
        @endif
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage inventory'))
            <a href="{{ route('business.inventory.index') }}"><i class="bi bi-boxes me-2"></i><span class="label">Inventory</span></a>
        @endif
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('View reports'))
            <a href="{{ route('business.reports.index') }}"><i class="bi bi-graph-up me-2"></i><span class="label">Reports</span></a>
        @endif
        @if(auth()->user()->hasRole('Vendor Owner') || auth()->user()->can('Manage products'))
            <a href="{{ route('business.products.index') }}"><i class="bi bi-box-seam me-2"></i><span class="label">Products</span></a>
        @endif
    @endif
</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop" hidden></div>
@endif
<main class="{{ auth()->check() ? 'main' : '' }}">
    @if(auth()->check())
    <nav class="topbar d-flex align-items-center justify-content-between px-4">
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="app-menu-toggle" aria-controls="app-sidebar" aria-expanded="false" aria-label="Open navigation">
                <i class="bi bi-list fs-5"></i>
            </button>
            <span class="fw-semibold">@yield('title')</span>
        </div>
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
@if(auth()->check())
<script>
const appSidebar = document.getElementById('app-sidebar');
const appSidebarBackdrop = document.getElementById('sidebar-backdrop');
const appMenuToggle = document.getElementById('app-menu-toggle');

function closeAppSidebar() {
    appSidebar.classList.remove('is-open');
    appSidebarBackdrop.hidden = true;
    appMenuToggle.setAttribute('aria-expanded', 'false');
    appMenuToggle.setAttribute('aria-label', 'Open navigation');
    document.body.classList.remove('sidebar-open');
}

appMenuToggle.addEventListener('click', () => {
    const isOpen = appSidebar.classList.toggle('is-open');
    appSidebarBackdrop.hidden = !isOpen;
    appMenuToggle.setAttribute('aria-expanded', String(isOpen));
    appMenuToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    document.body.classList.toggle('sidebar-open', isOpen);
});

appSidebarBackdrop.addEventListener('click', closeAppSidebar);
appSidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeAppSidebar));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeAppSidebar();
    }
});
window.addEventListener('resize', () => {
    if (window.innerWidth >= 992) {
        closeAppSidebar();
    }
});
</script>
@endif
</body>
</html>
