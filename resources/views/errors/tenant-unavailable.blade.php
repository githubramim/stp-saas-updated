<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Workspace unavailable') }}</title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: #f8fafc;
            color: #0f172a;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 32rem;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            padding: 2.5rem 2rem;
            box-shadow: 0 20px 45px -25px rgba(15, 23, 42, .35);
            text-align: center;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3.5rem;
            height: 3.5rem;
            margin-bottom: 1.25rem;
            border-radius: 9999px;
            background: #fee2e2;
            color: #b91c1c;
            font-size: 1.5rem;
            font-weight: 700;
        }
        h1 { margin: 0 0 .5rem; font-size: 1.35rem; }
        p { margin: 0; color: #475569; line-height: 1.6; }
        .footer { margin-top: 1.75rem; font-size: .75rem; color: #94a3b8; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #e2e8f0; }
            .card { background: #111c33; border-color: #1e293b; }
            p { color: #94a3b8; }
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="badge" aria-hidden="true">!</div>
        <h1>{{ __('Workspace unavailable') }}</h1>
        <p>{{ $message ?? __('This workspace is unavailable. Please contact platform support.') }}</p>
        <div class="footer">{{ config('app.name', 'Training Centre SaaS') }}</div>
    </main>
</body>
</html>
