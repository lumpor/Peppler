<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('received_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('format');                 // peppol-order | cxml-order-request
            $table->string('order_reference')->nullable();
            $table->string('buyer_name')->nullable();
            $table->string('currency', 3)->nullable();
            $table->longText('payload');              // the raw inbound document
            $table->json('parsed');                   // the normalized ParsedOrder
            $table->string('status')->default('received');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('received_orders');
    }
};
