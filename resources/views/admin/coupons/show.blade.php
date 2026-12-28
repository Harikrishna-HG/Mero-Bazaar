<x-admin-layout :title="'Coupon '.$coupon->code">
    <x-admin.panel><x-admin.details :items="['Name' => $coupon->name, 'Discount' => $coupon->isPercentage() ? $coupon->value.'%' : money($coupon->value), 'Minimum order' => money($coupon->min_order_amount), 'Maximum discount' => $coupon->max_discount_amount ? money($coupon->max_discount_amount) : null, 'Used' => $coupon->used_count.($coupon->usage_limit ? ' of '.$coupon->usage_limit : ''), 'Per customer' => (string) $coupon->per_user_limit, 'Starts' => $coupon->starts_at?->format('d M Y, h:i A'), 'Ends' => $coupon->expires_at?->format('d M Y, h:i A'), 'Description' => $coupon->description]" /><a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn-outline btn-sm">Edit</a></x-admin.panel>
    <h2 class="mb-3 mt-6 font-bold">Usage history</h2>
    <x-admin.table :headers="['Order', 'Customer', 'Discount', 'Date']" :rows="$usages" empty="Not used yet">
        @foreach ($usages as $usage)<tr><td class="table-td"><a href="{{ route('admin.orders.show', $usage->order_id) }}" class="font-medium text-brand-700 hover:underline">{{ $usage->order?->order_number }}</a></td><td class="table-td">{{ $usage->user?->name }}</td><td class="table-td">{{ money($usage->discount_amount) }}</td><td class="table-td">{{ $usage->created_at->format('d M Y') }}</td></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
