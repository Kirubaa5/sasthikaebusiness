<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminResourceRequest;
use App\Models\Category;
use App\Models\Post;
use App\Services\ImageUploadService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ResourceController extends Controller
{
    public function home()
    {
        Gate::authorize('manage-content');
        return view('admin.home');
    }

    public function index(string $resource)
    {
        $definition = $this->authorizeResource($resource);
        $records = $definition['model']::query()->latest('id')->paginate(25);
        return view('admin.index', compact('resource', 'definition', 'records'));
    }

    public function create(string $resource)
    {
        $definition = $this->authorizeResource($resource);
        abort_if($definition['no_create'] ?? false, 405);
        $record = new $definition['model'];
        $options = Resources::options($definition);
        return view('admin.form', compact('resource', 'definition', 'record', 'options'));
    }

    public function store(AdminResourceRequest $request, string $resource, ImageUploadService $uploads)
    {
        $definition = $this->authorizeResource($resource);
        abort_if($definition['no_create'] ?? false, 405);
        $record = new $definition['model'];
        $this->save($request, $definition, $record, $uploads);
        return redirect()->route('admin.resources.edit', [$resource, $record->getKey()])->with('status', 'Created successfully.');
    }

    public function edit(string $resource, string $record)
    {
        $definition = $this->authorizeResource($resource);
        $record = Resources::record($definition, $record);
        $options = Resources::options($definition);
        return view('admin.form', compact('resource', 'definition', 'record', 'options'));
    }

    public function update(AdminResourceRequest $request, string $resource, string $record, ImageUploadService $uploads)
    {
        $definition = $this->authorizeResource($resource);
        abort_if($definition['no_edit'] ?? false, 405);
        $record = Resources::record($definition, $record);
        $this->save($request, $definition, $record, $uploads);
        return back()->with('status', 'Saved successfully.');
    }

    public function destroy(string $resource, string $record)
    {
        $definition = $this->authorizeResource($resource);
        $record = Resources::record($definition, $record);
        if ($record instanceof Category && $record->products()->exists()) {
            throw ValidationException::withMessages(['delete' => 'Move or delete this category’s products before deleting the category.']);
        }
        $record->delete();
        return redirect()->route('admin.resources.index', $resource)->with('status', 'Deleted successfully.');
    }

    private function authorizeResource(string $resource): array
    {
        $definition = Resources::get($resource);
        Gate::authorize(Resources::ability($definition));
        return $definition;
    }

    private function save(AdminResourceRequest $request, array $definition, Model $record, ImageUploadService $uploads): void
    {
        $data = $request->validated();
        $tags = $data['tags'] ?? [];
        unset($data['tags'], $data['upload'], $data['image'], $data['path'], $data['featured_image'], $data['role']);
        if (isset($definition['image']) && $request->hasFile('upload')) {
            $data[$definition['image']] = $uploads->store($request->file('upload'));
        }
        // Legacy products.image is non-nullable; blank means no image, never an arbitrary HTTP path.
        if (!$record->exists && $record instanceof \App\Models\Product && !isset($data['image'])) {
            $data['image'] = '';
        }
        DB::transaction(function () use ($record, $data, $tags): void {
            $record->fill($data)->save();
            if ($record instanceof Post) {
                $record->tags()->sync($tags);
            }
        });
    }
}
