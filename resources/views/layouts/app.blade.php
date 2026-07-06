<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Peppler')</title>
    <style>
        :root { --bg:#0f172a; --card:#ffffff; --ink:#0f172a; --muted:#64748b; --line:#e2e8f0; --brand:#16a34a; --brand-d:#15803d; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, sans-serif; color:var(--ink); background:#f8fafc; }
        header { background:var(--bg); color:#fff; padding:14px 24px; display:flex; align-items:center; justify-content:space-between; }
        header a { color:#cbd5e1; text-decoration:none; margin-left:18px; font-size:14px; }
        header a:hover { color:#fff; }
        .brand { font-weight:700; color:#fff; font-size:18px; }
        main { max-width:760px; margin:32px auto; padding:0 20px; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:24px; margin-bottom:20px; }
        h1 { font-size:22px; margin:0 0 4px; }
        h2 { font-size:16px; margin:0 0 16px; }
        p.muted { color:var(--muted); margin-top:0; }
        label { display:block; font-size:13px; font-weight:600; margin:14px 0 6px; }
        input { width:100%; padding:10px 12px; border:1px solid var(--line); border-radius:8px; font-size:14px; }
        button, .btn { background:var(--brand); color:#fff; border:0; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:600; cursor:pointer; }
        button:hover, .btn:hover { background:var(--brand-d); }
        .btn-secondary { background:#e2e8f0; color:var(--ink); }
        .btn-secondary:hover { background:#cbd5e1; }
        code, pre { background:#0f172a; color:#e2e8f0; border-radius:8px; }
        code { padding:2px 6px; font-size:13px; }
        pre { padding:14px; overflow:auto; font-size:13px; }
        .row { display:flex; gap:14px; flex-wrap:wrap; }
        .row > div { flex:1 1 220px; }
        .alert { background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:12px 14px; border-radius:8px; margin-bottom:18px; }
        .errors { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 14px; border-radius:8px; margin-bottom:18px; }
        .errors li { margin-left:16px; }
        .kv { font-size:13px; color:var(--muted); }
        .kv strong { color:var(--ink); }
    </style>
</head>
<body>
    <header>
        <a class="brand" href="{{ route('home') }}" style="text-decoration:none">Peppler</a>
        <nav>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('profile.edit') }}">Settings</a>
                <form action="{{ route('logout') }}" method="POST" style="display:inline">
                    @csrf
                    <a href="#" onclick="this.closest('form').submit();return false;">Log out</a>
                </form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('register') }}">Register</a>
            @endauth
        </nav>
    </header>

    <main>
        @if (session('status'))
            <div class="alert">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="errors">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
