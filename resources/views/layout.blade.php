<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Fermer yerlari') — {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .table td, .table th { vertical-align: middle; }
        .navbar .nav-link.active { font-weight: 600; }
    </style>
    @stack('head')
</head>
<body class="bg-light">
@php($u = auth()->user())
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ route('dashboard') }}">Fermer yerlari</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menyu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menyu">
            <div class="navbar-nav me-auto">
                @can('korish')
                    <a class="nav-link @if(request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}">Bosh sahifa</a>
                    <a class="nav-link @if(request()->routeIs('xarita')) active @endif" href="{{ route('xarita') }}">Xarita</a>
                    <a class="nav-link @if(request()->routeIs('maydonlar.*')) active @endif" href="{{ route('maydonlar.index') }}">Konturlar</a>
                    <a class="nav-link @if(request()->routeIs('fermerlar.*')) active @endif" href="{{ route('fermerlar.index') }}">Fermerlar</a>
                    @php($muddatiOtgan = \App\Models\Topshiriq::ruxsatli()->faol()->whereDate('muddat', '<', today())->count())
                    <a class="nav-link @if(request()->routeIs('hosil.*')) active @endif" href="{{ route('hosil.index') }}">Hosil</a>
                    <a class="nav-link @if(request()->routeIs('hisobotlar')) active @endif" href="{{ route('hisobotlar') }}">Hisobotlar</a>
                    <a class="nav-link @if(request()->routeIs('topshiriqlar.*')) active @endif" href="{{ route('topshiriqlar.index') }}">
                        Topshiriqlar
                        @if ($muddatiOtgan)<span class="badge rounded-pill bg-danger" title="Muddati o'tgan">{{ $muddatiOtgan }}</span>@endif
                    </a>
                @endcan
                @can('import')
                    <a class="nav-link @if(request()->routeIs('import*')) active @endif" href="{{ route('import') }}">Import</a>
                @endcan
                @can('foydalanuvchilar')
                    <a class="nav-link @if(request()->routeIs('foydalanuvchilar.*')) active @endif" href="{{ route('foydalanuvchilar.index') }}">Foydalanuvchilar</a>
                @endcan
                @can('tumanlar')
                    <a class="nav-link @if(request()->routeIs('tumanlar.*')) active @endif" href="{{ route('tumanlar.index') }}">Hududlar</a>
                @endcan
                @can('toifalar')
                    <a class="nav-link @if(request()->routeIs('toifalar.*')) active @endif" href="{{ route('toifalar.index') }}">Toifalar</a>
                @endcan
                @can('punktlar')
                    <a class="nav-link @if(request()->routeIs('punktlar.*')) active @endif" href="{{ route('punktlar.index') }}">Punktlar</a>
                @endcan
                @can('ekin_turlari')
                    <a class="nav-link @if(request()->routeIs('ekin_turlari.*')) active @endif" href="{{ route('ekin_turlari.index') }}">Ekin turlari</a>
                @endcan
                @can('yonalishlar')
                    <a class="nav-link @if(request()->routeIs('yonalishlar.*')) active @endif" href="{{ route('yonalishlar.index') }}">Yo'nalishlar</a>
                @endcan
                @can('jurnal')
                    <a class="nav-link @if(request()->routeIs('jurnal')) active @endif" href="{{ route('jurnal') }}">Jurnal</a>
                @endcan
            </div>
            <div class="navbar-nav">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        {{ $u->name }}
                        <small class="opacity-75">({{ $u->rolNomi() }}, {{ $u->hududNomi() }})</small>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('profil') }}">Profil va parol</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item text-danger">Chiqish</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>

@if (session('xabar'))
    <div class="alert alert-success alert-dismissible m-3 mb-0">{{ session('xabar') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if (session('xato'))
    <div class="alert alert-danger alert-dismissible m-3 mb-0">{{ session('xato') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif

@yield('content')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
