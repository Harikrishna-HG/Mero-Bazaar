<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case Pending = 'pending';
    case Initiated = 'initiated';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Initiated => 'Initiated',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending, self::Initiated => 'bg-amber-100 text-amber-800 ring-amber-200',
            self::Paid => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            self::Failed => 'bg-rose-100 text-rose-800 ring-rose-200',
            self::Cancelled => 'bg-slate-200 text-slate-800 ring-slate-300',
            self::Refunded => 'bg-orange-100 text-orange-800 ring-orange-200',
        };
    }
}
