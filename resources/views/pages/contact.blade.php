@extends('layouts.marketing')

@section('title', 'Contact')

@section('body')
    <header class="hero" style="padding:64px 0 56px">
        <div class="container">
            <span class="eyebrow">Contact</span>
            <h1>Let’s connect your shop to your buyers</h1>
            <p class="lead">Questions about punch-out, PEPPOL or a custom integration? Send us a note and we’ll get back to you — usually within one business day.</p>
        </div>
    </header>

    <section>
        <div class="container">
            <div class="contact-grid">
                <div class="panel">
                    <h2 style="font-size:22px">Send us a message</h2>
                    <p class="hint" style="margin-top:4px">Fields marked * are required.</p>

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

                    <form method="POST" action="{{ route('contact.store') }}">
                        @csrf

                        <div class="field-row">
                            <div>
                                <label for="name">Name *</label>
                                <input id="name" name="name" value="{{ old('name') }}" required>
                            </div>
                            <div>
                                <label for="company">Company *</label>
                                <input id="company" name="company" value="{{ old('company') }}" required>
                            </div>
                        </div>

                        <div class="field-row">
                            <div>
                                <label for="email">Work email *</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" required>
                            </div>
                            <div>
                                <label for="phone">Phone</label>
                                <input id="phone" name="phone" value="{{ old('phone') }}" placeholder="Optional">
                            </div>
                        </div>

                        <label for="service">What can we help with?</label>
                        <select id="service" name="service">
                            <option value="">No preference / general enquiry</option>
                            @foreach (config('marketing.services') as $service)
                                <option value="{{ $service['name'] }}" @selected(old('service') === $service['name'])>{{ $service['name'] }}</option>
                            @endforeach
                        </select>

                        <label for="message">Message *</label>
                        <textarea id="message" name="message" required placeholder="Tell us about your web shop platform and the buyers you want to connect to.">{{ old('message') }}</textarea>

                        <div style="margin-top:22px">
                            <button type="submit" class="btn btn-primary">Send message</button>
                        </div>
                    </form>
                </div>

                <div>
                    <div class="info-card" style="margin-bottom:20px">
                        <h3>Email us</h3>
                        <p>Prefer email? Reach the team directly.</p>
                        <a href="mailto:{{ config('marketing.company.email') }}">{{ config('marketing.company.email') }}</a>
                    </div>
                    <div class="info-card" style="margin-bottom:20px">
                        <h3>Already a customer?</h3>
                        <p>Manage your seller identity and API key from your dashboard.</p>
                        <a href="{{ route('login') }}">Log in →</a>
                    </div>
                    <div class="info-card">
                        <h3>Ready to build?</h3>
                        <p>Create a merchant account and get an API key in minutes.</p>
                        <a href="{{ route('register') }}">Get started →</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
