@extends('admin.layout', ['title' => ($record->exists ? 'Edit ' : 'Create ').strtolower($definition['label'])])
@section('content')
    <p><a href="{{ route('admin.resources.index', $resource) }}">Back to {{ strtolower($definition['label']) }}</a></p>
    <form method="post" enctype="multipart/form-data" class="form-stack" action="{{ $record->exists ? route('admin.resources.update', [$resource, $record->getKey()]) : route('admin.resources.store', $resource) }}">
        @csrf
        @if($record->exists)@method('PUT')@endif
        @foreach($definition['fields'] as $name => $field)
            @php
                $type = $field[0];
                $required = $field[2] ?? false;
                $value = old($name, $record->getAttribute($name));
                if ($type === 'datetime-local' && $value instanceof \DateTimeInterface) $value = $value->format('Y-m-d\TH:i');
            @endphp
            <div class="form-field">
                <label for="field-{{ $name }}">{{ $field[1] }}{{ $required ? ' *' : '' }}</label>
                @if($type === 'readonly')
                    <p id="field-{{ $name }}">{{ $record->getAttribute($name) }}</p>
                @elseif($type === 'checkbox')
                    <input type="hidden" name="{{ $name }}" value="0"><input id="field-{{ $name }}" type="checkbox" name="{{ $name }}" value="1" @checked($value)>
                @elseif(in_array($type, ['select', 'choices', 'multiple']))
                    @php $selected = $type === 'multiple' ? old($name, $record->exists ? $record->tags->modelKeys() : []) : [$value]; @endphp
                    <select id="field-{{ $name }}" name="{{ $name }}{{ $type === 'multiple' ? '[]' : '' }}" @if($type === 'multiple') multiple @endif @required($required)>
                        @if($type !== 'multiple')<option value="">Choose…</option>@endif
                        @foreach($options[$name] as $key => $label)<option value="{{ $key }}" @selected(in_array($key, (array) $selected))>{{ $label }}</option>@endforeach
                    </select>
                @elseif(in_array($type, ['textarea', 'richtext']))
                    <textarea id="field-{{ $name }}" name="{{ $name }}" rows="{{ $type === 'richtext' ? 10 : 5 }}" maxlength="60000" @required($required)>{{ $value }}</textarea>
                    @if($type === 'richtext')<small>Safe HTML supported: paragraphs, headings h2–h4, bold/emphasis, lists, quotes and links. Scripts, styles, embeds and unsafe URLs are removed.</small>@endif
                @else
                    <input id="field-{{ $name }}" name="{{ $name }}" type="{{ $type === 'integer' ? 'number' : ($type === 'datetime-local' ? $type : 'text') }}" value="{{ $value }}" @if($type === 'integer') min="0" step="1" @else maxlength="255" @endif @required($required)>
                @endif
                @error($name)<small role="alert">{{ $message }}</small>@enderror
            </div>
        @endforeach
        @isset($definition['image'])
            @if($record->getAttribute($definition['image']))<p>Current image (preserved unless replaced)</p><img src="{{ asset($record->getAttribute($definition['image'])) }}" alt="Current image" width="180" loading="lazy">@endif
            <div class="form-field"><label for="upload">{{ $record->exists ? 'Replace image' : 'Image upload' }}</label><input id="upload" type="file" name="upload" accept="image/jpeg,image/png,image/webp" @required(!$record->exists && ($definition['image_required'] ?? false))><small>JPEG, PNG or WebP; up to 5 MB and 16 megapixels. Images are re-encoded to WebP (maximum 2000 pixels); originals are not retained.</small></div>
        @endisset
        @unless($definition['no_edit'] ?? false)<button class="button" type="submit">Save changes</button>@endunless
    </form>
    @if($record->exists)
        <hr><form method="post" action="{{ route('admin.resources.destroy', [$resource, $record->getKey()]) }}" class="form-stack">@csrf @method('DELETE')<label><input type="checkbox" required> I understand this permanently deletes this record{{ $resource === 'products' ? ' and its variants, inventory, gallery and attributes' : '' }}.</label><button class="button button-outline" type="submit">{{ $resource === 'newsletter' ? 'Unsubscribe / delete' : 'Permanently delete' }}</button></form>
    @endif
@endsection
