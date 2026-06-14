<?php

use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PunchoutPayloadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Stateless payload API (API-key auth)
|--------------------------------------------------------------------------
| The core SaaS endpoint: a merchant posts the buyer + cart line items and
| gets back formatted OCI fields or a PEPPOL Catalogue.
|
|   POST /api/v1/punchout/oci/payload
|   POST /api/v1/punchout/peppol/payload
*/

Route::middleware('api.key')->prefix('v1')->group(function () {
    Route::post('punchout/{protocol}/payload', [PunchoutPayloadController::class, 'store'])
        ->whereIn('protocol', ['oci', 'peppol', 'cxml'])
        ->name('api.punchout.payload');

    // PEPPOL BIS Billing 3.0 e-invoicing.
    Route::post('invoices/peppol', [InvoiceController::class, 'store'])
        ->name('api.invoices.peppol');
});
