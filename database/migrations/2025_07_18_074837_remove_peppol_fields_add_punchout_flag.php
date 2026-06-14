<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class RemovePeppolFieldsAddPunchoutFlag extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Remove columns from users
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'peppol_id')) {
                $table->dropColumn('peppol_id');
            }
            if (Schema::hasColumn('users', 'agreement_id')) {
                $table->dropColumn('agreement_id');
            }

            $table->boolean('is_punchout')->default(false)->after('is_admin');
        });

        // Remove columns from orders (except customer_order_number)
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'peppol_id')) {
                $table->dropColumn('peppol_id');
            }
            if (Schema::hasColumn('orders', 'agreement_id')) {
                $table->dropColumn('agreement_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Re-add peppol_id and agreement_id to users
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'peppol_id')) {
                $table->string('peppol_id')->after('address_country');
            }
            if (!Schema::hasColumn('users', 'agreement_id')) {
                $table->string('agreement_id')->after('peppol_id');
            }
            if (Schema::hasColumn('users', 'is_punchout')) {
                $table->dropColumn('is_punchout');
            }
        });

        // Re-add peppol_id and agreement_id to orders
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'peppol_id')) {
                $table->string('peppol_id')->after('customer_order_number');
            }
            if (!Schema::hasColumn('orders', 'agreement_id')) {
                $table->string('agreement_id')->after('peppol_id');
            }
        });
    }
}