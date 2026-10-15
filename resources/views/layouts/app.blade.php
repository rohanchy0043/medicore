<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'Dashboard') · MediCore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('head')
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand"><span class="brand-mark">@if($clinicLogo=\App\Models\ClinicSetting::valueFor('logo'))<img src="{{ asset('storage/'.$clinicLogo) }}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit">@else <span>M</span> @endif</span><span>{{ \App\Models\ClinicSetting::valueFor('clinic_name','MediCore') }}<small>Clinic operations</small></span></a>
        <div class="nav-label">Workspace</div>
        <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="side-icon">◫</span>Overview</a>
        @if(auth()->user()->hasRole(['super_admin','doctor','receptionist']))
            <a class="side-link {{ request()->routeIs('appointments.*') ? 'active' : '' }}" href="{{ route('appointments.index') }}"><span class="side-icon">▦</span>Appointments</a>
            <a class="side-link {{ request()->routeIs('patients.*') ? 'active' : '' }}" href="{{ route('patients.index') }}"><span class="side-icon">♧</span>Patients</a>
            <a class="side-link {{ request()->routeIs('doctors.*') ? 'active' : '' }}" href="{{ route('doctors.index') }}"><span class="side-icon">⚕</span>Doctors</a>
        @endif
        @if(auth()->user()->hasRole(['super_admin','doctor','pharmacist']))
            <div class="nav-label">Care</div>
            <a class="side-link {{ request()->routeIs('prescriptions.*') ? 'active' : '' }}" href="{{ route('prescriptions.index') }}"><span class="side-icon">▤</span>Prescriptions</a>
        @endif
        @if(auth()->user()->hasRole(['super_admin','pharmacist']))
            <a class="side-link {{ request()->routeIs('pharmacy.*') ? 'active' : '' }}" href="{{ route('pharmacy.index') }}"><span class="side-icon">＋</span>Pharmacy</a>
        @endif
        @if(auth()->user()->hasRole(['super_admin','receptionist']))
            <div class="nav-label">Finance</div>
            <a class="side-link {{ request()->routeIs('billing.*') ? 'active' : '' }}" href="{{ route('billing.index') }}"><span class="side-icon">▧</span>Billing</a>
        @endif
        @if(auth()->user()->hasRole('super_admin'))
            <div class="nav-label">Administration</div>
            <a class="side-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><span class="side-icon">Users</span>Staff accounts</a>
            <a class="side-link {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}"><span class="side-icon">Access</span>Role permissions</a>
            <a class="side-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><span class="side-icon">◴</span>Reports</a>
            <a class="side-link {{ request()->routeIs('settings.edit','settings.update') ? 'active' : '' }}" href="{{ route('settings.edit') }}"><span class="side-icon">⚙</span>Clinic settings</a><a class="side-link {{ request()->routeIs('settings.services.*') ? 'active' : '' }}" href="{{ route('settings.services.index') }}"><span class="side-icon">NPR</span>Service prices</a>
            <a class="side-link {{ request()->routeIs('staff.*') ? 'active' : '' }}" href="{{ route('staff.index') }}"><span class="side-icon">♙</span>Staff access</a>
            <a class="side-link {{ request()->routeIs('activity.*') ? 'active' : '' }}" href="{{ route('activity.index') }}"><span class="side-icon">◷</span>Activity history</a>
        @endif
        <div class="sidebar-footer"><div class="side-user">{{ auth()->user()->name }}</div><div class="side-role">{{ auth()->user()->role?->label }}</div></div>
    </aside>
    <main class="main-column">
        <header class="topbar">
            <div class="d-flex align-items-center gap-3"><button type="button" class="btn btn-light mobile-menu" aria-label="Open navigation">☰</button><span class="topbar-title">{{ \App\Models\ClinicSetting::valueFor('clinic_name', 'MediCore Family Clinic') }}</span></div>
            <div class="topbar-actions">
                <a class="btn btn-light position-relative" href="{{ route('notifications.index') }}" aria-label="Notifications">♧ @if(auth()->user()->unreadNotifications()->count())<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ auth()->user()->unreadNotifications()->count() }}</span>@endif</a>
                <a href="{{ route('profile.edit') }}" class="d-flex align-items-center gap-2 text-dark">@if(auth()->user()->profile_photo_path)<img class="avatar" src="{{ asset('storage/'.auth()->user()->profile_photo_path) }}" alt="">@else<span class="avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>@endif<span class="d-none d-sm-block" style="font-size:12px;font-weight:650">{{ auth()->user()->name }}</span></a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary">Sign out</button></form>
            </div>
        </header>
        <div class="page-wrap">
            @if(session('success'))<div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>@endif
            @if(session('status'))<div class="alert alert-info alert-dismissible fade show" role="alert">{{ session('status') }}<button class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>@endif
            @if($errors->any())<div class="alert alert-danger"><strong>Please review the highlighted fields.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </div>
    </main>
</div>
@stack('scripts')
</body>
</html>


