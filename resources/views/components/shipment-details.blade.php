@props(['shipment' => null])

@if ($shipment)
    <dl {{ $attributes->class('grid grid-cols-2 gap-3 text-sm') }}>
        <div><dt class="text-xs text-slate-500">Shipment status</dt><dd class="font-medium">{{ $shipment->statusLabel() }}</dd></div>
        <div><dt class="text-xs text-slate-500">Courier</dt><dd class="font-medium">{{ $shipment->carrier ?: 'Not assigned' }}</dd></div>
        <div><dt class="text-xs text-slate-500">Tracking reference</dt><dd class="font-medium">{{ $shipment->tracking_number ?: 'Not available' }}</dd></div>
        <div><dt class="text-xs text-slate-500">{{ $shipment->delivered_at ? 'Delivered on' : 'Expected by' }}</dt><dd class="font-medium">{{ ($shipment->delivered_at ?? $shipment->estimated_delivery_at)?->format('d M Y') ?? 'To be confirmed' }}</dd></div>
    </dl>
@endif
