<?php

namespace App\Http\Requests;

use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Services\CatalogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BlogRequest extends FormRequest
{
    protected $redirectRoute = 'blogs.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(CatalogService $catalog): array
    {
        $preview = $catalog->isPreview();
        $slugRules = ['bail', 'nullable', 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'];

        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => [...$slugRules, $preview ? Rule::in([]) : Rule::exists(BlogCategory::class, 'slug')],
            'tag' => [...$slugRules, $preview ? Rule::in([]) : Rule::exists(BlogTag::class, 'slug')],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'q' => $validated['q'] ?? '',
            'category' => $validated['category'] ?? '',
            'tag' => $validated['tag'] ?? '',
        ];
    }
}
