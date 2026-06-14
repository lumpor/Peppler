<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('punchout_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->ulid('token')->unique();
            $table->string('protocol'); // oci | peppol
            $table->text('return_url');

            // OCI echo-back fields.
            $table->string('buyer_cookie')->nullable();
            $table->string('target')->nullable();
            $table->string('okcode')->nullable();
            $table->string('caller')->nullable();

            // PEPPOL.
            $table->string('buyer_id')->nullable();

            // cXML: the operation and the From/To/Sender credentials captured
            // from the PunchOutSetupRequest, echoed back in the order message.
            $table->string('operation')->nullable();
            $table->json('credentials')->nullable();

            // Optionally captured buyer identity.
            $table->string('buyer_org_number')->nullable();
            $table->string('buyer_name')->nullable();

            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('punchout_sessions');
    }
};
