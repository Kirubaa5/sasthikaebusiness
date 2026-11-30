<x-layout title="Secure Checkout">
<x-page-heading title="Secure checkout" eyebrow="COMPLETE YOUR ORDER"/>
<section class="shell section section-topless checkout-layout" style="display: grid; grid-template-columns: 1fr 420px; gap: 3rem; align-items: start;">
    <div>
        @if($errors->any())
            <div class="notice" style="margin-bottom: 1.5rem; background: #fef2f2; color: #b91c1c; padding: 0.75rem 1rem; border-radius: 6px;">
                <ul style="margin: 0; padding-left: 1rem;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if(session('success'))
            <div class="notice" style="margin-bottom: 1.5rem; background: #ecfdf5; color: #065f46; padding: 0.75rem 1rem; border-radius: 6px;">{{ session('success') }}</div>
        @endif

        <form action="{{ route('checkout.order.place') }}" method="POST" class="form-stack" id="checkout-form">
            @csrf
            <h2>Delivery address</h2>
            <p class="muted">Provide your Indian delivery address and verified contact details.</p>

            @if($addresses->isNotEmpty())
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Select from saved addresses</label>
                    <select id="saved-address-select" onchange="fillAddress(this)" style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                        <option value="">— Enter a new address —</option>
                        @foreach($addresses as $addr)
                            <option value="{{ json_encode($addr) }}" @selected($defaultAddress?->id === $addr->id)>
                                {{ $addr->label }} — {{ $addr->recipient_name }}, {{ $addr->address_line_1 }}, {{ $addr->city }} ({{ $addr->pin_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label for="recipient_name" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">Recipient name</label>
                    <input type="text" id="recipient_name" name="recipient_name" value="{{ old('recipient_name', $defaultAddress?->recipient_name ?? $user->name) }}" required style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="phone" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">Phone number</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $defaultAddress?->phone ?? $user->phone) }}" required style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div style="grid-column: span 2;">
                    <label for="address_line_1" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">Street address</label>
                    <input type="text" id="address_line_1" name="address_line_1" value="{{ old('address_line_1', $defaultAddress?->address_line_1) }}" required style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div style="grid-column: span 2;">
                    <label for="address_line_2" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">Apartment, suite, unit (optional)</label>
                    <input type="text" id="address_line_2" name="address_line_2" value="{{ old('address_line_2', $defaultAddress?->address_line_2) }}" style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="city" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">City</label>
                    <input type="text" id="city" name="city" value="{{ old('city', $defaultAddress?->city) }}" required style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="state" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">State</label>
                    <input type="text" id="state" name="state" value="{{ old('state', $defaultAddress?->state ?? 'Tamil Nadu') }}" required style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="pin_code" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">PIN code (6 digits)</label>
                    <input type="text" id="pin_code" name="pin_code" value="{{ old('pin_code', $defaultAddress?->pin_code) }}" maxlength="6" placeholder="638001" required style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
            </div>

            <hr style="margin: 2rem 0; border: none; border-top: 1px solid var(--color-border, #e2e8f0);">

            <h2>Payment method</h2>
            <div style="display: grid; gap: 1rem; margin-top: 1rem;">
                <label style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem; border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; cursor: pointer;">
                    <input type="radio" name="payment_method" value="online" checked style="width: 18px; height: 18px;">
                    <div>
                        <strong>Online Payment (Test Gateway)</strong>
                        <p class="muted" style="margin: 0; font-size: 0.875rem;">Simulated secure test payment for verification.</p>
                    </div>
                </label>
                <label style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem; border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; cursor: pointer;">
                    <input type="radio" name="payment_method" value="cod" @checked(old('payment_method') === 'cod') style="width: 18px; height: 18px;">
                    <div>
                        <strong>Cash on Delivery (COD)</strong>
                        <p class="muted" style="margin: 0; font-size: 0.875rem;">Pay when your order arrives at your address.</p>
                    </div>
                </label>
            </div>

            <hr style="margin: 2rem 0; border: none; border-top: 1px solid var(--color-border, #e2e8f0);">

            <div style="display: flex; align-items: flex-start; gap: 0.75rem; margin-bottom: 1.5rem;">
                <input type="checkbox" id="accepted_terms" name="accepted_terms" value="1" required style="width: 18px; height: 18px; margin-top: 0.2rem;">
                <label for="accepted_terms" style="font-size: 0.9rem;">I agree to the <a href="{{ route('policies.show', 'terms') }}" target="_blank" class="text-link">Terms & Conditions</a> and <a href="{{ route('policies.show', 'privacy') }}" target="_blank" class="text-link">Privacy Policy</a>.</label>
            </div>

            <button type="submit" class="button button-full" style="padding: 1rem; font-size: 1.05rem;">Place order now <x-icon name="arrow-right" /></button>
        </form>
    </div>

    <aside class="order-summary" style="background: var(--color-surface, #f8f7f0); padding: 2rem; border-radius: 12px; border: 1px solid var(--color-border, #e2e8f0);">
        <h2>Order summary</h2>
        <p class="muted" style="margin-bottom: 1rem;">{{ $cart->items->sum('quantity') }} items in bag</p>

        <div style="display: grid; gap: 1rem; margin-bottom: 1.5rem; max-height: 250px; overflow-y: auto;">
            @foreach($cart->items as $item)
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem;">
                    <div>
                        <div style="font-weight: 500;">{{ $item->variant?->product?->name }}</div>
                        <div style="font-size: 0.8rem; color: var(--color-muted, #64748b);">{{ $item->variant?->name }} × {{ $item->quantity }}</div>
                    </div>
                    <div style="font-weight: 600;">INR {{ number_format((($item->variant?->price_minor ?? 0) * $item->quantity) / 100, 2) }}</div>
                </div>
            @endforeach
        </div>

        <!-- Coupon form -->
        <div style="margin-bottom: 1.5rem; border-top: 1px solid var(--color-border, #e2e8f0); border-bottom: 1px solid var(--color-border, #e2e8f0); padding: 1rem 0;">
            @if($coupon)
                <div style="display: flex; justify-content: space-between; align-items: center; background: #ecfdf5; padding: 0.5rem 0.75rem; border-radius: 6px; font-size: 0.875rem; color: #065f46;">
                    <span>Coupon <strong>{{ $coupon->code }}</strong> applied</span>
                    <form action="{{ route('checkout.coupon.remove') }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" style="background: none; border: none; color: #b91c1c; cursor: pointer; font-weight: 600;">Remove</button>
                    </form>
                </div>
            @else
                <form action="{{ route('checkout.coupon.apply') }}" method="POST" style="display: flex; gap: 0.5rem;">
                    @csrf
                    <input type="text" name="coupon_code" placeholder="Coupon code" required style="flex: 1; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px; font-size: 0.875rem;">
                    <button type="submit" class="button" style="padding: 0.5rem 1rem; font-size: 0.875rem;">Apply</button>
                </form>
            @endif
            @error('coupon')
                <div style="color: #b91c1c; font-size: 0.8rem; margin-top: 0.375rem;">{{ $message }}</div>
            @enderror
        </div>

        <dl class="product-facts" style="display: grid; gap: 0.75rem; margin-bottom: 1.5rem; font-size: 0.95rem;">
            <div style="display: flex; justify-content: space-between;"><dt>Subtotal</dt><dd>INR {{ number_format($subtotal / 100, 2) }}</dd></div>
            <div style="display: flex; justify-content: space-between;"><dt>Shipping ({{ $defaultAddress?->state ?? 'Tamil Nadu' }})</dt><dd>INR {{ number_format($shippingAmount / 100, 2) }}</dd></div>
            @if($discountAmount > 0)
                <div style="display: flex; justify-content: space-between; color: #059669;"><dt>Discount</dt><dd>-INR {{ number_format($discountAmount / 100, 2) }}</dd></div>
            @endif
            <hr style="margin: 0.25rem 0; border: none; border-top: 1px solid var(--color-border, #e2e8f0);">
            <div style="display: flex; justify-content: space-between; font-weight: 600; font-size: 1.1rem;"><dt>Total</dt><dd>INR {{ number_format($total / 100, 2) }}</dd></div>
        </dl>

        <a href="{{ route('cart') }}" class="text-link" style="display: block; text-align: center;">Return to bag <x-icon name="arrow-right" /></a>
    </aside>
</section>

<script>
function fillAddress(select) {
    if (!select.value) return;
    try {
        const addr = JSON.parse(select.value);
        document.getElementById('recipient_name').value = addr.recipient_name || '';
        document.getElementById('phone').value = addr.phone || '';
        document.getElementById('address_line_1').value = addr.address_line_1 || '';
        document.getElementById('address_line_2').value = addr.address_line_2 || '';
        document.getElementById('city').value = addr.city || '';
        document.getElementById('state').value = addr.state || '';
        document.getElementById('pin_code').value = addr.pin_code || '';
    } catch (e) {}
}
</script>
</x-layout>
