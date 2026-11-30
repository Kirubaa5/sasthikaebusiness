<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminResourceRequest;
use App\Models\{AdminActivityLog, Category, Coupon, Inventory, Order, Payment, Product, ProductAttribute, ProductImage, ProductVariant, Refund, Shipment, ShippingZone, User, BlogCategory, BlogTag, HomepageBanner, BusinessSetting, ContactSubmission, NewsletterSubscription, Post};
use App\Services\BusinessSettings;
use App\Services\InventoryService;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function home(): View
    {
        Gate::authorize('manage-content');

        $totalRevenueMinor = Order::query()->where('payment_status', 'paid')->sum('total_amount_minor');
        $totalOrders = Order::query()->count();
        $totalCustomers = User::query()->where('role', 'customer')->count();
        $productsSold = Order::query()->join('order_items', 'orders.id', '=', 'order_items.order_id')->sum('order_items.quantity');
        $pendingOrders = Order::query()->where('status', 'pending')->orWhere('status', 'processing')->count();

        $lowStockVariants = Inventory::query()->where('quantity', '<=', 5)->with('variant.product')->get();

        return view('admin.home', compact(
            'totalRevenueMinor',
            'totalOrders',
            'totalCustomers',
            'productsSold',
            'pendingOrders',
            'lowStockVariants'
        ));
    }

    public function index(string $resource): View
    {
        $definition = $this->authorizeResource($resource);
        $query = $definition['model']::query()->latest('id');

        $records = $query->paginate(25);
        return view('admin.index', compact('resource', 'definition', 'records'));
    }

    public function create(string $resource): View
    {
        $definition = $this->authorizeResource($resource);
        abort_if($definition['no_create'] ?? false, 405);
        $record = new $definition['model'];
        $options = Resources::options($definition);
        return view('admin.form', compact('resource', 'definition', 'record', 'options'));
    }

    public function store(AdminResourceRequest $request, string $resource, \App\Services\ImageUploadService $uploads): RedirectResponse
    {
        $definition = $this->authorizeResource($resource);
        abort_if($definition['no_create'] ?? false, 405);
        $record = new $definition['model'];
        $this->save($request, $definition, $record, $uploads);
        return redirect()->route('admin.resources.edit', [$resource, $record->getKey()])->with('status', 'Created successfully.');
    }

    public function edit(string $resource, string $record): View
    {
        $definition = $this->authorizeResource($resource);
        $record = Resources::record($definition, $record);
        $options = Resources::options($definition);
        return view('admin.form', compact('resource', 'definition', 'record', 'options'));
    }

    public function update(AdminResourceRequest $request, string $resource, string $record, \App\Services\ImageUploadService $uploads): RedirectResponse
    {
        $definition = $this->authorizeResource($resource);
        abort_if($definition['no_edit'] ?? false, 405);
        $record = Resources::record($definition, $record);
        $this->save($request, $definition, $record, $uploads);
        return back()->with('status', 'Saved successfully.');
    }

    public function destroy(string $resource, string $record): RedirectResponse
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

    private function save(AdminResourceRequest $request, array $definition, Model $record, \App\Services\ImageUploadService $uploads): void
    {
        $data = $request->validated();
        $tags = $data['tags'] ?? [];
        unset($data['tags'], $data['upload'], $data['image'], $data['path'], $data['featured_image'], $data['role']);
        if (isset($definition['image']) && $request->hasFile('upload')) {
            $data[$definition['image']] = $uploads->store($request->file('upload'));
        }
        if (!$record->exists && $record instanceof Product && !isset($data['image'])) {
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
