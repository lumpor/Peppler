@extends('layouts.marketing')

@section('title', 'Peppler')

@section('body')
    <header class="hero">
        <div class="container">
            <span class="eyebrow">Punch-out · e-invoicing · ordering</span>
            <h1>Sell into procurement systems <span class="hl">without rebuilding your shop.</span></h1>
            <p class="lead">{{ config('marketing.company.tagline') }} A merchant registers, gets an API key, and connects their web shop to enterprise buyers on OCI, cXML and PEPPOL — one service for the whole B2B document flow.</p>
            <div class="hero-actions">
                <a href="{{ route('register') }}" class="btn btn-primary">Create your merchant account</a>
                <a href="{{ route('contact') }}" class="btn btn-ghost">Talk to us</a>
            </div>
            <div class="hero-meta">
                <span><b>3</b> punch-out protocols</span>
                <span><b>BIS 3.0</b> billing &amp; ordering</span>
                <span><b>WooCommerce</b> plugin &amp; custom builds</span>
            </div>
        </div>
    </header>

    <section>
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">What we do</span>
                <h2>Everything a B2B web shop needs to trade electronically</h2>
                <p>From punch-out catalogues to compliant e-invoices, Peppler covers the protocols enterprise buyers require — so you integrate once instead of building each one.</p>
            </div>

            <div class="grid grid-3">
                @foreach (config('marketing.services') as $service)
                    <a class="card linked" href="{{ route('services') }}#{{ $service['key'] }}">
                        <div class="ico">{!! $service['icon'] !!}</div>
                        <h3>{{ $service['name'] }}</h3>
                        <p>{{ $service['tagline'] }}</p>
                        <span class="more">Learn more →</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section-dark">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">How it works</span>
                <h2>Live in four steps</h2>
                <p>No middleware to host, no UBL schemas to learn. Connect once and let Peppler broker the documents.</p>
            </div>
            <div class="steps">
                <div class="step">
                    <div class="n">1</div>
                    <h4>Register</h4>
                    <p>Create a merchant account with your seller identity. You get an API key instantly.</p>
                </div>
                <div class="step">
                    <div class="n">2</div>
                    <h4>Connect</h4>
                    <p>Install the WooCommerce plugin or call the REST API from any platform.</p>
                </div>
                <div class="step">
                    <div class="n">3</div>
                    <h4>Punch out</h4>
                    <p>Buyers browse your catalogue from their procurement system and hand back a basket.</p>
                </div>
                <div class="step">
                    <div class="n">4</div>
                    <h4>Transact</h4>
                    <p>Receive orders and send PEPPOL invoices through a certified Access Point.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section-soft">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">Why Peppler</span>
                <h2>Built for the messy reality of B2B</h2>
            </div>
            <div class="grid grid-3">
                <div class="card">
                    <h3>One integration, every protocol</h3>
                    <p>SAP OCI, cXML for Ariba/Coupa/Jaggaer, and PEPPOL — behind a single API. Add a buyer without adding code.</p>
                </div>
                <div class="card">
                    <h3>Standards-compliant by default</h3>
                    <p>UBL documents on PEPPOL BIS Billing &amp; Ordering 3.0, validated before they leave your system.</p>
                </div>
                <div class="card">
                    <h3>Stateless or brokered</h3>
                    <p>Post a cart and get a payload back, or let Peppler broker the whole punch-out session for you.</p>
                </div>
                <div class="card">
                    <h3>Bring your own Access Point</h3>
                    <p>The transmission backend is swappable — keep your certified PEPPOL provider, or use ours.</p>
                </div>
                <div class="card">
                    <h3>Rich line data preserved</h3>
                    <p>UNSPSC codes, units, VAT codes and custom properties (like CAS numbers) round-trip intact.</p>
                </div>
                <div class="card">
                    <h3>Works with what you have</h3>
                    <p>A drop-in WooCommerce plugin, or a custom integration for any other web shop platform.</p>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="container">
            <div class="cta-band">
                <h2>Ready to connect your shop?</h2>
                <p>Spin up a merchant account in minutes, or tell us about your setup and we’ll map the integration.</p>
                <div class="hero-actions" style="justify-content:center">
                    <a href="{{ route('register') }}" class="btn btn-outline">Get started free</a>
                    <a href="{{ route('contact') }}" class="btn btn-primary">Contact sales</a>
                </div>
            </div>
        </div>
    </section>
@endsection
