<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $table) {
            $table->id();

            // Account / auth.
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();

            // API credentials.
            $table->ulid('public_id')->unique();   // used in the setup URL
            $table->string('api_key')->unique();    // X-API-Key

            // Seller identity used when building OCI / PEPPOL payloads.
            $table->string('seller_name');
            $table->string('seller_org_number');
            $table->string('seller_endpoint_scheme')->default('0007');
            $table->string('default_currency', 3)->default('EUR');
            $table->string('storefront_url')->nullable();

            // cXML supplier identity (Ariba / Coupa / Jaggaer buyers).
            $table->string('cxml_domain')->default('DUNS');     // From/To Credential @domain
            $table->string('cxml_identity')->nullable();        // our supplier Identity
            $table->string('cxml_shared_secret')->nullable();   // validates inbound setup requests

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchants');
    }
};
