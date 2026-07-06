<?php

/*
|--------------------------------------------------------------------------
| Marketing site content
|--------------------------------------------------------------------------
| Single source of truth for the public website. The services catalogue is
| rendered as cards on the home page, as full sections on the services page,
| and as the topic dropdown on the contact form. Each service `key` doubles
| as the anchor id on /services (e.g. /services#punchout).
|
| `icon` holds trusted inline SVG (Heroicons outline) rendered with {!! !!}.
*/

return [

    'company' => [
        'email'   => env('CONTACT_EMAIL', 'hello@peppler.example'),
        'tagline' => 'Punch-out, e-invoicing and ordering for B2B web shops — on OCI, cXML and PEPPOL.',
    ],

    'services' => [

        [
            'key'      => 'punchout',
            'name'     => 'OCI / cXML / PEPPOL Punch-out',
            'tagline'  => 'Let buyers shop your catalogue from inside their procurement system.',
            'summary'  => 'A buyer punches out from SAP, Ariba, Coupa or Jaggaer, browses your real storefront, and the basket is handed back as the exact payload their system expects. One integration covers all three protocols.',
            'features' => [
                'One integration, three protocols: SAP OCI, cXML and PEPPOL BIS PunchOut 3.0.',
                'Stateless payload API — post a cart, get back the formatted payload to return to the buyer.',
                'Optional brokered sessions — we capture the punch-out login and return the basket at checkout.',
                'Round-trip line data: UNSPSC codes, units, VAT codes and custom properties (e.g. CAS numbers).',
            ],
            'tags'     => ['SAP OCI 4.0 / 5.0', 'cXML PunchOut', 'PEPPOL BIS PunchOut 3.0'],
            'icon'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>',
        ],

        [
            'key'      => 'billing',
            'name'     => 'PEPPOL Billing',
            'tagline'  => 'Compliant e-invoices and credit notes, generated from your data.',
            'summary'  => 'Turn an order into a standards-compliant UBL invoice in one API call. Mandatory fields are validated before anything leaves your system, then handed to a certified Access Point for transmission.',
            'features' => [
                'UBL Invoice and CreditNote on the PEPPOL BIS Billing 3.0 standard.',
                'Mandatory-field validation up front, so documents are not rejected downstream.',
                'Hand off to a certified Access Point, or get a base64 body ready to transmit yourself.',
                'Credit notes reference the invoice they credit (UBL type 381).',
            ],
            'tags'     => ['PEPPOL BIS Billing 3.0', 'UBL 2.1', 'EN 16931'],
            'icon'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>',
        ],

        [
            'key'      => 'ordering',
            'name'     => 'PEPPOL Ordering',
            'tagline'  => 'Receive and acknowledge purchase orders over the PEPPOL network.',
            'summary'  => 'After a punch-out, the approved purchase order arrives as a separate document. Peppler parses inbound POs — PEPPOL Order or cXML OrderRequest — into one normalized shape your shop can act on, and lets you respond.',
            'features' => [
                'UBL Order and OrderResponse on PEPPOL BIS Ordering 3.0.',
                'Inbound POs — PEPPOL Order or cXML OrderRequest — parsed into one normalized shape.',
                'Order responses with accept / reject / change codes (AP / RE / CA / AB).',
                'List and retrieve every order received, with the raw payload kept alongside.',
            ],
            'tags'     => ['PEPPOL BIS Ordering 3.0', 'UBL Order / OrderResponse', 'cXML OrderRequest'],
            'icon'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.25 12 5.834 5.07a.75.75 0 0 1 .67-.42h11.992a.75.75 0 0 1 .67.42L21.75 12m-19.5 0v6a.75.75 0 0 0 .75.75h16.5a.75.75 0 0 0 .75-.75v-6m-19.5 0h4.243a2.25 2.25 0 0 1 2.122 1.5l.166.5a2.25 2.25 0 0 0 2.122 1.5h2.252a2.25 2.25 0 0 0 2.122-1.5l.166-.5a2.25 2.25 0 0 1 2.122-1.5H21.75"/></svg>',
        ],

        [
            'key'      => 'woocommerce',
            'name'     => 'WooCommerce plugin',
            'tagline'  => 'Drop-in punch-out and PEPPOL for your WooCommerce store.',
            'summary'  => 'Install the plugin, paste your API key, and your WooCommerce store speaks punch-out and PEPPOL. It captures the session, adds a “Transfer cart” button, and syncs inbound purchase orders into WooCommerce orders.',
            'features' => [
                'Captures the punch-out session and adds a “Transfer cart” button at checkout.',
                'Syncs inbound purchase orders straight into native WooCommerce orders.',
                'Talks to the Peppler API — no document plumbing to build or maintain.',
                'Built for WordPress / PHP 7.4+ compatibility.',
            ],
            'tags'     => ['WordPress / WooCommerce', 'PHP 7.4+', 'Reference plugin'],
            'icon'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/></svg>',
        ],

        [
            'key'      => 'custom',
            'name'     => 'Custom integration for any web shop',
            'tagline'  => 'Magento, Shopify, or a bespoke platform — if it sells B2B, we can connect it.',
            'summary'  => 'Not on WooCommerce? Every Peppler feature is a clean REST API any stack can call. We map your cart, catalogue and order data to OCI, cXML or PEPPOL, and tailor onboarding to your platform.',
            'features' => [
                'A clean REST API with API-key auth that any stack can call.',
                'We map your cart, catalogue and order data to OCI, cXML or PEPPOL.',
                'Swappable Access Point backend — bring your own certified provider.',
                'Tailored onboarding and integration support for your platform.',
            ],
            'tags'     => ['REST API', 'Any platform', 'Bespoke onboarding'],
            'icon'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14.25 6.087c0-.355.186-.676.401-.959.221-.29.349-.634.349-1.003 0-1.036-1.007-1.875-2.25-1.875s-2.25.84-2.25 1.875c0 .369.128.713.349 1.003.215.283.401.604.401.959v0a.64.64 0 0 1-.657.643 48.39 48.39 0 0 1-4.163-.3c.186 1.613.293 3.25.315 4.907a.656.656 0 0 1-.658.663v0c-.355 0-.676-.186-.959-.401a1.647 1.647 0 0 0-1.003-.349c-1.036 0-1.875 1.007-1.875 2.25s.84 2.25 1.875 2.25c.369 0 .713-.128 1.003-.349.283-.215.604-.401.959-.401v0c.31 0 .555.26.532.57a48.039 48.039 0 0 1-.642 5.056c1.518.19 3.058.309 4.616.354a.64.64 0 0 0 .657-.643v0c0-.355-.186-.676-.401-.959a1.647 1.647 0 0 1-.349-1.003c0-1.035 1.008-1.875 2.25-1.875 1.243 0 2.25.84 2.25 1.875 0 .369-.128.713-.349 1.003-.215.283-.401.604-.401.959v0c0 .333.277.599.61.58a48.1 48.1 0 0 0 5.427-.63 48.05 48.05 0 0 0 .582-4.717.532.532 0 0 0-.533-.57v0c-.355 0-.676.186-.959.401-.29.221-.634.349-1.003.349-1.035 0-1.875-1.007-1.875-2.25s.84-2.25 1.875-2.25c.37 0 .713.128 1.003.349.283.215.604.401.959.401v0a.656.656 0 0 0 .658-.663 48.422 48.422 0 0 0-.37-5.36c-1.886.342-3.81.574-5.766.689a.578.578 0 0 1-.61-.58v0Z"/></svg>',
        ],

    ],

];
