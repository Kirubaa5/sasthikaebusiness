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
            'sort' => ['nullable', 'string', Rule::in(['name-asc', 'name-desc'])],
        ];
    }

    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'q' => $validated['q'] ?? '',
            'category' => $validated['category'] ?? '',
            'sort' => $validated['sort'] ?? 'name-asc',
        ];
    }
}
