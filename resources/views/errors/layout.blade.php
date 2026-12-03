<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · Abdallah Elhasany</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Instrument+Serif:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header class="site-header"><div class="inner"><a class="brand" href="/">Abdallah Elhasany</a><span class="product">Secure File Vault</span></div></header>
<main>
    <div class="narrow"><div class="card center">
        <div class="stat"><div class="value">@yield('code')</div></div>
        <h1 style="font-size:22px;margin-top:8px">@yield('title')</h1>
        <p>@yield('message')</p>
        <a class="btn" href="/">Back to the vault</a>
    </div></div>
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
