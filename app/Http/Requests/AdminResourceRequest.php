<?php

namespace App\Http\Requests;

use App\Http\Controllers\Admin\Resources;
use App\Services\RichTextSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdminResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $definition = Resources::get($this->route('resource'));
        return Gate::allows(Resources::ability($definition));
    }

    public function rules(): array
    {
        $resource = $this->route('resource');
        $definition = Resources::get($resource);
        $id = $this->route('record');
        $model = $id ? Resources::record($definition, $id) : new $definition['model'];
        $rules = ['image' => ['prohibited'], 'path' => ['prohibited'], 'featured_image' => ['prohibited'], 'role' => ['prohibited']];
        foreach ($definition['fields'] as $name => $field) {
            [$type] = $field;
            if ($type === 'readonly') {
                $rules[$name] = ['prohibited'];
                continue;
            }
            $rules[$name] = [($field[2] ?? false) ? 'required' : 'nullable'];
            switch ($type) {
                case 'checkbox': $rules[$name] = ['required', 'boolean']; break;
                case 'integer':
                    if (in_array($name, ['price_minor', 'amount_minor', 'total_amount_minor', 'base_rate_minor', 'free_shipping_threshold_minor', 'discount_value', 'min_order_amount_minor'], true)) {
                        array_push($rules[$name], 'numeric', 'min:0', 'max:999999999');
                    } else {
                        array_push($rules[$name], 'integer', 'min:0', 'max:4294967295');
                    }
                    break;
                case 'select': array_push($rules[$name], 'integer', Rule::exists((new $field[3])->getTable(), 'id')); break;
                case 'multiple':
                    $rules[$name] = ['nullable', 'array', 'max:100'];
                    $rules[$name.'.*'] = ['integer', 'distinct', Rule::exists((new $field[3])->getTable(), 'id')];
                    break;
                case 'choices': $rules[$name][] = Rule::in(array_keys($field[3])); break;
                case 'datetime-local': $rules[$name][] = 'date'; break;
                case 'slug': array_push($rules[$name], 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'); break;
                case 'url':
                    array_push($rules[$name], 'string', 'max:255', function ($attribute, $value, $fail): void {
                        if (!app(RichTextSanitizer::class)->safeUrl($value)) { $fail('Use an HTTPS/HTTP URL or a local /path.'); }
                    });
                    break;
                default: array_push($rules[$name], 'string', 'max:'.(in_array($type, ['textarea', 'richtext'], true) ? '60000' : '255'));
            }
            if (in_array($name, ['slug', 'sku', 'key'], true)) {
                $rules[$name][] = Rule::unique($model->getTable(), $name)->ignore($model->getKey());
            }
        }
        if ($resource === 'attributes') {
            $rules['name'][] = Rule::unique('product_attributes')->where('product_id', $this->input('product_id'))->ignore($model->getKey());
        }
        if ($resource === 'inventory') {
            $rules['product_variant_id'][] = Rule::unique('inventories')->ignore($model->getKey());
        }
        if ($resource === 'posts' && $this->boolean('is_published')) {
            $rules['published_at'] = ['required', 'date'];
        }
        if ($resource === 'settings' && str_ends_with((string) $this->input('key'), '_url')) {
            $rules['value'][] = function ($attribute, $value, $fail): void {
                if (!app(RichTextSanitizer::class)->safeUrl($value)) { $fail('Use an HTTPS/HTTP URL or a local /path.'); }
            };
        }
        if (isset($definition['image'])) {
            $rules['upload'] = [(!$id && ($definition['image_required'] ?? false)) ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'];
        } else {
            $rules['upload'] = ['prohibited'];
        }
        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $definition = Resources::get($this->route('resource'));

        // Convert rupee input to minor units (paise) before validation
        $input = $this->all();
        foreach (['price_minor', 'amount_minor', 'total_amount_minor', 'base_rate_minor', 'free_shipping_threshold_minor', 'discount_value', 'min_order_amount_minor'] as $priceField) {
            if (isset($input[$priceField]) && $input[$priceField] !== '') {
                $input[$priceField] = (int) round((float) $input[$priceField] * 100);
            }
        }
        $this->replace($input);

        foreach ($definition['fields'] as $name => $field) {
            if ($field[0] === 'checkbox' && !$this->has($name)) {
                $this->merge([$name => false]);
            }
        }
    }
}
