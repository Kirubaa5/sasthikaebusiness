@extends('admin.layout', ['title' => 'Content management'])
@section('content')
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
        <div style="background: var(--color-surface, #fff); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--color-border, #e2e8f0);">
            <p class="eyebrow" style="margin-bottom: 0.25rem;">Total Revenue</p>
            <h3 style="font-size: 1.5rem; color: var(--color-primary, #173e2c);">INR {{ number_format(($totalRevenueMinor ?? 0) / 100, 2) }}</h3>
        </div>
        <div style="background: var(--color-surface, #fff); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--color-border, #e2e8f0);">
            <p class="eyebrow" style="margin-bottom: 0.25rem;">Total Orders</p>
            <h3 style="font-size: 1.5rem; color: var(--color-primary, #173e2c);">{{ $totalOrders ?? 0 }}</h3>
        </div>
        <div style="background: var(--color-surface, #fff); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--color-border, #e2e8f0);">
            <p class="eyebrow" style="margin-bottom: 0.25rem;">Total Customers</p>
            <h3 style="font-size: 1.5rem; color: var(--color-primary, #173e2c);">{{ $totalCustomers ?? 0 }}</h3>
        </div>
        <div style="background: var(--color-surface, #fff); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--color-border, #e2e8f0);">
            <p class="eyebrow" style="margin-bottom: 0.25rem;">Products Sold</p>
            <h3 style="font-size: 1.5rem; color: var(--color-primary, #173e2c);">{{ $productsSold ?? 0 }}</h3>
        </div>
        <div style="background: var(--color-surface, #fff); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--color-border, #e2e8f0);">
            <p class="eyebrow" style="margin-bottom: 0.25rem;">Pending Orders</p>
            <h3 style="font-size: 1.5rem; color: #d97706;">{{ $pendingOrders ?? 0 }}</h3>
        </div>
    </div>

    @if(isset($lowStockVariants) && $lowStockVariants->isNotEmpty())
        <div style="background: #fffbeb; border: 1px solid #fde68a; padding: 1.5rem; border-radius: 8px; margin-bottom: 2.5rem;">
            <h3 style="color: #92400e; margin-bottom: 0.75rem; font-size: 1.1rem;">Low-Stock Product Alerts</h3>
            <ul style="margin: 0; padding-left: 1.25rem; color: #b45309;">
                @foreach($lowStockVariants as $inv)
                    <li><strong>{{ $inv->variant?->product?->name }}</strong> ({{ $inv->variant?->name }} - SKU: {{ $inv->variant?->sku }}) — Only <strong>{{ $inv->quantity }}</strong> units remaining!</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="prose">
        <h2>Content management & E-commerce Operations</h2>
        <p>Manage the catalog, journal, orders, payments, shipments, refunds, and store settings using the navigation above. Changes are saved securely to the database with strict RBAC permission enforcement (Admin vs Editor roles).</p>
        <h2>Publishing checklist</h2>
        <ul>
            <li>Confirm names, descriptions and images before publishing products and their categories.</li>
            <li>Set active variant prices in minor units and maintain stock in Variant inventory. A missing stock record means zero units.</li>
            <li>Journal posts require both Published and a publish date. Future dates schedule publication.</li>
            <li>Only administrators can manage business settings, contact submissions and newsletter subscriptions.</li>
        </ul>
    </div>
@endsection
