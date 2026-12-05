<?php

namespace App\Services;

use App\Enums\JenisAkun;
use App\Enums\ProjectStatus;
use App\Enums\SettlementStatus;
use App\Models\Akun;
use App\Models\CashAccount;
use App\Models\Cashflow;
use App\Models\NumberSequence;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Receivable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceivableService
{
    private const PROJECT_REVISION_HOLD_PREFIX = 'Project revision: ';

    /**
     * Guard: reject a duplicate active invoice number (case-insensitive).
     * Soft-deleted rows are ignored so a trashed record can be re-entered.
     */
    private function ensureUniqueInvoiceNumber(?string $nomorInvoice, ?int $ignoreId = null): void
    {
        if ($nomorInvoice === null || trim($nomorInvoice) === '') {
            return;
        }

        $exists = Receivable::query()
            ->whereRaw('LOWER(TRIM(nomor_invoice)) = ?', [mb_strtolower(trim($nomorInvoice))])
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'nomor_invoice' => 'Nomor invoice sudah digunakan pada receivable lain.',
            ]);
        }
    }

    /**
     * Create a receivable.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Receivable
    {
        // Uniqueness is enforced here because SQLite cannot express a
        // partial unique index for active (non-soft-deleted) rows.
        if (! empty($data['project_id']) && Receivable::where('project_id', $data['project_id'])->exists()) {
            throw ValidationException::withMessages(['project_id' => 'Project ini sudah memiliki piutang.']);
        }

        $this->ensureUniqueInvoiceNumber($data['nomor_invoice'] ?? null);
        $this->ensureIncomeAccount($data['akun_id'] ?? null);

        $receivable = Receivable::create([
            'project_id' => $data['project_id'],
            'pihak_type_id' => $data['pihak_type_id'] ?? null,
            'pihak_item_id' => $data['pihak_item_id'] ?? null,
            'akun_id' => $data['akun_id'] ?? null,
            'tanggal' => $data['tanggal'],
            'nomor_invoice' => $data['nomor_invoice'] ?? null,
            'jatuh_tempo' => $data['jatuh_tempo'] ?? null,
            'nominal' => $data['nominal'],
            'nominal_dibayar' => 0,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        app(NotificationService::class)->notifyReceivableChanged($receivable, 'created');

        return $receivable;
    }

    /**
     * Update an existing receivable.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Receivable $receivable, array $data): Receivable
    {
        $updatedReceivable = DB::transaction(function () use ($receivable, $data): Receivable {
            $receivable = Receivable::query()->lockForUpdate()->findOrFail($receivable->id);

            // Keep an edit from making the outstanding balance negative.
            $newNominal = (float) ($data['nominal'] ?? $receivable->nominal);
            if ($newNominal < (float) $receivable->nominal_dibayar) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nominal cannot be lower than the amount already paid ('.number_format((float) $receivable->nominal_dibayar, 0, ',', '.').').',
                ]);
            }

            if (! empty($data['project_id']) && Receivable::where('project_id', $data['project_id'])->where('id', '!=', $receivable->id)->exists()) {
                throw ValidationException::withMessages(['project_id' => 'Project ini sudah memiliki piutang.']);
            }

            $this->ensureUniqueInvoiceNumber($data['nomor_invoice'] ?? $receivable->nomor_invoice, $receivable->id);
            $this->ensureIncomeAccount($data['akun_id'] ?? null);

            $receivable->update([
                'project_id' => ! empty($data['project_id']) ? $data['project_id'] : null,
                'pihak_type_id' => $data['pihak_type_id'] ?? $receivable->pihak_type_id,
                'pihak_item_id' => $data['pihak_item_id'] ?? $receivable->pihak_item_id,
                'akun_id' => array_key_exists('akun_id', $data) ? $data['akun_id'] : $receivable->akun_id,
                'tanggal' => $data['tanggal'],
                'nomor_invoice' => $data['nomor_invoice'] ?? $receivable->nomor_invoice,
                'jatuh_tempo' => $data['jatuh_tempo'] ?? null,
                'nominal' => $data['nominal'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            if ($receivable->akun_id !== null) {
                Cashflow::query()
                    ->whereNull('akun_id')
                    ->whereIn('payment_id', Payment::query()->select('id')->where('receivable_id', $receivable->id))
                    ->update(['akun_id' => $receivable->akun_id]);
            }

            return $receivable->refresh();
        });

        app(NotificationService::class)->notifyReceivableChanged($updatedReceivable, 'updated');

        return $updatedReceivable;
    }

    /**
     * Put a receivable on hold (K1: tahan penerimaan yang belum tercatat).
     */
    public function hold(Receivable $receivable, string $reason): Receivable
    {
        if ($receivable->isHeld()) {
            return $receivable;
        }

        $receivable->update([
            'hold_reason' => $reason,
            'held_by' => auth()->id(),
            'held_at' => now(),
        ]);

        return $receivable->refresh();
    }

    /**
     * Release a held receivable.
     */
    public function release(Receivable $receivable): Receivable
    {
        $receivable->update([
            'hold_reason' => null,
            'held_by' => null,
            'held_at' => null,
        ]);

        return $receivable->refresh();
    }

    /** Hold the project's receivable when a completed project enters revision. */
    public function holdForProjectRevision(Project $project): ?Receivable
    {
        $receivable = Receivable::query()->where('project_id', $project->id)->first();

        if ($receivable === null || $receivable->isHeld()) {
            return $receivable;
        }

        $reason = trim((string) $project->revisi_reason);

        return $this->hold(
            $receivable,
            self::PROJECT_REVISION_HOLD_PREFIX.($reason !== '' ? $reason : 'Project requires revision.'),
        );
    }

    /** Release only a hold created by a project revision transition. */
    public function releaseProjectRevisionHold(Receivable $receivable): Receivable
    {
        if (str_starts_with((string) $receivable->hold_reason, self::PROJECT_REVISION_HOLD_PREFIX)) {
            return $this->release($receivable);
        }

        return $receivable;
    }

    /**
     * Delete a receivable. Any payments linked to it are removed as well so the
     * AR balance stays consistent (the FK cascade no longer applies because
     * payments use soft deletes).
     */
    public function delete(Receivable $receivable): void
    {
        DB::transaction(function () use ($receivable): void {
            Payment::where('receivable_id', $receivable->id)->get()->each(fn (Payment $payment) => app(PaymentService::class)->delete($payment));

            $receivable->delete();
        });
    }

    /**
     * List receivables, optionally filtered by project and status.
     */
    public function paginate(
        ?Project $project = null,
        ?string $status = null,
        ?string $aging = null,
        ?string $arCategory = null,
        ?string $poNumber = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?float $amountMin = null,
        ?float $amountMax = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        return Receivable::query()
            ->with(['project', 'pihakType', 'pihakItem'])
            ->when($project, fn ($query) => $query->where('project_id', $project->id))
            ->when($status, fn ($query) => $this->applyStatusFilter($query, $status))
            ->when($aging, fn ($query) => $this->applyAgingFilter($query, $aging))
            ->when($arCategory, fn ($query) => $this->applyArCategoryFilter($query, $arCategory))
            ->when($poNumber, fn ($query) => $query->whereHas('project', fn ($q) => $q->where('po_number', 'like', "%{$poNumber}%")))
            ->when($dateFrom, fn ($query) => $query->whereDate('tanggal', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('tanggal', '<=', $dateTo))
            ->when($amountMin !== null, fn ($query) => $query->where('nominal', '>=', $amountMin))
            ->when($amountMax !== null, fn ($query) => $query->where('nominal', '<=', $amountMax))
            ->orderByDesc('tanggal')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Apply the AR category filter to the query (based on project status and PO number).
     */
    protected function applyArCategoryFilter($query, string $arCategory)
    {
        if ($arCategory === 'nonproject') {
            return $query->whereNull('project_id');
        }

        return $query->whereHas('project', function ($q) use ($arCategory) {
            match ($arCategory) {
                'billed' => $q->where('status', ProjectStatus::Done)->whereNotNull('po_number'),
                'unbilled' => $q->where('status', ProjectStatus::Done)->whereNull('po_number'),
                'inprogress' => $q->where('status', '!=', ProjectStatus::Done),
                default => $q,
            };
        });
    }

    /**
     * Apply the aging bucket filter to the query (based on due date).
     *
     * Buckets: current (not due yet), 1_30, 31_60, 61_90, over_90.
     */
    protected function applyAgingFilter($query, string $aging)
    {
        $today = now()->startOfDay();

        return match ($aging) {
            'current' => $query->where(fn ($q) => $q->whereNull('jatuh_tempo')->orWhereDate('jatuh_tempo', '>=', $today)),
            '1_30' => $query->whereDate('jatuh_tempo', '>=', $today->copy()->subDays(30))->whereDate('jatuh_tempo', '<', $today),
            '31_60' => $query->whereDate('jatuh_tempo', '<', $today->copy()->subDays(30))->whereDate('jatuh_tempo', '>=', $today->copy()->subDays(60)),
            '61_90' => $query->whereDate('jatuh_tempo', '<', $today->copy()->subDays(60))->whereDate('jatuh_tempo', '>=', $today->copy()->subDays(90)),
            'over_90' => $query->whereDate('jatuh_tempo', '<', $today->copy()->subDays(90)),
            default => $query,
        };
    }

    /**
     * Auto-create a receivable for a completed project (idempotent).
     * Uses updateOrCreate withTrashed to handle project status changes (Done -> Revisi -> Done).
     * Also handles soft-deleted receivables by restoring them.
     */
    public function createForProject(Project $project): ?Receivable
    {
        if (! $project->status->isDone()) {
            return null;
        }

        // First check if there's a soft-deleted receivable for this project
        $trashedReceivable = Receivable::onlyTrashed()->where('project_id', $project->id)->first();

        if ($trashedReceivable) {
            return DB::transaction(function () use ($trashedReceivable, $project): Receivable {
                $payments = Payment::onlyTrashed()
                    ->where('receivable_id', $trashedReceivable->id)
                    ->whereIn('status', [SettlementStatus::Active, SettlementStatus::PendingCancel])
                    ->get();
                $restoredPaidAmount = (float) $trashedReceivable->nominal_dibayar
                    + (float) $payments->sum(fn (Payment $payment): float => $payment->applied_amount);

                if ((float) $project->nilai_total < $restoredPaidAmount) {
                    throw ValidationException::withMessages([
                        'harga_satuan' => 'Nilai kontrak tidak boleh lebih kecil dari pembayaran AR yang sudah tercatat. Sesuaikan nilai kontrak atau riwayat pembayaran terlebih dahulu.',
                    ]);
                }

                $trashedReceivable->restore();
                $trashedReceivable->update([
                    'nominal' => $project->nilai_total,
                    'nominal_dibayar' => $restoredPaidAmount,
                    'keterangan' => 'Receivable from contract '.$project->kode,
                    'pihak_type_id' => $project->customer_type_id ?? null,
                    'pihak_item_id' => $project->customer_item_id ?? null,
                    'akun_id' => $trashedReceivable->akun_id,
                ]);

                foreach ($payments as $payment) {
                    Cashflow::onlyTrashed()->where('payment_id', $payment->id)->restore();
                    $payment->restore();
                }

                return $trashedReceivable->refresh();
            });
        }

        $receivable = Receivable::query()->where('project_id', $project->id)->first();

        if ($receivable !== null) {
            $revisedNominal = (float) $project->nilai_total;

            if ($revisedNominal < (float) $receivable->nominal_dibayar) {
                throw ValidationException::withMessages([
                    'harga_satuan' => 'Nilai kontrak revisi tidak boleh lebih kecil dari pembayaran AR yang sudah tercatat. Selesaikan selisih pembayaran terlebih dahulu.',
                ]);
            }

            $receivable->update([
                'nominal' => $revisedNominal,
                'keterangan' => 'Receivable from contract '.$project->kode,
                'pihak_type_id' => $project->customer_type_id ?? null,
                'pihak_item_id' => $project->customer_item_id ?? null,
            ]);

            return $receivable->refresh();
        }

        $receivable = Receivable::create([
            'project_id' => $project->id,
            'tanggal' => now()->toDateString(),
            'nomor_invoice' => $this->generateInvoiceNumber($project),
            'jatuh_tempo' => null,
            'nominal' => $project->nilai_total,
            'nominal_dibayar' => 0,
            'keterangan' => 'Receivable from contract '.$project->kode,
            'pihak_type_id' => $project->customer_type_id ?? null,
            'pihak_item_id' => $project->customer_item_id ?? null,
            'akun_id' => $this->getDefaultIncomeAccountId(),
        ]);

        // Create linked Cashflow for the new Receivable (Cash In / Pendapatan)
        $this->createLinkedCashflow($receivable);

        return $receivable;
    }

    /**
     * Generate a unique invoice number for the project.
     *
     * Uses NumberSequence for atomic, race-safe sequence generation
     * (DB transaction + increment — safe under concurrent requests).
     */
    private function generateInvoiceNumber(Project $project): string
    {
        $year = now()->format('Y');
        $sequence = NumberSequence::next('receivable_invoice', $year);

        return sprintf('INV-%s-%04d', $year, $sequence);
    }

    private function getDefaultIncomeAccountId(): ?int
    {
        return Akun::where('jenis_akun', JenisAkun::Pendapatan)->value('id');
    }

    private function ensureIncomeAccount(?int $akunId): void
    {
        if ($akunId === null) {
            return;
        }

        $akun = Akun::query()->find($akunId);
        if ($akun === null || $akun->jenis_akun !== JenisAkun::Pendapatan) {
            throw ValidationException::withMessages(['akun_id' => 'Akun untuk receivable harus bertipe pendapatan.']);
        }
    }

    /**
     * Apply the computed status filter to the query.
     */
    protected function applyStatusFilter($query, string $status)
    {
        return match ($status) {
            'belum_dibayar' => $query->where('nominal_dibayar', 0),
            'lunas' => $query->whereColumn('nominal_dibayar', '>=', 'nominal'),
            'sebagian' => $query->where('nominal_dibayar', '>', 0)->whereColumn('nominal_dibayar', '<', 'nominal'),
            default => $query,
        };
    }

    /**
     * Get AR summary grouped by project category with totals.
     *
     * @return array<string, array{nominal: float, paid: float, outstanding: float, count: int}>
     */
    public function getArSummary(
        ?string $arCategory = null,
        ?string $poNumber = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?float $amountMin = null,
        ?float $amountMax = null,
        ?int $projectId = null,
        ?string $status = null,
        ?string $aging = null
    ): array {
        $categories = ['billed', 'unbilled', 'inprogress', 'nonproject'];

        $summary = [];
        $grandTotal = ['nominal' => 0.0, 'paid' => 0.0, 'outstanding' => 0.0, 'count' => 0];

        foreach ($categories as $category) {
            if ($arCategory && $arCategory !== $category) {
                $summary[$category] = ['nominal' => 0.0, 'paid' => 0.0, 'outstanding' => 0.0, 'count' => 0];

                continue;
            }

            $query = Receivable::query()
                ->when($projectId !== null, fn ($q) => $q->where('project_id', $projectId))
                ->when($status, fn ($q) => $this->applyStatusFilter($q, $status))
                ->when($aging, fn ($q) => $this->applyAgingFilter($q, $aging));
            $query = $this->applyArCategoryFilter($query, $category);

            // Apply same filters as paginate
            if ($poNumber) {
                $query->whereHas('project', fn ($q) => $q->where('po_number', 'like', "%{$poNumber}%"));
            }
            if ($dateFrom) {
                $query->whereDate('tanggal', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('tanggal', '<=', $dateTo);
            }
            if ($amountMin !== null) {
                $query->where('nominal', '>=', $amountMin);
            }
            if ($amountMax !== null) {
                $query->where('nominal', '<=', $amountMax);
            }

            $aggregates = $query->selectRaw(
                'COALESCE(SUM(nominal), 0) as total_nominal,
                 COALESCE(SUM(nominal_dibayar), 0) as total_paid,
                 COALESCE(SUM(nominal - nominal_dibayar), 0) as total_outstanding,
                 COUNT(*) as total_count'
            )->first();

            $summary[$category] = [
                'nominal' => (float) $aggregates->total_nominal,
                'paid' => (float) $aggregates->total_paid,
                'outstanding' => (float) $aggregates->total_outstanding,
                'count' => (int) $aggregates->total_count,
            ];

            $grandTotal['nominal'] += $summary[$category]['nominal'];
            $grandTotal['paid'] += $summary[$category]['paid'];
            $grandTotal['outstanding'] += $summary[$category]['outstanding'];
            $grandTotal['count'] += $summary[$category]['count'];
        }

        $summary['grand_total'] = $grandTotal;

        return $summary;
    }

                /**
                 * Create a linked Cashflow entry for a Receivable (Cash In / Pendapatan).
                 * Uses the first active Cash Account as default.
                 */
                private function createLinkedCashflow(Receivable $receivable): void
                {
                    $cashAccount = CashAccount::where('status', 'active')->first();

                    if (! $cashAccount) {
                        return;
                    }

                    Cashflow::create([
                        'tanggal'         => $receivable->tanggal,
                        'jenis'           => \App\Enums\CashflowJenis::Masuk,
                        'sumber'          => 'pendapatan',
                        'cash_account_id' => $cashAccount->id,
                        'akun_id'         => $receivable->akun_id,
                        'project_id'      => $receivable->project_id,
                        'pihak_type_id'   => $receivable->pihak_type_id,
                        'pihak_item_id'   => $receivable->pihak_item_id,
                        'receivable_id'   => $receivable->id,
                        'nominal'         => $receivable->nominal,
                        'keterangan'      => 'AR Project: '.$receivable->nomor_invoice,
                        'status'          => \App\Enums\KasStatus::Posted,
                        'created_by'      => auth()->id() ?? 1,
                        'posted_by'       => auth()->id() ?? 1,
                        'posted_at'       => now(),
                    ]);
                }
            }
