<x-layout title="Your bag">
<x-page-heading title="Your bag" eyebrow="SELECTED SEEDS"/>
<section class="shell section section-topless">
    @if(session('success'))
        <div class="notice" style="margin-bottom: 1.5rem; background: #ecfdf5; color: #065f46; padding: 0.75rem 1rem; border-radius: 6px;">{{ session('success') }}</div>
    @endif
    @if($errors->has('cart'))
        <div class="notice" style="margin-bottom: 1.5rem; background: #fef2f2; color: #b91c1c; padding: 0.75rem 1rem; border-radius: 6px;">{{ $errors->first('cart') }}</div>
    @endif

    @if($cart->items->isEmpty())
        <x-empty-state title="Your bag is empty." text="Explore our verified collection of seeds and select your preferred packet sizes." icon="shopping-bag">
            <a href="{{ route('shop') }}" class="button">Explore seeds <x-icon name="arrow-right" /></a>
        </x-empty-state>
    @else
        <div class="cart-layout" style="display: grid; grid-template-columns: 1fr 380px; gap: 2.5rem; align-items: start;">
            <div class="cart-items-list">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--color-border, #e2e8f0); text-align: left; font-size: 0.875rem; color: var(--color-muted, #64748b);">
                            <th style="padding-bottom: 0.75rem;">Product</th>
                            <th style="padding-bottom: 0.75rem;">Price</th>
                            <th style="padding-bottom: 0.75rem;">Quantity</th>
                            <th style="padding-bottom: 0.75rem; text-align: right;">Subtotal</th>
                            <th style="padding-bottom: 0.75rem;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cart->items as $item)
                            @php
                                $variant = $item->variant;
                                $product = $variant?->product;
                                $price = $variant?->price_minor ?? 0;
                                $itemSubtotal = $price * $item->quantity;
                            @endphp
                            <tr style="border-bottom: 1px solid var(--color-border, #e2e8f0);">
                                <td style="padding: 1.25rem 0; display: flex; gap: 1rem; align-items: center;">
                                    @if($product?->image)
                                        <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px;">
                                    @endif
                                    <div>
                                        <div style="font-weight: 600;"><a href="{{ route('products.show', $product?->slug ?? '#') }}" class="text-link">{{ $product?->name }}</a></div>
                                        <div style="font-size: 0.875rem; color: var(--color-muted, #64748b);">{{ $variant?->name }} — {{ $variant?->weight }}</div>
                                    </div>
                                </td>
                                <td style="padding: 1.25rem 0;">INR {{ number_format($price / 100, 2) }}</td>
                                <td style="padding: 1.25rem 0;">
                                    <form action="{{ route('cart.update') }}" method="POST" style="display: flex; gap: 0.5rem; align-items: center;">
                                        @csrf
                                        <input type="hidden" name="cart_item_id" value="{{ $item->id }}">
                                        <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="99" style="width: 60px; padding: 0.375rem; border: 1px solid var(--color-border, #ccc); border-radius: 4px;" onchange="this.form.submit()">
                                    </form>
                                </td>
                                <td style="padding: 1.25rem 0; text-align: right; font-weight: 600;">INR {{ number_format($itemSubtotal / 100, 2) }}</td>
                                <td style="padding: 1.25rem 0; text-align: right;">
                                    <form action="{{ route('cart.remove') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="cart_item_id" value="{{ $item->id }}">
                                        <button type="submit" style="background: none; border: none; color: #b91c1c; cursor: pointer; font-size: 0.875rem;">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <aside class="order-summary" style="background: var(--color-surface, #f8f7f0); padding: 2rem; border-radius: 12px; border: 1px solid var(--color-border, #e2e8f0);">
                <h2>Bag summary</h2>
                <hr style="margin: 1rem 0; border: none; border-top: 1px solid var(--color-border, #e2e8f0);">
                <dl class="product-facts" style="display: grid; gap: 0.75rem; margin-bottom: 1.5rem;">
                    <div style="display: flex; justify-content: space-between;"><dt>Subtotal</dt><dd style="font-weight: 600;">INR {{ number_format($subtotal / 100, 2) }}</dd></div>
                    <div style="display: flex; justify-content: space-between;"><dt>Shipping</dt><dd>Calculated at checkout</dd></div>
                </dl>
                <a href="{{ route('checkout') }}" class="button button-full" style="display: block; text-align: center; text-decoration: none; margin-bottom: 1rem;">Proceed to checkout <x-icon name="arrow-right" /></a>
                <a href="{{ route('shop') }}" class="text-link" style="display: block; text-align: center;">Continue shopping <x-icon name="arrow-right" /></a>
            </aside>
        </div>
    @endif
</section>
</x-layout>
