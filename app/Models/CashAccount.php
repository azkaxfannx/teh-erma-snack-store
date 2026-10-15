<?php

namespace App\Models;

use App\Enums\CashAccountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'account_number', 'opening_balance', 'is_active'])]
class CashAccount extends Model
{
    protected function casts(): array
    {
        return ['type' => CashAccountType::class, 'opening_balance' => 'integer', 'is_active' => 'boolean'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    /** Saldo = saldo awal + masuk - keluar - transfer keluar + transfer masuk dari akun lain. */
    public function balance(): int
    {
        $in = (int) $this->transactions()->where('type', 'in')->sum('amount');
        $out = (int) $this->transactions()->whereIn('type', ['out', 'transfer'])->sum('amount');
        $transferIn = (int) CashTransaction::query()
            ->where('type', 'transfer')
            ->where('counter_account_id', $this->id)
            ->sum('amount');

        return (int) $this->opening_balance + $in - $out + $transferIn;
    }
}
