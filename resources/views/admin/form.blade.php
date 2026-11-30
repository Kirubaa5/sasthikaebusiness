@extends('admin.layout', ['title' => ($record->exists ? 'Edit ' : 'Create ').strtolower($definition['label'])])
@section('content')
    <div style="margin-bottom: 24px;">
        <a class="text-link" href="{{ route('admin.resources.index', $resource) }}">← Back to {{ strtolower($definition['label']) }}</a>
    </div>

    <div style="background: #fffefa; border: 1px solid var(--line); border-radius: 6px; padding: 32px; margin-bottom: 40px;">
        <h2 style="margin-top: 0; margin-bottom: 24px; font-size: 1.8rem;">
            {{ $record->exists ? 'Editing record #'.$record->getKey() : 'Create new '.Str::singular(strtolower($definition['label'])) }}
        </h2>

        <form method="post" enctype="multipart/form-data" class="form-stack" action="{{ $record->exists ? route('admin.resources.update', [$resource, $record->getKey()]) : route('admin.resources.store', $resource) }}">
            @csrf
            @if($record->exists)@method('PUT')@endif

            @foreach($definition['fields'] as $name => $field)
                @php
                    $type = $field[0];
                    $required = $field[2] ?? false;
                    $rawVal = $record->getAttribute($name);
                    // Convert minor units (paise) to major units (INR rupees) for price fields in the form
                    if (in_array($name, ['price_minor', 'amount_minor', 'total_amount_minor', 'base_rate_minor', 'free_shipping_threshold_minor', 'discount_value', 'min_order_amount_minor'], true)) {
                        $displayVal = old($name, $rawVal !== null ? $rawVal / 100 : '');
                    } else {
                        $displayVal = old($name, $rawVal);
                    }
                    if ($type === 'datetime-local' && $displayVal instanceof \DateTimeInterface) $displayVal = $displayVal->format('Y-m-d\TH:i');
                @endphp
                <div class="form-field" style="margin-bottom: 20px;">
                    <label for="field-{{ $name }}" style="font-weight: 600; margin-bottom: 6px; display: block;">
                        {{ $field[1] }}{{ in_array($name, ['price_minor', 'amount_minor'], true) ? ' (in ₹ Rupees)' : '' }}{{ $required ? ' *' : '' }}
                    </label>

                    @if($type === 'readonly')
                        <div id="field-{{ $name }}" style="padding: 12px; background: #f0f3ea; border: 1px solid var(--line); border-radius: 3px; color: var(--ink);">
                            {{ in_array($name, ['price_minor', 'amount_minor', 'total_amount_minor'], true) && $rawVal !== null ? '₹ ' . number_format($rawVal / 100, 2) : ($rawVal ?: '—') }}
                        </div>
                    @elseif($type === 'checkbox')
                        <div style="display: flex; align-items: center; gap: 10px; margin-top: 8px;">
                            <input type="hidden" name="{{ $name }}" value="0">
                            <input id="field-{{ $name }}" type="checkbox" name="{{ $name }}" value="1" @checked($displayVal) style="width: 20px; height: 20px;">
                            <span style="font-size: 13px; color: var(--muted);">Enable / Active</span>
                        </div>
                    @elseif(in_array($type, ['select', 'choices', 'multiple']))
                        @php $selected = $type === 'multiple' ? old($name, $record->exists ? $record->tags->modelKeys() : []) : [$displayVal]; @endphp
                        <select id="field-{{ $name }}" name="{{ $name }}{{ $type === 'multiple' ? '[]' : '' }}" @if($type === 'multiple') multiple @endif @required($required) style="width: 100%; padding: 12px; border: 1px solid var(--line); border-radius: 3px; background: #fff;">
                            @if($type !== 'multiple')<option value="">Choose…</option>@endif
                            @foreach($options[$name] as $key => $label)<option value="{{ $key }}" @selected(in_array($key, (array) $selected))>{{ $label }}</option>@endforeach
                        </select>
                    @elseif(in_array($type, ['textarea', 'richtext']))
                        <textarea id="field-{{ $name }}" name="{{ $name }}" rows="{{ $type === 'richtext' ? 8 : 4 }}" maxlength="60000" @required($required) style="width: 100%; padding: 12px; border: 1px solid var(--line); border-radius: 3px; background: #fff; font-family: inherit;">{{ $displayVal }}</textarea>
                        @if($type === 'richtext')<small style="color: var(--muted); display: block; margin-top: 4px;">Safe HTML supported: paragraphs, headings h2–h4, bold/emphasis, lists, quotes and links.</small>@endif
                    @else
                        <input id="field-{{ $name }}" name="{{ $name }}" type="{{ $type === 'integer' ? 'number' : ($type === 'datetime-local' ? $type : 'text') }}" value="{{ $displayVal }}" @if($type === 'integer') min="0" @if(in_array($name, ['price_minor', 'amount_minor', 'total_amount_minor', 'base_rate_minor'], true)) step="0.01" @else step="1" @endif @else maxlength="255" @endif @required($required) style="width: 100%; padding: 12px; border: 1px solid var(--line); border-radius: 3px; background: #fff;">
                        @if(in_array($name, ['price_minor', 'amount_minor', 'total_amount_minor', 'base_rate_minor'], true))
                            <small style="color: var(--muted); display: block; margin-top: 4px;">Enter amount in Indian Rupees (e.g., enter <code>400</code> for ₹400.00). Automatically converted and stored securely.</small>
                        @endif
                    @endif

                    @error($name)
                        <small role="alert" style="color: #9b4336; display: block; margin-top: 4px;">{{ $message }}</small>
                    @enderror
                </div>
            @endforeach

            @isset($definition['image'])
                <div style="margin-top: 24px; padding-top: 24px; border-top: 1px solid var(--line);">
                    @if($record->getAttribute($definition['image']))
                        <p style="font-weight: 600; margin-bottom: 10px;">Current image:</p>
                        <img src="{{ asset($record->getAttribute($definition['image'])) }}" alt="Current image" width="180" style="border-radius: 4px; margin-bottom: 16px; border: 1px solid var(--line);" loading="lazy">
                    @endif
                    <div class="form-field">
                        <label for="upload" style="font-weight: 600; margin-bottom: 6px; display: block;">{{ $record->exists ? 'Replace image' : 'Image upload' }}</label>
                        <input id="upload" type="file" name="upload" accept="image/jpeg,image/png,image/webp" @required(!$record->exists && ($definition['image_required'] ?? false))>
                        <small style="color: var(--muted); display: block; margin-top: 4px;">JPEG, PNG or WebP; up to 5 MB and 16 megapixels. Images are re-encoded to WebP.</small>
                    </div>
                </div>
            @endisset

            @unless($definition['no_edit'] ?? false)
                <div style="margin-top: 30px;">
                    <button class="button" type="submit" style="padding: 14px 28px;">Save changes</button>
                </div>
            @endunless
        </form>
    </div>

    @if($record->exists)
        <div style="background: #fff5f5; border: 1px solid #feb2b2; border-radius: 6px; padding: 24px;">
            <h3 style="color: #9b2c2c; margin-top: 0; margin-bottom: 12px; font-size: 1.2rem;">Danger Zone</h3>
            <form method="post" action="{{ route('admin.resources.destroy', [$resource, $record->getKey()]) }}" class="form-stack" onsubmit="return confirm('Are you sure you want to permanently delete this record? This action cannot be undone.');">
                @csrf
                @method('DELETE')
                <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px; cursor: pointer;">
                    <input type="checkbox" required style="width: 18px; height: 18px;">
                    <span style="font-size: 13px; color: #742a2a; font-weight: 600;">I confirm that I want to permanently delete this record{{ $resource === 'products' ? ' and all its associated variants, inventory, gallery images and attributes' : '' }}.</span>
                </label>
                <button class="button" type="submit" style="background: #9b2c2c; border-color: #9b2c2c; padding: 10px 20px; min-height: 42px;">{{ $resource === 'newsletter' ? 'Unsubscribe / delete subscriber' : 'Permanently delete record' }}</button>
            </form>
        </div>
    @endif
@endsection
