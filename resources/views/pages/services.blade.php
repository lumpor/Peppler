@extends('layouts.marketing')

@section('title', 'Services')

@section('body')
    <header class="hero" style="padding:64px 0 56px">
        <div class="container">
            <span class="eyebrow">Services</span>
            <h1>One platform for the whole B2B document flow</h1>
            <p class="lead">Punch-out, e-invoicing and ordering across OCI, cXML and PEPPOL — plus a WooCommerce plugin and custom integrations for any web shop.</p>
            <div class="tags" style="margin-top:8px">
                @foreach (config('marketing.services') as $service)
                    <a href="#{{ $service['key'] }}" class="tag" style="text-decoration:none">{{ $service['name'] }}</a>
                @endforeach
            </div>
        </div>
    </header>

    <section>
        <div class="container">
            @foreach (config('marketing.services') as $i => $service)
                <div class="svc" id="{{ $service['key'] }}">
                    <div class="svc-grid">
                        <div>
                            <div class="ico">{!! $service['icon'] !!}</div>
                            <h2>{{ $service['name'] }}</h2>
                            <p class="tagline">{{ $service['tagline'] }}</p>
                            <p class="summary">{{ $service['summary'] }}</p>
                            <div class="tags">
                                @foreach ($service['tags'] as $tag)
                                    <span class="tag">{{ $tag }}</span>
                                @endforeach
                            </div>
                            <div style="margin-top:22px">
                                <a href="{{ route('register') }}" class="btn btn-primary">Get started</a>
                                <a href="{{ route('contact') }}" class="btn btn-outline">Ask a question</a>
                            </div>
                        </div>
                        <div>
                            <div class="card">
                                <h3 style="margin-bottom:6px">What you get</h3>
                                <ul class="feature-list">
                                    @foreach ($service['features'] as $feature)
                                        <li>{{ $feature }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="section-soft">
        <div class="container">
            <div class="cta-band">
                <h2>Not sure which pieces you need?</h2>
                <p>Tell us about your shop and your buyers — we’ll recommend the right protocols and map the integration.</p>
                <div class="hero-actions" style="justify-content:center">
                    <a href="{{ route('contact') }}" class="btn btn-outline">Contact sales</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Create account</a>
                </div>
            </div>
        </div>
    </section>
@endsection
