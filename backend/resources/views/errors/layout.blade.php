<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') · @yield('title') | MaxLife</title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f9fafb; color: #1c1c1c; padding: 24px;
        }
        main { max-width: 480px; text-align: center; }
        .code { font-size: 96px; font-weight: 800; line-height: 1; margin: 0; color: #1e3a8a; letter-spacing: -2px; }
        .code span { color: #22d3ee; }
        h1 { font-size: 24px; margin: 16px 0 8px; }
        p { color: #64748b; line-height: 1.6; margin: 0 0 28px; }
        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        a.btn {
            display: inline-block; padding: 12px 24px; border-radius: 10px; font-weight: 600;
            text-decoration: none; background: #1e3a8a; color: #fff; border: 2px solid #1e3a8a;
        }
        a.btn.secondary { background: transparent; color: #1e3a8a; }
        a.btn:hover { opacity: .9; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #f1f5f9; }
            .code { color: #93c5fd; }
            p { color: #94a3b8; }
            a.btn { background: #3b82f6; border-color: #3b82f6; }
            a.btn.secondary { background: transparent; color: #93c5fd; border-color: #93c5fd; }
        }
    </style>
</head>
<body>
<main>
    <p class="code">@yield('code')</p>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <div class="actions">
        @hasSection('actions')
            @yield('actions')
        @else
            <a class="btn" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">Go back</a>
            <a class="btn secondary" href="{{ config('app.frontend_url') }}">Visit MaxLife</a>
        @endif
    </div>
</main>
</body>
</html>
