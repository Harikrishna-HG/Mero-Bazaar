<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Payment Pending',
            self::Paid => 'Paid',
            self::PartiallyRefunded => 'Partially Refunded',
            self::Failed => 'Payment Failed',
            self::Refunded => 'Refunded',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 ring-amber-200',
            self::Paid => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            self::PartiallyRefunded => 'bg-orange-100 text-orange-800 ring-orange-200',
            self::Failed => 'bg-rose-100 text-rose-800 ring-rose-200',
            self::Refunded => 'bg-slate-200 text-slate-800 ring-slate-300',
        };
    }
}
