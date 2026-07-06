<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Peppler') — Punch-out &amp; PEPPOL for B2B web shops</title>
    <meta name="description" content="{{ config('marketing.company.tagline') }}">
    <style>
        :root {
            --bg:#0f172a; --bg-2:#111c34; --ink:#0f172a; --muted:#64748b; --muted-2:#94a3b8;
            --line:#e2e8f0; --line-d:#1e293b; --card:#ffffff; --soft:#f1f5f9;
            --brand:#16a34a; --brand-d:#15803d; --brand-l:#dcfce7; --accent:#34d399;
        }
        * { box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { margin:0; font-family:ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color:var(--ink); background:#fff; line-height:1.55; }
        a { color:var(--brand-d); }
        .container { max-width:1120px; margin:0 auto; padding:0 24px; }

        /* ---- nav ---- */
        .nav { background:rgba(15,23,42,.92); backdrop-filter:blur(8px); position:sticky; top:0; z-index:50; border-bottom:1px solid var(--line-d); }
        .nav-inner { display:flex; align-items:center; justify-content:space-between; height:64px; }
        .brand { display:flex; align-items:center; gap:9px; font-weight:800; font-size:19px; color:#fff; text-decoration:none; letter-spacing:-.02em; }
        .brand .dot { width:11px; height:11px; border-radius:3px; background:var(--accent); box-shadow:0 0 0 4px rgba(52,211,153,.18); }
        .nav-links { display:flex; align-items:center; gap:6px; }
        .nav-links a { color:#cbd5e1; text-decoration:none; font-size:14.5px; font-weight:500; padding:8px 12px; border-radius:8px; }
        .nav-links a:hover { color:#fff; background:rgba(255,255,255,.06); }
        .nav-links a.active { color:#fff; }
        .nav-cta { background:var(--brand); color:#fff !important; font-weight:600; }
        .nav-cta:hover { background:var(--brand-d) !important; }
        .menu-toggle { display:none; }

        /* ---- buttons ---- */
        .btn { display:inline-block; border:0; border-radius:10px; padding:12px 20px; font-size:15px; font-weight:600; cursor:pointer; text-decoration:none; transition:.15s; }
        .btn-primary { background:var(--brand); color:#fff; }
        .btn-primary:hover { background:var(--brand-d); }
        .btn-ghost { background:rgba(255,255,255,.08); color:#fff; border:1px solid rgba(255,255,255,.18); }
        .btn-ghost:hover { background:rgba(255,255,255,.16); }
        .btn-outline { background:#fff; color:var(--ink); border:1px solid var(--line); }
        .btn-outline:hover { border-color:var(--brand); color:var(--brand-d); }

        /* ---- hero ---- */
        .hero { background:radial-gradient(1100px 480px at 78% -8%, #14532d 0%, transparent 55%), linear-gradient(180deg, var(--bg) 0%, var(--bg-2) 100%); color:#fff; padding:84px 0 96px; }
        .eyebrow { display:inline-block; font-size:12.5px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--accent); background:rgba(52,211,153,.1); border:1px solid rgba(52,211,153,.25); padding:6px 12px; border-radius:999px; margin-bottom:20px; }
        .hero h1 { font-size:clamp(34px, 5vw, 54px); line-height:1.05; letter-spacing:-.025em; margin:0 0 18px; max-width:18ch; font-weight:800; }
        .hero h1 .hl { color:var(--accent); }
        .hero .lead { font-size:19px; color:#cbd5e1; max-width:60ch; margin:0 0 30px; }
        .hero-actions { display:flex; gap:12px; flex-wrap:wrap; }
        .hero-meta { margin-top:30px; display:flex; gap:26px; flex-wrap:wrap; color:var(--muted-2); font-size:13.5px; }
        .hero-meta b { color:#fff; }

        /* ---- sections ---- */
        section { padding:72px 0; }
        .section-soft { background:var(--soft); }
        .section-dark { background:var(--bg); color:#fff; }
        .section-head { max-width:62ch; margin:0 auto 48px; text-align:center; }
        .section-head .eyebrow { color:var(--brand-d); background:var(--brand-l); border-color:#bbf7d0; }
        .section-dark .section-head .eyebrow { color:var(--accent); background:rgba(52,211,153,.1); border-color:rgba(52,211,153,.25); }
        h2 { font-size:clamp(26px, 3.4vw, 36px); letter-spacing:-.02em; margin:0 0 14px; font-weight:800; }
        .section-head p { font-size:17px; color:var(--muted); margin:0; }
        .section-dark .section-head p { color:#cbd5e1; }

        /* ---- grids / cards ---- */
        .grid { display:grid; gap:22px; }
        .grid-3 { grid-template-columns:repeat(3, 1fr); }
        .grid-2 { grid-template-columns:repeat(2, 1fr); }
        .card { background:var(--card); border:1px solid var(--line); border-radius:16px; padding:26px; transition:.18s; }
        .card.linked:hover { border-color:#bbf7d0; box-shadow:0 12px 34px -18px rgba(16,163,74,.45); transform:translateY(-2px); }
        .ico { width:46px; height:46px; border-radius:12px; background:var(--brand-l); color:var(--brand-d); display:flex; align-items:center; justify-content:center; margin-bottom:16px; }
        .ico svg { width:24px; height:24px; }
        .card h3 { font-size:18.5px; margin:0 0 8px; letter-spacing:-.01em; }
        .card p { color:var(--muted); font-size:14.5px; margin:0 0 14px; }
        .card .more { font-size:14px; font-weight:600; color:var(--brand-d); text-decoration:none; }
        .card .more:hover { text-decoration:underline; }
        a.card { text-decoration:none; color:inherit; display:block; }

        .tags { display:flex; flex-wrap:wrap; gap:7px; }
        .tag { font-size:12px; font-weight:600; color:#334155; background:var(--soft); border:1px solid var(--line); border-radius:999px; padding:4px 10px; }

        /* ---- steps ---- */
        .steps { display:grid; grid-template-columns:repeat(4,1fr); gap:22px; counter-reset:step; }
        .step { position:relative; padding-top:8px; }
        .step .n { width:34px; height:34px; border-radius:10px; background:var(--brand); color:#fff; font-weight:700; display:flex; align-items:center; justify-content:center; margin-bottom:14px; }
        .step h4 { margin:0 0 6px; font-size:16px; }
        .step p { margin:0; color:var(--muted); font-size:14px; }
        .section-dark .step p { color:#94a3b8; }

        /* ---- detailed service sections ---- */
        .svc { padding:40px 0; border-top:1px solid var(--line); scroll-margin-top:80px; }
        .svc:first-of-type { border-top:0; }
        .svc-grid { display:grid; grid-template-columns:1.1fr 1fr; gap:40px; align-items:start; }
        .svc .ico { margin-bottom:18px; }
        .svc h2 { font-size:28px; }
        .svc .tagline { font-size:18px; color:var(--brand-d); font-weight:600; margin:0 0 14px; }
        .svc .summary { color:var(--muted); font-size:16px; margin:0 0 18px; }
        .feature-list { list-style:none; margin:0; padding:0; }
        .feature-list li { position:relative; padding:9px 0 9px 30px; border-bottom:1px solid var(--line); font-size:15px; }
        .feature-list li:last-child { border-bottom:0; }
        .feature-list li::before { content:""; position:absolute; left:2px; top:14px; width:14px; height:14px; border-radius:50%; background:var(--brand-l); box-shadow:inset 0 0 0 2px var(--brand); }

        /* ---- cta band ---- */
        .cta-band { background:linear-gradient(120deg, var(--brand-d), var(--brand)); color:#fff; border-radius:20px; padding:48px; text-align:center; }
        .cta-band h2 { margin:0 0 10px; }
        .cta-band p { margin:0 0 24px; font-size:17px; color:#dcfce7; }

        /* ---- forms ---- */
        .form-wrap { max-width:720px; margin:0 auto; }
        .panel { background:var(--card); border:1px solid var(--line); border-radius:16px; padding:30px; }
        label { display:block; font-size:13px; font-weight:600; margin:16px 0 6px; }
        input, select, textarea { width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:9px; font-size:15px; font-family:inherit; background:#fff; }
        input:focus, select:focus, textarea:focus { outline:0; border-color:var(--brand); box-shadow:0 0 0 3px var(--brand-l); }
        textarea { resize:vertical; min-height:130px; }
        .field-row { display:flex; gap:16px; flex-wrap:wrap; }
        .field-row > div { flex:1 1 220px; }
        .hint { color:var(--muted); font-size:13px; }
        .alert { background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:13px 15px; border-radius:10px; margin-bottom:20px; }
        .errors { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:13px 15px; border-radius:10px; margin-bottom:20px; }
        .errors ul { margin:0; padding-left:18px; }

        .contact-grid { display:grid; grid-template-columns:1.4fr 1fr; gap:36px; align-items:start; }
        .info-card { background:var(--soft); border:1px solid var(--line); border-radius:16px; padding:26px; }
        .info-card h3 { margin:0 0 6px; }
        .info-card p { color:var(--muted); font-size:14.5px; }
        .info-card a { font-weight:600; }

        /* ---- footer ---- */
        footer { background:var(--bg); color:#94a3b8; padding:56px 0 32px; border-top:1px solid var(--line-d); }
        .foot-grid { display:grid; grid-template-columns:1.6fr 1fr 1fr; gap:32px; margin-bottom:36px; }
        footer h5 { color:#fff; font-size:13px; letter-spacing:.04em; text-transform:uppercase; margin:0 0 14px; }
        footer ul { list-style:none; margin:0; padding:0; }
        footer li { margin:9px 0; }
        footer a { color:#94a3b8; text-decoration:none; font-size:14px; }
        footer a:hover { color:#fff; }
        .foot-tag { font-size:14px; max-width:34ch; margin:12px 0 0; }
        .foot-bottom { border-top:1px solid var(--line-d); padding-top:22px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; font-size:13px; }

        @media (max-width:880px) {
            .grid-3, .grid-2, .steps, .svc-grid, .contact-grid, .foot-grid { grid-template-columns:1fr; }
            .svc-grid { gap:24px; }
            .nav-links { display:none; position:absolute; top:64px; left:0; right:0; flex-direction:column; align-items:stretch; gap:2px; background:var(--bg-2); padding:12px; border-bottom:1px solid var(--line-d); }
            .nav-links.open { display:flex; }
            .nav-links a { padding:12px; }
            .menu-toggle { display:inline-flex; background:transparent; border:1px solid rgba(255,255,255,.2); color:#fff; border-radius:8px; padding:8px 11px; cursor:pointer; }
            .cta-band { padding:34px 22px; }
        }
    </style>
</head>
<body>
    <nav class="nav">
        <div class="container nav-inner">
            <a href="{{ route('home') }}" class="brand"><span class="dot"></span> Peppler</a>
            <button class="menu-toggle" aria-label="Menu" onclick="document.getElementById('navlinks').classList.toggle('open')">☰</button>
            <div class="nav-links" id="navlinks">
                <a href="{{ route('services') }}" class="{{ request()->routeIs('services') ? 'active' : '' }}">Services</a>
                <a href="{{ route('services') }}#woocommerce">WooCommerce</a>
                <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Contact</a>
                @auth
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                @endauth
                <a href="{{ route('register') }}" class="nav-cta">Get started</a>
            </div>
        </div>
    </nav>

    @yield('body')

    <footer>
        <div class="container">
            <div class="foot-grid">
                <div>
                    <a href="{{ route('home') }}" class="brand"><span class="dot"></span> Peppler</a>
                    <p class="foot-tag">{{ config('marketing.company.tagline') }}</p>
                </div>
                <div>
                    <h5>Services</h5>
                    <ul>
                        @foreach (config('marketing.services') as $service)
                            <li><a href="{{ route('services') }}#{{ $service['key'] }}">{{ $service['name'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h5>Company</h5>
                    <ul>
                        <li><a href="{{ route('services') }}">All services</a></li>
                        <li><a href="{{ route('contact') }}">Contact sales</a></li>
                        <li><a href="{{ route('register') }}">Create account</a></li>
                        <li><a href="{{ route('login') }}">Log in</a></li>
                    </ul>
                </div>
            </div>
            <div class="foot-bottom">
                <span>© {{ date('Y') }} Peppler. All rights reserved.</span>
                <span>OCI · cXML · PEPPOL BIS 3.0</span>
            </div>
        </div>
    </footer>
</body>
</html>
