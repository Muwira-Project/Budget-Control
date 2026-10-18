<?php

namespace App\Livewire\Payables;

use App\Http\Requests\Payment\StorePaymentRequest;
use App\Enums\PaymentAdjustmentType;
use App\Models\Akun;
use App\Models\Payable;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Pay extends Component
{
    public Payable $payable;

    public string $tanggal = '';

    public string $nominal = '';

    public array $adjustments = [];

    public ?string $keterangan = null;

    /**
     * Load the payable being paid.
     */
    public function mount(Payable $payable): void
    {
        $this->payable = $payable->load(['project', 'pihakType', 'pihakItem']);
        $this->tanggal = now()->format('Y-m-d');
    }

    /**
     * Record the payment against the payable.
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
            if ($this->payable->sisa <= 0) {
                $validator->errors()->add('nominal', 'This payable is already paid.');
            }
        });

        $validated = $validator->validate();

        $service->createForPayable($this->payable, $validated);

        session()->flash('status', 'Payable payment recorded successfully.');

        $this->redirectRoute('payables.index', navigate: true);
    }

    /**
     * Render the payable payment page.
     */
    public function render()
    {
        return view('livewire.payables.pay');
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
