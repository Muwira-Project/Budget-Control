<?php

namespace Tests\Feature;

use App\Enums\JenisAkun;
use App\Models\Akun;
use App\Models\CashAccount;
use App\Models\Receivable;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AuditTransactionIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_does_not_flag_distinct_same_amount_ar_cashflows_as_duplicates(): void
    {
        $akun = Akun::factory()->create(['jenis_akun' => JenisAkun::Pendapatan]);
        $cashAccount = CashAccount::factory()->create();

        foreach (range(1, 2) as $index) {
            $receivable = Receivable::factory()->create([
                'akun_id' => $akun->id,
                'nominal' => 5_000_000,
                'nominal_dibayar' => 0,
            ]);

            app(PaymentService::class)->createForReceivable($receivable, [
                'tanggal' => '2026-10-06',
                'nominal' => 1_529_500,
                'cash_account_id' => $cashAccount->id,
            ]);
        }

        Artisan::call('audit:transactions');

        $this->assertStringNotContainsString(
            'potential duplicate cashflow groups',
            Artisan::output(),
        );
    }
}
