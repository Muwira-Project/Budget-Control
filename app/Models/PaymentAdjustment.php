<?php

namespace App\Models;

use App\Enums\PaymentAdjustmentType;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['payment_id', 'jenis', 'nominal', 'akun_id', 'keterangan'])]
class PaymentAdjustment extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return [
            'jenis' => PaymentAdjustmentType::class,
            'nominal' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class);
    }

    protected function activityLabel(): string
    {
        return 'Payment adjustment #'.$this->id;
    }
}
