<?php

namespace App\Services;

use App\Models\Order;
use App\Support\SimplePdf;
use Illuminate\Http\Response;

class InvoiceService
{
    public function download(Order $order): Response
    {
        return response($this->build($order)->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-'.$order->order_number.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function build(Order $order): SimplePdf
    {
        $order->loadMissing('items');
        $pdf = SimplePdf::make('Invoice '.$order->order_number)
            ->heading((string) setting('store_name', 'Mero Bazaar'))
            ->paragraph(setting('store_address', 'Kathmandu, Nepal').' | '.setting('store_phone', '').' | '.setting('store_email', ''))
            ->divider()
            ->subheading('Invoice')
            ->keyValue('Order number', $order->order_number)
            ->keyValue('Order date', $order->created_at->format('d M Y'))
            ->keyValue('Order status', $order->statusLabel())
            ->keyValue('Payment', strtoupper((string) $order->payment_method).' - '.$order->paymentStatusLabel())
            ->subheading('Deliver to')
            ->text($order->customer_name.', '.$order->customer_phone)
            ->text($order->addressSummary())
            ->spacer(10)
            ->table(['Item', 'Qty', 'Unit price', 'Total'], $order->items->map(fn ($item): array => [
                $item->product_name.($item->variant_name ? ' ('.$item->variant_name.')' : ''),
                (string) $item->quantity,
                money($item->unit_price),
                money($item->total_price),
            ])->all())
            ->spacer(6)
            ->text('Subtotal: '.money($order->subtotal), 10, false, 'right');

        if ($order->discount_amount > 0) {
            $pdf->text('Discount: -'.money($order->discount_amount), 10, false, 'right');
        }
        if ($order->tax_amount > 0) {
            $pdf->text('VAT: '.money($order->tax_amount), 10, false, 'right');
        }

        return $pdf
            ->text('Delivery: '.money($order->shipping_amount), 10, false, 'right')
            ->text('Total: '.money($order->total_amount), 13, true, 'right')
            ->spacer(12)
            ->paragraph('This is a computer-generated invoice. All amounts are in Nepalese Rupees (NPR).');
    }
}
