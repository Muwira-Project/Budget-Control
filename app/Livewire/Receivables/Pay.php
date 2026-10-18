<?php

namespace App\Livewire\Receivables;

use App\Http\Requests\Payment\StorePaymentRequest;
use App\Enums\PaymentAdjustmentType;
use App\Models\Akun;
use App\Models\Receivable;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Pay extends Component
{
    public Receivable $receivable;

    public string $tanggal = '';

    public string $nominal = '';

    public array $adjustments = [];

    public ?int $akunId = null;

    public ?string $keterangan = null;

    /**
     * Load the receivable being paid.
     */
    public function mount(Receivable $receivable): void
    {
        $this->receivable = $receivable->load(['project', 'akun']);
        $this->tanggal = now()->format('Y-m-d');
        $this->akunId = $receivable->akun_id;
    }

    /**
     * Record the payment against the receivable.
     */
    public function save(PaymentService $service): void
    {
        $validator = Validator::make(
            [
                'tanggal' => $this->tanggal,
                'nominal' => $this->nominal,
                'adjustments' => $this->adjustments,
                'keterangan' => $this->keterangan,
            ],
            (new StorePaymentRequest)->rules(),
        );

        $validator->after(function ($validator): void {
            if ($this->receivable->sisa <= 0) {
                $validator->errors()->add('nominal', 'This receivable is already paid.');
            }

            if ($this->receivable->akun_id === null && $this->akunId === null) {
                $validator->errors()->add('akun_id', 'Pilih Akun COA pendapatan untuk penerimaan AR.');
            }
        });

        $validated = $validator->validate();

        $payment = $service->createForReceivable($this->receivable, $validated + ['akun_id' => $this->akunId]);

        session()->flash('status', 'Pembayaran AR tercatat '.$payment->invoice_status_after.'. Total pelunasan: '.format_idr($payment->applied_amount).'; kas diterima: '.format_idr($payment->nominal).'.');

        $this->redirectRoute('receivables.index', navigate: true);
    }

    /**
     * Render the receivable payment page.
     */
    public function render()
    {
        return view('livewire.receivables.pay');
    }

    public function akuns()
    {
        return Akun::query()->orderBy('kode_akun')->get();
    }

    public function adjustmentTypes(): array
    {
        return PaymentAdjustmentType::cases();
    }

    public function addAdjustment(): void
    {
        $this->adjustments[] = ['jenis' => 'tax', 'nominal' => '', 'akun_id' => '', 'keterangan' => ''];
    }

    public function removeAdjustment(int $index): void
    {
        unset($this->adjustments[$index]);
        $this->adjustments = array_values($this->adjustments);
    }
}
