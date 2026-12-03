<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Secure File Vault') · Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Instrument+Serif:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="inner">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : url('/') }}">Abdallah Elhasany</a>
        <span class="product">Secure File Vault</span>
        <span class="spacer"></span>
        @auth
            <span class="user-chip">{{ auth()->user()->name }} · {{ auth()->user()->role }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn quiet small" type="submit">Sign out</button></form>
        @endauth
    </div>
</header>
<main>
    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if ($errors->has('folder'))<div class="flash error">{{ $errors->first('folder') }}</div>@endif
    @yield('content')
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
