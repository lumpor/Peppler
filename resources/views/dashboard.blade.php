@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>Welcome, {{ $merchant->name }}</h1>
        <p class="muted">Use the credentials below to integrate your shop with the punch-out / PEPPOL API.</p>

        <h2>API credentials</h2>
        <p class="kv"><strong>API key</strong> (send as <code>X-API-Key</code>):</p>
        <pre>{{ $merchant->api_key }}</pre>
        <p class="kv"><strong>Public id</strong> (used in your setup URL): <code>{{ $merchant->public_id }}</code></p>
    </div>

    <div class="card">
        <h2>1. Stateless payload API</h2>
        <p class="muted">Post the buyer + cart line items, get back the formatted payload. Your shop submits it to the buyer's return URL.</p>
        <pre>POST {{ url('/api/v1/punchout/oci/payload') }}
X-API-Key: {{ $merchant->api_key }}
Content-Type: application/json

{
  "currency": "{{ $merchant->default_currency }}",
  "return_url": "https://procurement.example.com/hook",
  "render": "fields",
  "buyer": {
    "name": "Buyer Corp",
    "org_number": "556770-3912",
    "scheme": "0007",
    "vat_code": "S",
    "vat_percent": 25
  },
  "lines": [
    {
      "description": "Widget, 100ml",
      "item_number": "ART-001",
      "unit_price": 12.50,
      "quantity": 2,
      "unspsc": "12352000",
      "properties": { "CAS Number": "64-17-5" }
    }
  ]
}</pre>
        <p class="muted">Swap <code>oci</code> for <code>peppol</code> (PEPPOL BIS PunchOut 3.0 Catalogue) or <code>cxml</code> (a cXML PunchOutOrderMessage for Ariba/Coupa). cXML returns a <code>cxml</code> XML string instead of a <code>fields</code> map.</p>
    </div>

    <div class="card">
        <h2>2. Brokered flow (optional)</h2>
        <p class="muted">Point the procurement system's punch-out login at:</p>
        <pre>{{ url('/punchout/'.$merchant->public_id.'/login/oci') }}
{{ url('/punchout/'.$merchant->public_id.'/login/peppol') }}
{{ url('/punchout/'.$merchant->public_id.'/login/cxml') }}</pre>
        <p class="muted">
            OCI and PEPPOL use a single login call — we capture the return URL and
            redirect the buyer to your storefront
            (<code>{{ $merchant->storefront_url ?: 'set a storefront URL in Settings' }}</code>)
            with a <code>punchout_session</code> token. cXML instead does its
            PunchOutSetupRequest/Response handshake at the same URL. At checkout, your shop
            posts the basket to <code>{{ url('/punchout/checkout/{token}') }}</code> and we
            return it to the procurement system.
        </p>
        <a class="btn btn-secondary" href="{{ route('profile.edit') }}" style="text-decoration:none">Edit settings</a>
    </div>
@endsection
