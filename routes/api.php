<?php

use App\Http\Controllers\Api\CreditNoteController;
use App\Http\Controllers\Api\InboundController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderResponseController;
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

    Route::post('credit-notes/peppol', [CreditNoteController::class, 'store'])
        ->name('api.credit-notes.peppol');

    // PEPPOL BIS Ordering 3.0.
    Route::post('orders/peppol', [OrderController::class, 'store'])
        ->name('api.orders.peppol');

    Route::post('order-responses/peppol', [OrderResponseController::class, 'store'])
        ->name('api.order-responses.peppol');

    // Inbound purchase orders (PEPPOL Order / cXML OrderRequest) from buyers.
    Route::post('inbound/documents', [InboundController::class, 'store'])->name('api.inbound.store');
    Route::get('inbound/orders', [InboundController::class, 'index'])->name('api.inbound.index');
    Route::get('inbound/orders/{receivedOrder}', [InboundController::class, 'show'])->name('api.inbound.show');
});
