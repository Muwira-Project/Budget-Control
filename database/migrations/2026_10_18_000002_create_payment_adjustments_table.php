<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->decimal('nominal', 15, 2);
            $table->foreignId('akun_id')->nullable()->constrained('akuns')->nullOnDelete();
            $table->string('keterangan', 1000)->nullable();
            $table->timestamps();
            $table->index(['jenis', 'payment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_adjustments');
    }
};
