<x-layout title="Order {{ $order->order_number }}">
<x-page-heading title="Order details" eyebrow="{{ $order->order_number }}"/>
<section class="shell section section-topless">
    @if(session('success'))
        <div class="notice" style="margin-bottom: 1.5rem; background: #ecfdf5; color: #065f46; padding: 0.75rem 1rem; border-radius: 6px;">{{ session('success') }}</div>
    @endif

    <div style="background: var(--color-surface, #fff); padding: 2.5rem; border-radius: 12px; border: 1px solid var(--color-border, #e2e8f0); max-width: 800px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; border-bottom: 1px solid var(--color-border, #e2e8f0); padding-bottom: 1.5rem;">
            <div>
                <h2>Order #{{ $order->order_number }}</h2>
                <p class="muted" style="margin: 0.25rem 0 0 0;">Placed on {{ $order->created_at->format('d M Y, H:i') }}</p>
            </div>
            <div style="text-align: right;">
                <span style="display: inline-block; font-size: 0.75rem; padding: 0.375rem 0.75rem; border-radius: 4px; background: #e0f2fe; color: #0369a1; text-transform: uppercase; font-weight: 600; margin-bottom: 0.5rem;">{{ $order->status }}</span>
                <div style="font-size: 0.875rem; color: var(--color-muted, #64748b);">Payment: <strong style="text-transform: uppercase;">{{ $order->payment_method }}</strong> ({{ $order->payment_status }})</div>
            </div>
        </div>

        @if($order->shipments->isNotEmpty())
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 1.25rem; border-radius: 8px; margin-bottom: 2rem;">
                <h3 style="color: #166534; margin-bottom: 0.5rem; font-size: 1.05rem;">Shipment & Tracking Information</h3>
                @foreach($order->shipments as $shipment)
                    <p style="margin: 0 0 0.25rem 0; color: #15803d;">Courier: <strong>{{ $shipment->courier_name }}</strong></p>
                    <p style="margin: 0 0 0.25rem 0; color: #15803d;">Tracking Number: <strong>{{ $shipment->tracking_number }}</strong></p>
                    @if($shipment->tracking_url)
                        <p style="margin: 0 0 0.25rem 0;"><a href="{{ $shipment->tracking_url }}" target="_blank" class="text-link" style="color: #16a34a;">Track shipment package &rarr;</a></p>
                    @endif
                    <p style="margin: 0; font-size: 0.85rem; color: #65a30d;">Dispatched at: {{ $shipment->dispatched_at?->format('d M Y, H:i') ?? 'N/A' }}</p>
                @endforeach
            </div>
        @endif

        @if($order->statusHistories->isNotEmpty())
            <div style="margin-bottom: 2rem;">
                <h3 style="margin-bottom: 0.75rem; font-size: 1.1rem;">Order Status Timeline</h3>
                <ul style="list-style: none; padding: 0; margin: 0; border-left: 2px solid var(--color-border, #e2e8f0); padding-left: 1rem;">
                    @foreach($order->statusHistories as $history)
                        <li style="margin-bottom: 1rem; position: relative;">
                            <div style="font-size: 0.85rem; color: var(--color-muted, #64748b);">{{ $history->created_at->format('d M Y, H:i') }}</div>
                            <div style="font-weight: 600; text-transform: uppercase; font-size: 0.9rem; color: var(--color-primary, #173e2c);">{{ $history->from_status ?? 'created' }} &rarr; {{ $history->to_status }}</div>
                            @if($history->notes)<div style="font-size: 0.875rem; color: var(--color-muted, #64748b);">{{ $history->notes }}</div>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div style="margin-bottom: 2rem;">
            <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Items ordered</h3>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--color-border, #e2e8f0); text-align: left; font-size: 0.875rem; color: var(--color-muted, #64748b);">
                        <th style="padding-bottom: 0.75rem;">Product</th>
                        <th style="padding-bottom: 0.75rem;">Unit Price</th>
                        <th style="padding-bottom: 0.75rem;">Qty</th>
                        <th style="padding-bottom: 0.75rem; text-align: right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr style="border-bottom: 1px solid var(--color-border, #e2e8f0);">
                            <td style="padding: 1rem 0;">
                                <div style="font-weight: 600;">{{ $item->product_name }}</div>
                                <div style="font-size: 0.875rem; color: var(--color-muted, #64748b);">{{ $item->variant_name }} — SKU: {{ $item->sku }}</div>
                            </td>
                            <td style="padding: 1rem 0;">INR {{ number_format($item->unit_price_minor / 100, 2) }}</td>
                            <td style="padding: 1rem 0;">{{ $item->quantity }}</td>
                            <td style="padding: 1rem 0; text-align: right; font-weight: 600;">INR {{ number_format($item->subtotal_minor / 100, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem; border-top: 1px solid var(--color-border, #e2e8f0); padding-top: 1.5rem;">
            <div>
                <h3 style="margin-bottom: 0.5rem; font-size: 1.1rem;">Shipping address</h3>
                @php $addr = $order->shipping_address; @endphp
                <p style="margin: 0 0 0.25rem 0; font-weight: 500;">{{ $addr['recipient_name'] ?? '' }}</p>
                <p style="margin: 0 0 0.25rem 0; font-size: 0.875rem; color: var(--color-muted, #64748b);">{{ $addr['address_line_1'] ?? '' }} @if(!empty($addr['address_line_2'])), {{ $addr['address_line_2'] }}@endif</p>
                <p style="margin: 0 0 0.25rem 0; font-size: 0.875rem; color: var(--color-muted, #64748b);">{{ $addr['city'] ?? '' }}, {{ $addr['state'] ?? '' }} — <strong>{{ $addr['pin_code'] ?? '' }}</strong></p>
                <p style="margin: 0; font-size: 0.875rem; color: var(--color-muted, #64748b);">Phone: {{ $addr['phone'] ?? '' }}</p>
            </div>

            <div style="background: var(--color-surface, #f8f7f0); padding: 1.5rem; border-radius: 8px;">
                <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Price breakdown</h3>
                <dl style="display: grid; gap: 0.5rem; font-size: 0.95rem;">
                    <div style="display: flex; justify-content: space-between;"><dt>Subtotal</dt><dd>INR {{ number_format($order->subtotal_minor / 100, 2) }}</dd></div>
                    <div style="display: flex; justify-content: space-between;"><dt>Shipping</dt><dd>INR {{ number_format($order->shipping_amount_minor / 100, 2) }}</dd></div>
                    @if($order->discount_amount_minor > 0)
                        <div style="display: flex; justify-content: space-between; color: #059669;"><dt>Discount</dt><dd>-INR {{ number_format($order->discount_amount_minor / 100, 2) }}</dd></div>
                    @endif
                    <hr style="margin: 0.5rem 0; border: none; border-top: 1px solid var(--color-border, #e2e8f0);">
                    <div style="display: flex; justify-content: space-between; font-weight: 600; font-size: 1.1rem;"><dt>Total</dt><dd>INR {{ number_format($order->total_amount_minor / 100, 2) }}</dd></div>
                </dl>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--color-border, #e2e8f0); padding-top: 1.5rem;">
            <a href="{{ route('account') }}" class="text-link">Back to account overview <x-icon name="arrow-right" /></a>
            <button onclick="window.print();" class="button button-outline" style="font-size: 0.875rem;">Print Invoice / Receipt</button>
        </div>
    </div>
</section>
</x-layout>
