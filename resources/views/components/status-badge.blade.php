@props(['status' => '', 'label' => null, 'class' => null])

@php
    $value = is_object($status) && isset($status->value) ? (string) $status->value : (string) $status;
    $colors = [
        'pending' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'initiated' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'confirmed' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'processing' => 'bg-indigo-100 text-indigo-800 ring-indigo-200',
        'shipped' => 'bg-sky-100 text-sky-800 ring-sky-200',
        'delivered' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'completed' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'paid' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'published' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'approved' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'active' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
        'requested' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'partially_refunded' => 'bg-orange-100 text-orange-800 ring-orange-200',
        'received' => 'bg-teal-100 text-teal-800 ring-teal-200',
        'replied' => 'bg-blue-100 text-blue-800 ring-blue-200',
        'cancelled' => 'bg-rose-100 text-rose-800 ring-rose-200',
        'canceled' => 'bg-rose-100 text-rose-800 ring-rose-200',
        'failed' => 'bg-rose-100 text-rose-800 ring-rose-200',
        'rejected' => 'bg-rose-100 text-rose-800 ring-rose-200',
        'refunded' => 'bg-slate-200 text-slate-800 ring-slate-300',
        'returned' => 'bg-slate-200 text-slate-800 ring-slate-300',
        'draft' => 'bg-slate-200 text-slate-800 ring-slate-300',
        'archived' => 'bg-slate-200 text-slate-800 ring-slate-300',
        'inactive' => 'bg-slate-200 text-slate-800 ring-slate-300',
    ];
    $badgeClass = $class ?: ($colors[strtolower($value)] ?? 'bg-slate-100 text-slate-700 ring-slate-200');
    $text = $label ?? ucfirst(str_replace('_', ' ', $value));
@endphp

<span {{ $attributes->merge(['class' => 'badge ring-1 ring-inset '.$badgeClass]) }}>{{ $text }}</span>
