<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('discount_amount', 15, 2)->default(0)->after('nominal');
            $table->decimal('tax_withheld_amount', 15, 2)->default(0)->after('discount_amount');
            $table->string('invoice_status_after', 20)->nullable()->after('tax_withheld_amount');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'tax_withheld_amount', 'invoice_status_after']);
        });
    }
};
