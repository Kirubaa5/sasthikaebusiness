@extends('admin.layout', ['title' => $definition['label']])
@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
        <h2 style="margin: 0; font-size: 2rem;">{{ $definition['label'] }}</h2>
        @unless($definition['no_create'] ?? false)
            <a class="button" href="{{ route('admin.resources.create', $resource) }}">Create new {{ Str::singular(strtolower($definition['label'])) }}</a>
        @endunless
    </div>

    <div class="admin-table-container" style="overflow-x: auto; margin-bottom: 30px;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
            <thead>
                <tr style="border-bottom: 2px solid var(--line); background: #f4f6ee;">
                    <th style="padding: 12px 16px; font-weight: 600;">ID</th>
                    <th style="padding: 12px 16px; font-weight: 600;">Title / Identifier</th>
                    <th style="padding: 12px 16px; font-weight: 600;">Status / Details</th>
                    <th style="padding: 12px 16px; font-weight: 600; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                    <tr style="border-bottom: 1px solid var(--line); transition: background 0.15s;" onmouseover="this.style.background='#fafaf6'" onmouseout="this.style.background='transparent'">
                        <td style="padding: 14px 16px; color: var(--muted);">#{{ $record->getKey() }}</td>
                        <td style="padding: 14px 16px; font-weight: 500;">
                            <a href="{{ route('admin.resources.edit', [$resource, $record->getKey()]) }}" style="color: var(--green); text-decoration: underline;">
                                {{ $record->name ?? $record->title ?? $record->email ?? $record->key ?? $record->order_number ?? ($resource === 'inventory' ? 'Variant #'.$record->product_variant_id.' — '.$record->quantity.' units' : 'Record #'.$record->getKey()) }}
                            </a>
                        </td>
                        <td style="padding: 14px 16px; color: var(--muted);">
                            @if(in_array($resource, ['products', 'posts', 'categories'], true))
                                <span class="label" style="background: {{ $record->is_published ? '#e8f5e9' : '#fff3e0' }}; color: {{ $record->is_published ? '#2e7d32' : '#e65100' }}; border-color: {{ $record->is_published ? '#a5d6a7' : '#ffe0b2' }};">
                                    {{ $record->is_published ? 'Published' : 'Draft' }}
                                </span>
                            @elseif($resource === 'contacts')
                                Status: <strong>{{ ucfirst($record->status) }}</strong>
                            @elseif($resource === 'newsletter')
                                Subscribed: {{ $record->subscribed_at?->format('Y-m-d H:i') }}
                            @elseif($resource === 'orders')
                                Status: <strong>{{ ucfirst($record->status) }}</strong> | Total: INR {{ number_format($record->total_amount_minor / 100, 2) }}
                            @else
                                Last updated: {{ $record->updated_at?->diffForHumans() ?? 'Recently' }}
                            @endif
                        </td>
                        <td style="padding: 14px 16px; text-align: right; white-space: nowrap;">
                            <a class="button button-outline" href="{{ route('admin.resources.edit', [$resource, $record->getKey()]) }}" style="padding: 6px 14px; min-height: 36px; font-size: 11px;">
                                {{ ($definition['no_edit'] ?? false) ? 'View details' : 'Edit / Delete' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="padding: 40px; text-align: center; color: var(--muted);">No records found in this module yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($records->hasPages())
        <nav class="pagination" aria-label="Pagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 24px;">
            @if($records->previousPageUrl())
                <a class="button button-outline" href="{{ $records->previousPageUrl() }}" style="padding: 8px 16px; min-height: 40px;">Previous</a>
            @else
                <span></span>
            @endif
            <span style="font-size: 13px; color: var(--muted);">Page {{ $records->currentPage() }} of {{ $records->lastPage() }}</span>
            @if($records->nextPageUrl())
                <a class="button button-outline" href="{{ $records->nextPageUrl() }}" style="padding: 8px 16px; min-height: 40px;">Next</a>
            @else
                <span></span>
            @endif
        </nav>
    @endif
@endsection
