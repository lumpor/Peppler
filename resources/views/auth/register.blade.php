@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <div class="card">
        <h1>Create your merchant account</h1>
        <p class="muted">Your seller identity is used when we build OCI and PEPPOL payloads for your shop.</p>

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <h2>Account</h2>
            <label for="name">Contact / shop name</label>
            <input id="name" name="name" value="{{ old('name') }}" required>

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required>

            <div class="row">
                <div>
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required>
                </div>
                <div>
                    <label for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required>
                </div>
            </div>

            <h2 style="margin-top:24px">Seller identity</h2>
            <label for="seller_name">Legal seller name</label>
            <input id="seller_name" name="seller_name" value="{{ old('seller_name') }}" required>

            <div class="row">
                <div>
                    <label for="seller_org_number">Organisation number</label>
                    <input id="seller_org_number" name="seller_org_number" value="{{ old('seller_org_number') }}" required>
                </div>
                <div>
                    <label for="seller_endpoint_scheme">PEPPOL endpoint scheme</label>
                    <input id="seller_endpoint_scheme" name="seller_endpoint_scheme" value="{{ old('seller_endpoint_scheme', '0007') }}" required>
                </div>
            </div>

            <div class="row">
                <div>
                    <label for="default_currency">Default currency</label>
                    <input id="default_currency" name="default_currency" maxlength="3" value="{{ old('default_currency', 'EUR') }}" required>
                </div>
                <div>
                    <label for="storefront_url">Storefront URL (optional, for brokered flow)</label>
                    <input id="storefront_url" name="storefront_url" type="url" value="{{ old('storefront_url') }}" placeholder="https://shop.example.com/punchout">
                </div>
            </div>

            <h2 style="margin-top:24px">cXML identity <span style="font-weight:400;color:var(--muted)">(optional — for Ariba/Coupa buyers)</span></h2>
            <div class="row">
                <div>
                    <label for="cxml_domain">cXML domain</label>
                    <input id="cxml_domain" name="cxml_domain" value="{{ old('cxml_domain', 'DUNS') }}" placeholder="DUNS / NetworkId">
                </div>
                <div>
                    <label for="cxml_identity">cXML identity</label>
                    <input id="cxml_identity" name="cxml_identity" value="{{ old('cxml_identity') }}" placeholder="your supplier id">
                </div>
            </div>
            <label for="cxml_shared_secret">cXML shared secret (validates incoming setup requests)</label>
            <input id="cxml_shared_secret" name="cxml_shared_secret" value="{{ old('cxml_shared_secret') }}">

            <div style="margin-top:22px">
                <button type="submit">Create account</button>
            </div>
        </form>
    </div>
@endsection
