<?php

namespace App\Http\Requests;

use App\Services\CatalogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShopRequest extends FormRequest
{
    // Invalid HTML queries return to a clean shop URL, not the same invalid query.
    protected $redirectRoute = 'shop';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(CatalogService $catalog): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', Rule::in(array_keys($catalog->categories()))],
            'sort' => ['nullable', 'string', Rule::in(['name-asc', 'name-desc', 'price-asc', 'price-desc', 'newest'])],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,2'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,2', ...($this->filled('min_price') ? ['gte:min_price'] : [])],
            'collection' => ['nullable', Rule::in(['featured', 'seasonal'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'q' => $validated['q'] ?? '',
            'category' => $validated['category'] ?? '',
            'sort' => $validated['sort'] ?? 'name-asc',
            ...array_filter(array_intersect_key($validated, array_flip(['min_price', 'max_price', 'collection'])), fn ($value) => $value !== null && $value !== ''),
        ];
    }
}
