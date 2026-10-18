<?php

namespace Tests\Feature;

use App\Enums\JenisAkun;
use App\Livewire\Akuns\Index as AkunsIndex;
use App\Livewire\Payments\Index as IndexPayment;
use App\Livewire\Receivables\Pay as PayReceivable;
use App\Models\Akun;
use App\Models\Cashflow;
use App\Models\Payable;
use App\Models\Payment;
use App\Models\Realisasi;
use App\Models\Receivable;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('payments.index'))->assertRedirect(route('login'));
    }

    public function test_index_page_renders_for_authenticated_user(): void
    {
        $user = User::factory()->admin()->create();
        $receivable = Receivable::factory()->create();
        Payment::factory()->create(['receivable_id' => $receivable->id]);

        $this->actingAs($user)
            ->get(route('payments.index'))
            ->assertOk();
    }

    public function test_receivable_payment_updates_amount_and_cashflow(): void
    {
        $user = User::factory()->create();
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 0]);

        $payment = app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 40000000,
            'keterangan' => 'Pelunasan sebagian',
        ]);

        $this->assertSame(40000000.0, (float) $receivable->fresh()->nominal_dibayar);
        $this->assertSame('sebagian', $receivable->fresh()->status->value);
        $this->assertDatabaseHas('payments', ['receivable_id' => $receivable->id, 'jenis' => 'masuk', 'nominal' => 40000000]);
        $this->assertDatabaseHas('cashflows', ['jenis' => 'masuk', 'sumber' => 'pelunasan_ar', 'nominal' => 40000000]);
    }

    public function test_ar_payment_breakdown_reduces_balance_and_maps_cash_to_income_account(): void
    {
        $akun = Akun::factory()->create(['jenis_akun' => JenisAkun::Pendapatan]);
        $receivable = Receivable::factory()->create([
            'akun_id' => null,
            'nominal' => 100000000,
            'nominal_dibayar' => 0,
        ]);

        $payment = app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 80000000,
            'discount_amount' => 10000000,
            'tax_withheld_amount' => 10000000,
            'akun_id' => $akun->id,
        ]);

        $this->assertSame(100000000.0, (float) $receivable->fresh()->nominal_dibayar);
        $this->assertSame('lunas', $payment->invoice_status_after);
        $this->assertSame(100000000.0, $payment->applied_amount);
        $this->assertSame($akun->id, $receivable->fresh()->akun_id);
        $this->assertDatabaseHas('cashflows', [
            'payment_id' => $payment->id,
            'akun_id' => $akun->id,
            'nominal' => 80000000,
        ]);

        $account = app(\App\Services\AkunService::class)->paginate()->getCollection()->firstWhere('id', $akun->id);
        $this->assertSame(80000000.0, (float) $account->cashflow_realtime);

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(AkunsIndex::class)
            ->call('showAccountDetail', $akun->id)
            ->assertSee('Cashflow Transactions (Period)')
            ->assertSee('Penerimaan AR');
    }

    public function test_ar_payment_records_partial_result_after_discounts_and_tax(): void
    {
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 0]);

        $payment = app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 30000000,
            'discount_amount' => 5000000,
            'tax_withheld_amount' => 10000000,
        ]);

        $this->assertSame(45000000.0, (float) $receivable->fresh()->nominal_dibayar);
        $this->assertSame(55000000.0, $receivable->fresh()->sisa);
        $this->assertSame('sebagian', $payment->invoice_status_after);
    }

    public function test_receivable_payment_form_saves_manual_discount_and_tax_withholding(): void
    {
        $user = User::factory()->create();
        $receivable = Receivable::factory()->create([
            'nominal' => 100000000,
            'nominal_dibayar' => 0,
        ]);

        Livewire::actingAs($user)
            ->test(PayReceivable::class, ['receivable' => $receivable])
            ->set('tanggal', '2026-07-20')
            ->set('nominal', '80000000')
            ->set('adjustments', [
                ['jenis' => 'discount', 'nominal' => '10000000', 'akun_id' => '', 'keterangan' => 'Diskon invoice'],
                ['jenis' => 'tax', 'nominal' => '10000000', 'akun_id' => '', 'keterangan' => 'PPh dipotong'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(100000000.0, (float) $receivable->fresh()->nominal_dibayar);
        $this->assertDatabaseHas('payments', [
            'receivable_id' => $receivable->id,
            'nominal' => 80000000,
            'discount_amount' => 10000000,
            'tax_withheld_amount' => 10000000,
            'invoice_status_after' => 'lunas',
        ]);
        $this->assertDatabaseHas('payment_adjustments', [
            'payment_id' => Payment::where('receivable_id', $receivable->id)->value('id'),
            'jenis' => 'tax',
            'nominal' => 10000000,
            'keterangan' => 'PPh dipotong',
        ]);
    }

    public function test_partial_ar_payment_with_manual_coa_appears_in_account_ledger(): void
    {
        $user = User::factory()->create();
        $akun = Akun::factory()->create(['jenis_akun' => JenisAkun::Pendapatan]);
        $taxAccount = Akun::factory()->create(['jenis_akun' => JenisAkun::Pengeluaran]);
        $receivable = Receivable::factory()->create([
            'akun_id' => null,
            'nominal' => 100000000,
            'nominal_dibayar' => 0,
        ]);

        Livewire::actingAs($user)
            ->test(PayReceivable::class, ['receivable' => $receivable])
            ->set('tanggal', '2026-07-20')
            ->set('nominal', '25000000')
            ->set('akunId', $akun->id)
            ->set('adjustments', [
                ['jenis' => 'tax', 'nominal' => '1000000', 'akun_id' => $taxAccount->id, 'keterangan' => 'PPh dipotong'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(26000000.0, (float) $receivable->fresh()->nominal_dibayar);
        $this->assertDatabaseHas('cashflows', [
            'akun_id' => $akun->id,
            'nominal' => 25000000,
            'sumber' => 'pelunasan_ar',
        ]);

        $account = app(\App\Services\AkunService::class)->paginate()->getCollection()->firstWhere('id', $akun->id);
        $this->assertSame(25000000.0, (float) $account->cashflow_realtime);
        $taxAccountSummary = app(\App\Services\AkunService::class)->paginate()->getCollection()->firstWhere('id', $taxAccount->id);
        $this->assertSame(1000000.0, (float) $taxAccountSummary->payment_adjustments_total);

        Livewire::actingAs($user)
            ->test(AkunsIndex::class)
            ->call('showAccountDetail', $taxAccount->id)
            ->assertSee('Payment Adjustment References (Not Posted)')
            ->assertSee('PPh dipotong');
    }

    public function test_payable_payment_updates_amount_and_cashflow(): void
    {
        $user = User::factory()->create();
        $payable = Payable::factory()->create(['nominal' => 50000000, 'nominal_dibayar' => 0]);

        $payment = app(PaymentService::class)->createForPayable($payable, [
            'tanggal' => '2026-07-22',
            'nominal' => 50000000,
            'keterangan' => 'Pelunasan penuh',
        ]);

        $this->assertSame(50000000.0, (float) $payable->fresh()->nominal_dibayar);
        $this->assertSame('lunas', $payable->fresh()->status->value);
        $this->assertDatabaseHas('payments', ['payable_id' => $payable->id, 'jenis' => 'keluar', 'nominal' => 50000000]);
        $this->assertDatabaseHas('cashflows', ['jenis' => 'keluar', 'sumber' => 'pelunasan_ap', 'nominal' => 50000000]);
        $this->assertDatabaseHas('realisasi', ['sumber' => 'pelunasan_ap', 'sumber_id' => $payment->id]);
    }

    public function test_payable_adjustments_reduce_balance_but_cashflow_contains_cash_only(): void
    {
        $payable = Payable::factory()->create(['nominal' => 100000, 'nominal_dibayar' => 0]);

        $payment = app(PaymentService::class)->createForPayable($payable, [
            'tanggal' => '2026-07-22',
            'nominal' => 90000,
            'adjustments' => [
                ['jenis' => 'tax', 'nominal' => 10000, 'keterangan' => 'Pajak dipotong'],
            ],
        ]);

        $this->assertSame(100000.0, (float) $payable->fresh()->nominal_dibayar);
        $this->assertSame('lunas', $payable->fresh()->status->value);
        $this->assertSame(100000.0, $payment->applied_amount);
        $this->assertDatabaseHas('cashflows', [
            'payment_id' => $payment->id,
            'nominal' => 90000,
        ]);
        $this->assertDatabaseHas('payment_adjustments', [
            'payment_id' => $payment->id,
            'jenis' => 'tax',
            'nominal' => 10000,
        ]);
    }

    public function test_paying_payable_from_manual_realisasi_does_not_double_count_actual(): void
    {
        // Sebuah realisasi manual otomatis membuat payable (realisasi_id terhubung).
        $realisasi = Realisasi::factory()->create(['nominal' => 75000000]);
        $payable = Payable::where('realisasi_id', $realisasi->id)->first();

        $this->assertNotNull($payable);

        // Payable tersebut dilunasi.
        $payment = app(PaymentService::class)->createForPayable($payable, [
            'tanggal' => '2026-07-22',
            'nominal' => 75000000,
            'keterangan' => 'Lunas',
        ]);

        // Konsolidasi: total realisasi tetap 1 baris (baris manual asal),
        // TIDAK dibuat baris realisasi kedua dari AP settlement.
        $this->assertSame(1, Realisasi::count());
        $this->assertNull(Realisasi::where('sumber', Realisasi::SUMBER_AP_PAYMENT)->first());
    }

    public function test_payment_delete_reverses_amount_and_cashflow(): void
    {
        $user = User::factory()->create();
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 0]);
        $payment = app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 40000000,
            'keterangan' => 'Pelunasan sebagian',
        ]);

        $this->assertSame(1, Cashflow::where('payment_id', $payment->id)->count());

        app(PaymentService::class)->delete($payment);

        $this->assertSame(0.0, (float) $receivable->fresh()->nominal_dibayar);
        $this->assertSame('belum_dibayar', $receivable->fresh()->status->value);
        $this->assertSoftDeleted('payments', ['id' => $payment->id]);
        $this->assertSoftDeleted('cashflows', ['payment_id' => $payment->id]);
    }

    public function test_receivable_payment_cannot_exceed_sisa(): void
    {
        $user = User::factory()->create();
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 50000000]);

        Livewire::actingAs($user)
            ->test(PayReceivable::class, ['receivable' => $receivable])
            ->set('tanggal', '2026-07-20')
            ->set('nominal', '60000000')
            ->call('save')
            ->assertHasErrors(['nominal']);

        $this->assertSame(50000000.0, (float) $receivable->fresh()->nominal_dibayar);
    }

    public function test_service_rejects_an_overpayment_even_without_the_livewire_form(): void
    {
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 50000000]);

        $this->expectException(ValidationException::class);

        app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 60000000,
        ]);
    }

    public function test_service_rejects_discount_and_tax_that_exceed_remaining_balance(): void
    {
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 50000000]);

        $this->expectException(ValidationException::class);

        app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 30000000,
            'discount_amount' => 10000000,
            'tax_withheld_amount' => 20000000,
        ]);
    }

    public function test_payment_requires_admin_approval_to_be_voided(): void
    {
        $staff = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 0]);
        $payment = app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 40000000,
        ]);

        // Staff meminta pembatalan -> status pending_cancel.
        Livewire::actingAs($staff)
            ->test(IndexPayment::class)
            ->call('requestVoid', $payment->id)
            ->set('voidReason', 'Salah input nominal')
            ->call('confirmVoid');

        $this->assertSame('pending_cancel', $payment->fresh()->status->value);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);

        // Admin menyetujui pembatalan -> settlement dihapus + saldo dikembalikan.
        Livewire::actingAs($admin)
            ->test(IndexPayment::class)
            ->call('approveVoid', $payment->id);

        $this->assertSoftDeleted('payments', ['id' => $payment->id]);
        $this->assertSame('cancelled', Payment::onlyTrashed()->find($payment->id)->status->value);
        $this->assertSame(0.0, (float) $receivable->fresh()->nominal_dibayar);

        // Filter status cancelled menampilkan settlement yang dibatalkan
        $component = Livewire::actingAs($admin)
            ->test(IndexPayment::class)
            ->set('statusFilter', 'cancelled');

        $ids = collect($component->instance()->payments->items())->pluck('id');
        $this->assertTrue($ids->contains($payment->id));
    }

    public function test_admin_can_delete_payment_directly(): void
    {
        $admin = User::factory()->admin()->create();
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 0]);
        $payment = app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 25000000,
        ]);

        Livewire::actingAs($admin)
            ->test(IndexPayment::class)
            ->call('delete', $payment->id);

        $this->assertSoftDeleted('payments', ['id' => $payment->id]);
        $this->assertSame(0.0, (float) $receivable->fresh()->nominal_dibayar);
    }

    public function test_payment_rejects_zero_or_negative_nominal(): void
    {
        $user = User::factory()->create();
        $receivable = Receivable::factory()->create(['nominal' => 100000000, 'nominal_dibayar' => 0]);

        Livewire::actingAs($user)
            ->test(PayReceivable::class, ['receivable' => $receivable])
            ->set('tanggal', '2026-07-20')
            ->set('nominal', '0')
            ->call('save')
            ->assertHasErrors(['nominal']);
    }

    public function test_payment_receivable_relationship_works_when_parent_is_soft_deleted(): void
    {
        $receivable = Receivable::factory()->create();
        $payment = app(PaymentService::class)->createForReceivable($receivable, [
            'tanggal' => '2026-07-20',
            'nominal' => 10000000,
        ]);

        $receivable->delete();

        $freshPayment = Payment::find($payment->id);
        $this->assertNotNull($freshPayment->receivable);
        $this->assertSame($receivable->id, $freshPayment->receivable->id);
    }
}
