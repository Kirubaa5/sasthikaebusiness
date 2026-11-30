<x-layout title="Your account">
<x-page-heading title="Your little corner." eyebrow="MY ACCOUNT"/>
<section class="shell section section-topless account-layout" style="display: grid; grid-template-columns: 260px 1fr; gap: 3rem; align-items: start;">
    <nav class="account-nav" aria-label="Account navigation" style="display: flex; flex-direction: column; gap: 0.75rem; background: var(--color-surface, #f8f7f0); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--color-border, #e2e8f0);">
        <a href="#profile" aria-current="page" style="font-weight: 600; color: var(--color-primary, #173e2c); text-decoration: none;">Profile & Details</a>
        <a href="#addresses" style="color: inherit; text-decoration: none;">Delivery Addresses</a>
        <a href="#orders" style="color: inherit; text-decoration: none;">Order History</a>
        <hr style="margin: 0.5rem 0; border: none; border-top: 1px solid var(--color-border, #e2e8f0);">
        <a href="{{ route('logout') }}" style="color: #b91c1c; text-decoration: none;">Sign out</a>
    </nav>

    <div class="account-content" style="display: flex; flex-direction: column; gap: 3rem;">
        @if(session('success'))
            <div class="notice" style="background: #ecfdf5; color: #065f46; padding: 0.75rem 1rem; border-radius: 6px;">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="notice" style="background: #fef2f2; color: #b91c1c; padding: 0.75rem 1rem; border-radius: 6px;">
                <ul style="margin: 0; padding-left: 1rem;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Profile Section -->
        <div id="profile" style="background: var(--color-surface, #fff); padding: 2rem; border-radius: 12px; border: 1px solid var(--color-border, #e2e8f0);">
            <h2>Profile information</h2>
            <p class="muted">Manage your personal details associated with your Google account.</p>
            <form action="{{ route('account.profile.update') }}" method="POST" class="form-stack" style="margin-top: 1.5rem; display: grid; gap: 1rem; max-width: 500px;">
                @csrf
                @method('PUT')
                <div>
                    <label for="name" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">Full name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="email" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">Email address (Google verified)</label>
                    <input type="email" id="email" value="{{ $user->email }}" disabled style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px; background: #f1f5f9; color: #64748b;">
                </div>
                <div>
                    <label for="phone" style="display: block; margin-bottom: 0.375rem; font-weight: 500;">Phone number</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="10-digit mobile number" style="width: 100%; padding: 0.625rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <button type="submit" class="button" style="width: fit-content; margin-top: 0.5rem;">Save changes</button>
            </form>
        </div>

        <!-- Addresses Section -->
        <div id="addresses" style="background: var(--color-surface, #fff); padding: 2rem; border-radius: 12px; border: 1px solid var(--color-border, #e2e8f0);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <div>
                    <h2>Delivery addresses</h2>
                    <p class="muted">Saved Indian delivery addresses for fast checkout.</p>
                </div>
            </div>

            @if($addresses->isEmpty())
                <p class="muted" style="margin-bottom: 1.5rem;">No saved addresses yet. Add one below.</p>
            @else
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                    @foreach($addresses as $addr)
                        <div style="border: 1px solid var(--color-border, #e2e8f0); padding: 1.25rem; border-radius: 8px; position: relative; background: {{ $addr->is_default ? 'var(--color-surface-tint, #f8f7f0)' : '#fff' }};">
                            @if($addr->is_default)
                                <span style="position: absolute; top: 1rem; right: 1rem; font-size: 0.75rem; background: var(--color-primary, #173e2c); color: #fff; padding: 0.125rem 0.5rem; border-radius: 4px;">Default</span>
                            @endif
                            <h4 style="margin-bottom: 0.5rem;">{{ $addr->label }}</h4>
                            <p style="margin: 0 0 0.25rem 0; font-weight: 500;">{{ $addr->recipient_name }}</p>
                            <p style="margin: 0 0 0.25rem 0; font-size: 0.875rem; color: var(--color-muted, #64748b);">{{ $addr->address_line_1 }} @if($addr->address_line_2), {{ $addr->address_line_2 }}@endif</p>
                            <p style="margin: 0 0 0.5rem 0; font-size: 0.875rem; color: var(--color-muted, #64748b);">{{ $addr->city }}, {{ $addr->state }} — <strong>{{ $addr->pin_code }}</strong></p>
                            <p style="margin: 0 0 1rem 0; font-size: 0.875rem; color: var(--color-muted, #64748b);">Phone: {{ $addr->phone }}</p>
                            <form action="{{ route('account.addresses.delete', $addr) }}" method="POST" onsubmit="return confirm('Remove this address?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: none; border: none; color: #b91c1c; cursor: pointer; font-size: 0.875rem; padding: 0;">Remove address</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif

            <h3 style="margin-bottom: 1rem; font-size: 1.1rem;">Add new address</h3>
            <form action="{{ route('account.addresses.store') }}" method="POST" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; max-width: 600px;">
                @csrf
                <div>
                    <label for="label" style="display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500;">Label (e.g. Home, Office)</label>
                    <input type="text" id="label" name="label" value="{{ old('label', 'Home') }}" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="recipient_name" style="display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500;">Recipient name</label>
                    <input type="text" id="recipient_name" name="recipient_name" value="{{ old('recipient_name', $user->name) }}" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div style="grid-column: span 2;">
                    <label for="address_line_1" style="display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500;">Street address line 1</label>
                    <input type="text" id="address_line_1" name="address_line_1" value="{{ old('address_line_1') }}" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div style="grid-column: span 2;">
                    <label for="address_line_2" style="display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500;">Apartment, suite, unit (optional)</label>
                    <input type="text" id="address_line_2" name="address_line_2" value="{{ old('address_line_2') }}" style="width: 100%; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="city" style="display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500;">City</label>
                    <input type="text" id="city" name="city" value="{{ old('city') }}" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="state" style="display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500;">State</label>
                    <input type="text" id="state" name="state" value="{{ old('state') }}" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="pin_code" style="display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500;">PIN code (6 digits)</label>
                    <input type="text" id="pin_code" name="pin_code" value="{{ old('pin_code') }}" maxlength="6" placeholder="638001" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div>
                    <label for="phone" style="display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500;">Phone number</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--color-border, #ccc); border-radius: 6px;">
                </div>
                <div style="grid-column: span 2; display: flex; align-items: center; gap: 0.5rem;">
                    <input type="checkbox" id="is_default" name="is_default" value="1" style="width: 16px; height: 16px;">
                    <label for="is_default" style="font-size: 0.875rem;">Set as default delivery address</label>
                </div>
                <div style="grid-column: span 2;">
                    <button type="submit" class="button">Save address</button>
                </div>
            </form>
        </div>

        <!-- Orders Section -->
        <div id="orders" style="background: var(--color-surface, #fff); padding: 2rem; border-radius: 12px; border: 1px solid var(--color-border, #e2e8f0);">
            <h2>Order history</h2>
            <p class="muted">Your past orders and shipment status.</p>

            @if($orders->isEmpty())
                <p class="muted" style="margin-top: 1rem;">No orders placed yet.</p>
            @else
                <table style="width: 100%; border-collapse: collapse; margin-top: 1.5rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--color-border, #e2e8f0); text-align: left; font-size: 0.875rem; color: var(--color-muted, #64748b);">
                            <th style="padding-bottom: 0.75rem;">Order #</th>
                            <th style="padding-bottom: 0.75rem;">Date</th>
                            <th style="padding-bottom: 0.75rem;">Status</th>
                            <th style="padding-bottom: 0.75rem; text-align: right;">Total</th>
                            <th style="padding-bottom: 0.75rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $ord)
                            <tr style="border-bottom: 1px solid var(--color-border, #e2e8f0);">
                                <td style="padding: 1rem 0; font-weight: 600;">{{ $ord->order_number }}</td>
                                <td style="padding: 1rem 0; font-size: 0.875rem; color: var(--color-muted, #64748b);">{{ $ord->created_at->format('d M Y, H:i') }}</td>
                                <td style="padding: 1rem 0;">
                                    <span style="font-size: 0.75rem; padding: 0.25rem 0.5rem; border-radius: 4px; background: #e0f2fe; color: #0369a1; text-transform: uppercase; font-weight: 600;">{{ $ord->status }}</span>
                                </td>
                                <td style="padding: 1rem 0; text-align: right; font-weight: 600;">INR {{ number_format($ord->total_amount_minor / 100, 2) }}</td>
                                <td style="padding: 1rem 0; text-align: right;">
                                    <a href="{{ route('account.orders.show', $ord) }}" class="text-link">View details <x-icon name="arrow-right" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</section>
</x-layout>
