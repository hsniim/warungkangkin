<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class ProductManager extends Component
{
    use WithFileUploads;

    // Filter daftar produk
    public string $search = '';
    public string $categoryFilter = '';
    public bool $onlyLowStock = false;

    // State Modal Produk (Tambah / Edit)
    public bool $showProductModal = false;
    public ?int $editingProductId = null;
    public ?int $category_id = null;
    public string $name = '';
    public string $description = '';
    public string $base_unit = 'pcs';
    public int|string $stock_qty = 0;
    public int|string $min_stock_alert = 5;
    public bool $is_active = true;
    public $photo = null;
    public ?string $existingImagePath = null;

    // Repeater variasi satuan jual
    public array $units = [];

    // State Modal Restok Cepat
    public ?int $restockProductId = null;
    public ?int $restockUnitId = null;
    public int|string $restockQty = 1;

    // State Modal Tambah Kategori Cepat
    public bool $showCategoryModal = false;
    public string $newCategoryName = '';
    public string $newCategoryIcon = '📦';

    public function openCreateModal(): void
    {
        $this->resetProductForm();
        $this->category_id = Category::orderBy('sort_order')->value('id');
        $this->units = [
            ['id' => null, 'unit_name' => '1 Pcs', 'conversion_qty' => 1, 'price' => '', 'is_default' => true],
        ];
        $this->showProductModal = true;
    }

    public function openEditModal(int $productId): void
    {
        $this->resetProductForm();
        $product = Product::with('units')->findOrFail($productId);

        $this->editingProductId = $product->id;
        $this->category_id = $product->category_id;
        $this->name = $product->name;
        $this->description = $product->description ?? '';
        $this->base_unit = $product->base_unit;
        $this->stock_qty = $product->stock_qty;
        $this->min_stock_alert = $product->min_stock_alert;
        $this->is_active = $product->is_active;
        $this->existingImagePath = $product->image_path;

        $this->units = $product->units->map(fn(ProductUnit $u) => [
            'id' => $u->id,
            'unit_name' => $u->unit_name,
            'conversion_qty' => $u->conversion_qty,
            'price' => (int) $u->price,
            'is_default' => $u->is_default,
        ])->toArray();

        if (empty($this->units)) {
            $this->units = [
                ['id' => null, 'unit_name' => '1 ' . ucfirst($product->base_unit), 'conversion_qty' => 1, 'price' => '', 'is_default' => true],
            ];
        }

        $this->showProductModal = true;
    }

    public function addUnitRow(): void
    {
        $this->units[] = [
            'id' => null,
            'unit_name' => '',
            'conversion_qty' => 1,
            'price' => '',
            'is_default' => false,
        ];
    }

    public function removeUnitRow(int $index): void
    {
        if (count($this->units) <= 1) {
            return;
        }

        $wasDefault = $this->units[$index]['is_default'] ?? false;
        unset($this->units[$index]);
        $this->units = array_values($this->units);

        if ($wasDefault && isset($this->units[0])) {
            $this->units[0]['is_default'] = true;
        }
    }

    public function setDefaultUnit(int $index): void
    {
        foreach ($this->units as $i => &$unit) {
            $unit['is_default'] = ($i === $index);
        }
    }

    public function saveProduct(): void
    {
        $this->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'base_unit' => ['required', 'string', 'max:30'],
            'stock_qty' => ['required', 'integer', 'min:0'],
            'min_stock_alert' => ['required', 'integer', 'min:0'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'units' => ['required', 'array', 'min:1'],
            'units.*.unit_name' => ['required', 'string', 'max:60'],
            'units.*.conversion_qty' => ['required', 'integer', 'min:1'],
            'units.*.price' => ['required', 'numeric', 'min:100'],
        ], [
            'category_id.required' => 'Pilih kategori produk.',
            'name.required' => 'Nama produk wajib diisi.',
            'base_unit.required' => 'Satuan dasar stok wajib diisi.',
            'stock_qty.required' => 'Total stok gudang wajib diisi.',
            'min_stock_alert.required' => 'Batas peringatan stok wajib diisi.',
            'units.*.unit_name.required' => 'Nama satuan jual wajib diisi.',
            'units.*.conversion_qty.required' => 'Isi konversi wajib diisi.',
            'units.*.conversion_qty.min' => 'Isi konversi minimal 1.',
            'units.*.price.required' => 'Harga jual wajib diisi.',
        ]);

        if (! collect($this->units)->contains('is_default', true)) {
            $this->units[0]['is_default'] = true;
        }

        DB::transaction(function () {
            $imagePath = $this->existingImagePath;

            if ($this->photo) {
                if ($imagePath) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $this->photo->store('products', 'public');
            }

            $slug = $this->generateUniqueSlug($this->name, $this->editingProductId);

            $product = Product::updateOrCreate(
                ['id' => $this->editingProductId],
                [
                    'category_id' => $this->category_id,
                    'name' => trim($this->name),
                    'slug' => $slug,
                    'description' => trim($this->description) !== '' ? trim($this->description) : null,
                    'image_path' => $imagePath,
                    'base_unit' => strtolower(trim($this->base_unit)),
                    'stock_qty' => (int) $this->stock_qty,
                    'min_stock_alert' => (int) $this->min_stock_alert,
                    'is_active' => $this->is_active,
                ]
            );

            $keptIds = [];

            foreach ($this->units as $unitData) {
                if (! empty($unitData['id'])) {
                    $unit = ProductUnit::where('product_id', $product->id)->find($unitData['id']);
                    if ($unit) {
                        $unit->update([
                            'unit_name' => trim($unitData['unit_name']),
                            'conversion_qty' => (int) $unitData['conversion_qty'],
                            'price' => (float) $unitData['price'],
                            'is_default' => (bool) $unitData['is_default'],
                        ]);
                        $keptIds[] = $unit->id;
                    }
                } else {
                    $newUnit = $product->units()->create([
                        'unit_name' => trim($unitData['unit_name']),
                        'conversion_qty' => (int) $unitData['conversion_qty'],
                        'price' => (float) $unitData['price'],
                        'is_default' => (bool) $unitData['is_default'],
                    ]);
                    $keptIds[] = $newUnit->id;
                }
            }

            $product->units()->whereNotIn('id', $keptIds)->delete();
        });

        $msg = $this->editingProductId ? 'Produk berhasil diperbarui.' : 'Produk baru berhasil ditambahkan.';
        $this->showProductModal = false;
        $this->resetProductForm();
        $this->dispatch('toast', message: $msg, type: 'success');
    }

    public function toggleActive(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $product->update(['is_active' => ! $product->is_active]);

        $status = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('toast', message: "{$product->name} {$status}.", type: 'success');
    }

    // --- Fitur Restok Cepat ---
    public function openRestock(int $productId): void
    {
        $product = Product::with('units')->findOrFail($productId);
        $defaultUnit = $product->units->firstWhere('is_default', true) ?? $product->units->first();

        $this->restockProductId = $product->id;
        $this->restockUnitId = $defaultUnit?->id;
        $this->restockQty = 1;
    }

    public function submitRestock(): void
    {
        $this->validate([
            'restockProductId' => ['required', 'exists:products,id'],
            'restockUnitId' => ['required', 'exists:product_units,id'],
            'restockQty' => ['required', 'integer', 'min:1'],
        ], [
            'restockQty.required' => 'Jumlah masuk wajib diisi.',
            'restockQty.min' => 'Jumlah masuk minimal 1.',
        ]);

        $product = Product::findOrFail($this->restockProductId);
        $unit = ProductUnit::where('product_id', $product->id)->findOrFail($this->restockUnitId);

        $qty = (int) $this->restockQty;
        $addedBaseStock = $unit->conversion_qty * $qty;
        $product->increment('stock_qty', $addedBaseStock);

        $this->restockProductId = null;
        $this->dispatch('toast', message: "Stok {$product->name} bertambah (+{$qty} {$unit->unit_name}).", type: 'success');
    }

    // --- Fitur Tambah Kategori Cepat ---
    public function saveCategory(): void
    {
        $this->validate([
            'newCategoryName' => ['required', 'string', 'min:2', 'max:100'],
            'newCategoryIcon' => ['required', 'string', 'max:10'],
        ]);

        $slug = Str::slug($this->newCategoryName);
        if (Category::where('slug', $slug)->exists()) {
            $slug .= '-' . strtolower(Str::random(3));
        }

        $category = Category::create([
            'name' => trim($this->newCategoryName),
            'slug' => $slug,
            'icon' => trim($this->newCategoryIcon),
            'sort_order' => (Category::max('sort_order') ?? 0) + 1,
            'is_active' => true,
        ]);

        Cache::forget('active_categories');

        $this->category_id = $category->id;
        $this->reset(['showCategoryModal', 'newCategoryName']);
        $this->newCategoryIcon = '📦';
        $this->dispatch('toast', message: "Kategori {$category->name} ditambahkan.", type: 'success');
    }

    private function resetProductForm(): void
    {
        $this->reset([
            'editingProductId',
            'category_id',
            'name',
            'description',
            'photo',
            'existingImagePath',
            'units',
        ]);
        $this->base_unit = 'pcs';
        $this->stock_qty = 0;
        $this->min_stock_alert = 5;
        $this->is_active = true;
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 2;

        while (
            Product::where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }

    public function render()
    {
        $categories = Category::orderBy('sort_order')->get();
        $lowStockCount = Product::whereColumn('stock_qty', '<=', 'min_stock_alert')->count();

        $products = Product::with(['category', 'units'])
            ->when($this->categoryFilter !== '', fn($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->onlyLowStock, fn($q) => $q->whereColumn('stock_qty', '<=', 'min_stock_alert'))
            ->when(trim($this->search) !== '', fn($q) => $q->where('name', 'like', '%' . trim($this->search) . '%'))
            ->orderBy('name')
            ->get();

        $restockProduct = $this->restockProductId
            ? Product::with('units')->find($this->restockProductId)
            : null;

        return view('livewire.admin.product-manager', [
            'categories' => $categories,
            'products' => $products,
            'lowStockCount' => $lowStockCount,
            'restockProduct' => $restockProduct,
        ]);
    }
}