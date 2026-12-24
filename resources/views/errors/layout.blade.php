{{-- Styles are inline and no user, session or database is read, so this page still works when the app does not. --}}
@php
    $loginUrl = match (true) {
        request()->is('admin', 'admin/*') => url('/admin/login'),
        request()->is('vendor', 'vendor/*') => url('/vendor/login'),
        default => url('/'),
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') - Holiday Kart B2B</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 12px; background: #eef0fb; color: #2f2f3b; font-family: Rubik, "Segoe UI", Arial, sans-serif; }
        .card { width: 100%; max-width: 450px; padding: 40px 30px; background: #fff; border-radius: 10px; box-shadow: 0 0 37px rgba(8, 21, 66, .05); text-align: center; }
        .brand { margin: 0 0 24px; font-weight: 600; color: #7366ff; }
        .code { margin: 0; font-size: 72px; line-height: 1; font-weight: 700; color: #7366ff; }
        h1 { margin: 16px 0 10px; font-size: 22px; }
        .message { margin: 0 0 28px; font-size: 15px; line-height: 1.6; color: #5c5c69; }
        .button { display: inline-block; padding: 11px 26px; border-radius: 6px; background: #7366ff; color: #fff; text-decoration: none; font-weight: 500; }
        .button:hover, .button:focus { background: #5a4bff; }
    </style>
</head>
<body>
    <main class="card">
        <p class="brand">Holiday Kart B2B</p>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p class="message">@yield('message')</p>
        <a class="button" href="{{ $loginUrl }}">Go to login page</a>
    </main>
</body>
</html>
