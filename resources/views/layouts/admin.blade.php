<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#344a35"><title>@yield('title','Dashboard') — Pengelola Saji Baik</title><link rel="icon" href="{{ asset('favicon.svg') }}"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet"><link rel="stylesheet" href="{{ asset('css/app.css').'?v='.filemtime(public_path('css/app.css')) }}"><link rel="stylesheet" href="{{ asset('css/admin.css').'?v='.filemtime(public_path('css/admin.css')) }}"><script src="{{ asset('js/app.js').'?v='.filemtime(public_path('js/app.js')) }}" defer></script><script src="{{ asset('js/admin.js').'?v='.filemtime(public_path('js/admin.js')) }}" defer></script></head>
<body class="admin-body"><a class="skip-link" href="#main">Lewati ke konten</a>
<aside class="admin-sidebar" id="admin-sidebar"><a class="brand" href="{{ route('admin.index') }}">Saji Baik<span class="brand-dot">.</span></a><span class="admin-label">MEJA PENGELOLA</span><nav class="admin-nav" aria-label="Navigasi admin">
<a class="{{ request()->routeIs('admin.index')?'selected':'' }}" href="{{ route('admin.index') }}"><x-icon name="sun"/>Ringkasan</a>
<a class="{{ request()->routeIs('admin.orders')?'selected':'' }}" href="{{ route('admin.orders') }}"><x-icon name="bag"/>Pesanan</a>
<a class="{{ request()->routeIs('admin.meals','admin.create','admin.edit','admin.copy.*')?'selected':'' }}" href="{{ route('admin.meals') }}"><x-icon name="bowl"/>Menu harian</a>
@if(auth()->user()->is_admin)
<a class="{{ request()->routeIs('admin.outlets.*')?'selected':'' }}" href="{{ route('admin.outlets.index') }}"><x-icon name="pin"/>Outlet</a>
@endif
<a class="{{ request()->routeIs('admin.reports*')?'selected':'' }}" href="{{ route('admin.reports') }}"><x-icon name="leaf"/>Laporan SDG 2</a>
@if(auth()->user()->is_admin)
<a class="{{ request()->routeIs('admin.customers.*')?'selected':'' }}" href="{{ route('admin.customers.index') }}"><x-icon name="people"/>Data akun</a>
<a class="{{ request()->routeIs('admin.creators*')?'selected':'' }}" href="{{ route('admin.creators') }}"><x-icon name="people"/>Tim creator</a>
@endif
<a class="{{ request()->routeIs('admin.password.*')?'selected':'' }}" href="{{ route('admin.password.edit') }}"><x-icon name="shield"/>Ubah kata sandi</a>
</nav><div class="sidebar-bottom"><div class="sidebar-note"><x-icon name="heart"/><strong>Seporsi untuk sesama.</strong><p>Catat yang selesai, siapkan yang dibutuhkan.</p></div><a class="sidebar-site" href="{{ route('home') }}"><x-icon name="arrow"/>Lihat website</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="sidebar-logout">Keluar</button></form></div></aside>
<div class="admin-workspace"><header class="admin-topbar"><div><button class="icon-button admin-menu-toggle" aria-label="Buka menu admin" aria-expanded="false" aria-controls="admin-sidebar"><x-icon name="menu"/></button><span class="admin-breadcrumb">Ruang pengelola <span>/</span> @yield('title','Ringkasan')</span></div><div class="admin-account"><span class="admin-date">{{ today()->translatedFormat('d M Y') }}</span><span class="avatar">{{ mb_substr(auth()->user()->name,0,1) }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->is_admin ? 'Administrator' : 'Manager Outlet' }}</small></div></div></header>
<main class="admin-main" id="main">
@if(session('success'))<div class="alert success" role="status"><x-icon name="check"/>{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error" role="alert"><strong>Periksa kembali, ya.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(!auth()->user()->is_admin)
    <p class="eyebrow">Manager Outlet · {{ auth()->user()->managedOutlet->name }}</p>
@endif
@yield('content')
</main><div class="admin-footer">Saji Baik · Ruang pengelola <span>Data outlet contoh · Untuk demonstrasi proyek</span></div></div></body></html>
