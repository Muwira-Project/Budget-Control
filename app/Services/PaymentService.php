<?php

namespace App\Services;

use App\Enums\PaymentJenis;
use App\Enums\PaymentAdjustmentType;
use App\Enums\SettlementStatus;
use App\Enums\JenisAkun;
use App\Models\Akun;
use App\Models\Cashflow;
use App\Models\Payable;
use App\Models\Payment;
use App\Models\PaymentAdjustment;
use App\Models\Receivable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Record a payment against a receivable (AR), cash masuk.
     *
     * @param  array<string, mixed>  $data
     */
    public function createForReceivable(Receivable $receivable, array $data): Payment
    {
        return DB::transaction(function () use ($receivable, $data) {
            $receivable = Receivable::query()->lockForUpdate()->findOrFail($receivable->id);

            if ($receivable->isHeld()) {
                throw ValidationException::withMessages(['nominal' => 'Receivable is on hold; release it before recording a payment.']);
            }

            $nominalInput = $data['nominal'] ?? null;
            if (! is_numeric($nominalInput) || (float) $nominalInput <= 0) {
                throw ValidationException::withMessages(['nominal' => 'Nominal kas harus lebih dari nol.']);
            }

            $nominal = (float) $nominalInput;
            $adjustments = $this->normalizeAdjustments($data);
            $adjustmentTotals = $this->adjustmentTotals($adjustments);
            $appliedAmount = $nominal + array_sum(array_column($adjustments, 'nominal'));
            $this->ensurePaymentDoesNotExceedBalance($appliedAmount, $receivable->sisa, 'piutang');

            $akunId = $receivable->akun_id ?? ($data['akun_id'] ?? null);
            $akun = $akunId === null ? null : Akun::query()->find($akunId);
            if ($akun === null || $akun->jenis_akun !== JenisAkun::Pendapatan) {
                throw ValidationException::withMessages(['akun_id' => 'Pilih Akun COA bertipe pendapatan untuk penerimaan AR.']);
            }

            $payment = Payment::create([
                'receivable_id' => $receivable->id,
                'payable_id' => null,
                'tanggal' => $data['tanggal'],
                'nominal' => $nominal,
                'discount_amount' => $adjustmentTotals['discount'],
                'tax_withheld_amount' => $adjustmentTotals['tax'],
                'invoice_status_after' => $appliedAmount >= $receivable->sisa ? 'lunas' : 'sebagian',
                'jenis' => PaymentJenis::Masuk,
                'keterangan' => $data['keterangan'] ?? null,
            ]);
            $this->storeAdjustments($payment, $adjustments);

            if ($receivable->akun_id === null) {
                $receivable->update(['akun_id' => $akun->id]);
            }

            $receivable->increment('nominal_dibayar', $appliedAmount);

            app(CashflowService::class)->create([
                'tanggal'          => $data['tanggal'],
                'jenis'            => 'masuk',
                'sumber'           => 'pelunasan_ar',
                'payment_id'       => $payment->id,
                'cash_account_id'  => $data['cash_account_id'] ?? null,
                'akun_id'          => $akun->id,
                'nominal'          => $nominal,
                'keterangan'       => $data['keterangan'] ?? 'Penerimaan AR '.($receivable->project?->kode ?: ($receivable->project_id ? '#'.$receivable->project_id : 'Non-Project')),
            ]);

            return $payment->refresh();
        });
    }

    /**
     * Record a payment against a payable (AP), cash keluar.
     *
     * @param  array<string, mixed>  $data
     */
    public function createForPayable(Payable $payable, array $data): Payment
    {
        return DB::transaction(function () use ($payable, $data) {
            $payable = Payable::query()->lockForUpdate()->findOrFail($payable->id);
            $nominal = $data['nominal'] ?? null;
            if (! is_numeric($nominal) || (float) $nominal <= 0) {
                throw ValidationException::withMessages(['nominal' => 'Nominal kas harus lebih dari nol.']);
            }
            $adjustments = $this->normalizeAdjustments($data);
            $adjustmentTotals = $this->adjustmentTotals($adjustments);
            $appliedAmount = (float) $nominal + array_sum(array_column($adjustments, 'nominal'));
            $this->ensurePaymentDoesNotExceedBalance($appliedAmount, $payable->sisa, 'hutang');

            $payment = Payment::create([
                'receivable_id' => null,
                'payable_id' => $payable->id,
                'tanggal' => $data['tanggal'],
                'nominal' => $nominal,
                'discount_amount' => $adjustmentTotals['discount'],
                'tax_withheld_amount' => $adjustmentTotals['tax'],
                'invoice_status_after' => $appliedAmount >= $payable->sisa ? 'lunas' : 'sebagian',
                'jenis' => PaymentJenis::Keluar,
                'keterangan' => $data['keterangan'] ?? null,
            ]);
            $this->storeAdjustments($payment, $adjustments);

            $payable->increment('nominal_dibayar', $appliedAmount);

            $partyName = $payable->pihak_item_id !== null
                ? $payable->pihakItem()->value('nama')
                : $payable->project?->kode;

            app(CashflowService::class)->create([
                'tanggal'          => $data['tanggal'],
                'jenis'            => 'keluar',
                'sumber'           => 'pelunasan_ap',
                'payment_id'       => $payment->id,
                'cash_account_id'  => $data['cash_account_id'] ?? null,
                'nominal'          => $nominal,
                'keterangan'       => 'Pelunasan AP '.($partyName ?: '#'.$payable->id),
            ]);

            app(ActualService::class)->recordFromPayablePayment($payment);

            return $payment->refresh();
        });
    }

    /**
     * Delete a payment and reverse the paid amount + cashflow entry.
     */
    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            if ($payment->receivable_id !== null) {
                Receivable::whereKey($payment->receivable_id)->decrement('nominal_dibayar', $payment->applied_amount);
            }

            if ($payment->payable_id !== null) {
                Payable::whereKey($payment->payable_id)->decrement('nominal_dibayar', $payment->applied_amount);
            }

            Cashflow::where('payment_id', $payment->id)->delete();

            app(ActualService::class)->removeForPayment($payment);

            $payment->delete();
        });
    }

    /**
     * Request cancellation of a settlement (staff). Wajib approval admin (K2).
     */
    public function requestVoid(Payment $payment, string $reason): Payment
    {
        if ($payment->status !== SettlementStatus::Active) {
            throw new \LogicException('Only active settlements can be requested for cancellation.');
        }

        $payment->update([
            'status' => SettlementStatus::PendingCancel,
            'void_reason' => $reason,
            'void_requested_by' => auth()->id(),
            'void_requested_at' => now(),
            'void_review_note' => null,
            'void_reviewed_by' => null,
            'void_reviewed_at' => null,
        ]);

        return $payment->refresh();
    }

    /**
     * Approve a pending cancellation: reverse amounts and remove the settlement (admin).
     */
    public function approveVoid(Payment $payment): void
    {
        if ($payment->status !== SettlementStatus::PendingCancel) {
            throw new \LogicException('Only pending settlements can be approved for cancellation.');
        }

        $payment->update([
            'status' => SettlementStatus::Cancelled,
            'void_reviewed_by' => auth()->id(),
            'void_reviewed_at' => now(),
        ]);

        $this->delete($payment);
    }

    /**
     * Reject a pending cancellation and restore the settlement (admin).
     */
    public function rejectVoid(Payment $payment, string $note): Payment
    {
        if ($payment->status !== SettlementStatus::PendingCancel) {
            throw new \LogicException('Only pending settlements can be rejected.');
        }

        $payment->update([
            'status' => SettlementStatus::Active,
            'void_review_note' => $note,
            'void_reviewed_by' => auth()->id(),
            'void_reviewed_at' => now(),
        ]);

        return $payment->refresh();
    }

    /**
     * List payments, optionally filtered by jenis.
     */
    public function paginate(?string $jenis = null, int $perPage = 10, ?string $status = null): LengthAwarePaginator
    {
        return Payment::query()
            ->with(['receivable.project', 'payable.project', 'payable.pihakItem', 'payable.pihakType', 'adjustments.akun', 'voidRequestedBy'])
            ->when($jenis, fn ($query) => $query->where('jenis', $jenis))
            ->when($status === 'cancelled', fn ($query) => $query->onlyTrashed()->where('status', SettlementStatus::Cancelled))
            ->when($status && $status !== 'cancelled', fn ($query) => $query->where('status', $status))
            ->orderByDesc('tanggal')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Enforce the outstanding balance inside the transaction, not only in the UI.
     */
    private function ensurePaymentDoesNotExceedBalance(mixed $nominal, float $balance, string $label): void
    {
        $amount = (float) $nominal;

        if ($amount <= 0) {
            throw ValidationException::withMessages(['nominal' => 'Nominal pembayaran harus lebih dari nol.']);
        }

        if ($amount > $balance) {
            throw ValidationException::withMessages(['nominal' => 'Nominal pembayaran melebihi sisa '.$label.'.']);
        }
    }

    /**
     * Normalize new multi-line adjustments and continue accepting the legacy AR fields.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array{jenis: PaymentAdjustmentType, nominal: float, akun_id: int|null, keterangan: string|null}>
     */
    private function normalizeAdjustments(array $data): array
    {
        $rows = $data['adjustments'] ?? null;
        if ($rows === null) {
            $rows = [];
            foreach ([
                'discount' => $data['discount_amount'] ?? 0,
                'tax' => $data['tax_withheld_amount'] ?? 0,
            ] as $type => $amount) {
                if (! is_numeric($amount) || (float) $amount < 0) {
                    throw ValidationException::withMessages([
                        $type === 'discount' ? 'discount_amount' : 'tax_withheld_amount' => 'Nominal penyesuaian harus berupa angka nol atau lebih.',
                    ]);
                }
                if ((float) $amount > 0) {
                    $rows[] = ['jenis' => $type, 'nominal' => $amount];
                }
            }
        }

        if (! is_array($rows) || count($rows) > 20) {
            throw ValidationException::withMessages(['adjustments' => 'Rincian penyesuaian tidak valid.']);
        }

        $normalized = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages(["adjustments.{$index}" => 'Baris penyesuaian tidak valid.']);
            }

            $type = is_string($row['jenis'] ?? null) ? PaymentAdjustmentType::tryFrom($row['jenis']) : null;
            if ($type === null) {
                throw ValidationException::withMessages(["adjustments.{$index}.jenis" => 'Pilih jenis penyesuaian yang tersedia.']);
            }

            $amount = $row['nominal'] ?? null;
            if (! is_numeric($amount) || (float) $amount <= 0) {
                throw ValidationException::withMessages(["adjustments.{$index}.nominal" => 'Nominal penyesuaian harus lebih dari nol.']);
            }

            $accountId = $row['akun_id'] ?? null;
            if ($accountId !== null && $accountId !== '' && ! Akun::query()->whereKey($accountId)->exists()) {
                throw ValidationException::withMessages(["adjustments.{$index}.akun_id" => 'COA penyesuaian tidak ditemukan.']);
            }

            $normalized[] = [
                'jenis' => $type,
                'nominal' => (float) $amount,
                'akun_id' => $accountId !== null && $accountId !== '' ? (int) $accountId : null,
                'keterangan' => isset($row['keterangan']) && trim((string) $row['keterangan']) !== ''
                    ? trim((string) $row['keterangan'])
                    : null,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array{jenis: PaymentAdjustmentType, nominal: float, akun_id: int|null, keterangan: string|null}>  $adjustments
     * @return array{discount: float, tax: float}
     */
    private function adjustmentTotals(array $adjustments): array
    {
        $totals = ['discount' => 0.0, 'tax' => 0.0];
        foreach ($adjustments as $adjustment) {
            if ($adjustment['jenis'] === PaymentAdjustmentType::Discount) {
                $totals['discount'] += $adjustment['nominal'];
            } elseif ($adjustment['jenis'] === PaymentAdjustmentType::Tax) {
                $totals['tax'] += $adjustment['nominal'];
            }
        }

        return $totals;
    }

    /**
     * @param  array<int, array{jenis: PaymentAdjustmentType, nominal: float, akun_id: int|null, keterangan: string|null}>  $adjustments
     */
    private function storeAdjustments(Payment $payment, array $adjustments): void
    {
        foreach ($adjustments as $adjustment) {
            PaymentAdjustment::create([
                'payment_id' => $payment->id,
                'jenis' => $adjustment['jenis'],
                'nominal' => $adjustment['nominal'],
                'akun_id' => $adjustment['akun_id'],
                'keterangan' => $adjustment['keterangan'],
            ]);
        }
    }
}
