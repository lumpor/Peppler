@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Account &amp; seller settings</h1>

        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')

            <h2>Account</h2>
            <label for="name">Contact / shop name</label>
            <input id="name" name="name" value="{{ old('name', $merchant->name) }}" required>

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $merchant->email) }}" required>

            <h2 style="margin-top:24px">Seller identity</h2>
            <label for="seller_name">Legal seller name</label>
            <input id="seller_name" name="seller_name" value="{{ old('seller_name', $merchant->seller_name) }}" required>

            <div class="row">
                <div>
                    <label for="seller_org_number">Organisation number</label>
                    <input id="seller_org_number" name="seller_org_number" value="{{ old('seller_org_number', $merchant->seller_org_number) }}" required>
                </div>
                <div>
                    <label for="seller_endpoint_scheme">PEPPOL endpoint scheme</label>
                    <input id="seller_endpoint_scheme" name="seller_endpoint_scheme" value="{{ old('seller_endpoint_scheme', $merchant->seller_endpoint_scheme) }}" required>
                </div>
            </div>

            <div class="row">
                <div>
                    <label for="default_currency">Default currency</label>
                    <input id="default_currency" name="default_currency" maxlength="3" value="{{ old('default_currency', $merchant->default_currency) }}" required>
                </div>
                <div>
                    <label for="storefront_url">Storefront URL (brokered flow)</label>
                    <input id="storefront_url" name="storefront_url" type="url" value="{{ old('storefront_url', $merchant->storefront_url) }}">
                </div>
            </div>

            <h2 style="margin-top:24px">cXML identity <span style="font-weight:400;color:var(--muted)">(Ariba/Coupa buyers)</span></h2>
            <div class="row">
                <div>
                    <label for="cxml_domain">cXML domain</label>
                    <input id="cxml_domain" name="cxml_domain" value="{{ old('cxml_domain', $merchant->cxml_domain) }}" placeholder="DUNS / NetworkId">
                </div>
                <div>
                    <label for="cxml_identity">cXML identity</label>
                    <input id="cxml_identity" name="cxml_identity" value="{{ old('cxml_identity', $merchant->cxml_identity) }}">
                </div>
            </div>
            <label for="cxml_shared_secret">cXML shared secret</label>
            <input id="cxml_shared_secret" name="cxml_shared_secret" value="{{ old('cxml_shared_secret', $merchant->cxml_shared_secret) }}">

            <div style="margin-top:22px">
                <button type="submit">Save changes</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>API key</h2>
        <pre>{{ $merchant->api_key }}</pre>
        <form method="POST" action="{{ route('profile.api-key') }}"
              onsubmit="return confirm('Rotate the API key? Your current integration will stop working until updated.');">
            @csrf
            <button type="submit" class="btn-secondary">Regenerate API key</button>
        </form>
    </div>
@endsection
