<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Services\ImageOptimizerService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class ProductManager extends Component
{
    use WithFileUploads, WithPagination;

    // Filter daftar produk
    public string $search = '';
    public string $categoryFilter = '';
    public bool $onlyLowStock = false;

    // State Modal Produk (Tambah / Edit)
    public bool $showProductModal = false;
    public ?int $editingProductId = null;
    public string $productType = 'unit'; // 'unit' (kemasan/satuan) | 'weight' (timbangan gram/kg)
    public ?int $category_id = null;
    public string $name = '';
    public string $description = '';
    public string $search_keywords = '';
    public string $base_unit = 'pcs';
    public int|string $stock_qty = 0;
    public int|string $min_stock_alert = 5;
    public bool $is_active = true;
    /** Unggahan yang baru masuk; langsung dipindah ke antrian $newPhotos. */
    public $photo = null;
    /** Foto baru yang menunggu disimpan (maks. Product::MAX_PHOTOS bersama foto tersimpan). */
    public array $newPhotos = [];
    /** Foto produk yang sudah tersimpan, berurutan (pertama = foto utama). Dikunci dari sisi klien. */
    #[Locked]
    public array $savedImages = [];

    // Input stok awal terpandu saat tambah produk baru
    public string $initialStockUnitIndex = 'base';
    public int|string $initialStockMultiplier = 0;

    // Mode koreksi stok manual (opname) saat edit produk
    public bool $enableStockCorrection = false;
    public int|string $correctedStockQty = 0;
    public string $correctionReason = '';

    // Repeater variasi satuan jual
    public array $units = [];

    // State Modal Restok Cepat
    public ?int $restockProductId = null;
    public ?int $restockUnitId = null;
    public int|string $restockQty = 1;

    // State Modal Riwayat Mutasi Stok
    public ?int $historyProductId = null;

    // State Modal Kelola Kategori (tambah, ubah nama, hapus)
    public bool $showCategoryModal = false;
    public string $newCategoryName = '';
    public string $newCategoryIcon = '📦';
    public ?int $editingCategoryId = null;
    public ?int $deletingCategoryId = null;
    public ?int $moveToCategoryId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedOnlyLowStock(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetProductForm();
        $this->category_id = Category::orderBy('sort_order')->value('id');
        $this->productType = 'unit';
        $this->base_unit = 'pcs';
        $this->units = [
            ['id' => null, 'unit_name' => '1 Pcs', 'conversion_qty' => 1, 'price' => '', 'is_default' => true],
        ];
        $this->showProductModal = true;
    }

    public function setProductType(string $type): void
    {
        if ($this->editingProductId) {
            return;
        }

        $this->productType = $type;

        if ($type === 'weight') {
            $this->base_unit = 'gram';
            $this->min_stock_alert = 2000;
            $this->units = [
                ['id' => null, 'unit_name' => '500 Gram (1/2 Kg)', 'conversion_qty' => 500, 'price' => '', 'is_default' => false],
                ['id' => null, 'unit_name' => '1 Kg', 'conversion_qty' => 1000, 'price' => '', 'is_default' => true],
            ];
        } else {
            $this->base_unit = 'pcs';
            $this->min_stock_alert = 5;
            $this->units = [
                ['id' => null, 'unit_name' => '1 Pcs', 'conversion_qty' => 1, 'price' => '', 'is_default' => true],
            ];
        }

        $this->initialStockUnitIndex = 'base';
        $this->initialStockMultiplier = 0;
    }

    public function addQuickWeightUnit(string $label, int $grams): void
    {
        $exists = collect($this->units)->contains('conversion_qty', $grams);
        if ($exists) {
            $this->dispatch('toast', message: "Ukuran {$label} sudah ada dalam daftar.", type: 'error');
            return;
        }

        $this->units[] = [
            'id' => null,
            'unit_name' => $label,
            'conversion_qty' => $grams,
            'price' => '',
            'is_default' => count($this->units) === 0,
        ];
    }

    public function openEditModal(int $productId): void
    {
        $this->resetProductForm();
        $product = Product::with('units')->findOrFail($productId);

        $this->editingProductId = $product->id;
        $this->productType = $product->base_unit === 'gram' ? 'weight' : 'unit';
        $this->category_id = $product->category_id;
        $this->name = $product->name;
        $this->description = $product->description ?? '';
        $this->search_keywords = $product->search_keywords ?? '';
        $this->base_unit = $product->base_unit;
        $this->stock_qty = $product->stock_qty;
        $this->correctedStockQty = $product->stock_qty;
        $this->min_stock_alert = $product->min_stock_alert;
        $this->is_active = $product->is_active;
        $this->savedImages = $product->galleryPaths();

        $usedUnitIds = OrderItem::whereIn('product_unit_id', $product->units->pluck('id'))
            ->pluck('product_unit_id')
            ->unique()
            ->toArray();

        $this->units = $product->units->map(fn(ProductUnit $u) => [
            'id' => $u->id,
            'unit_name' => $u->unit_name,
            'conversion_qty' => $u->conversion_qty,
            'price' => (int) $u->price,
            'is_default' => $u->is_default,
            'has_orders' => in_array($u->id, $usedUnitIds, true),
        ])->toArray();

        if (empty($this->units)) {
            $this->units = [
                ['id' => null, 'unit_name' => '1 ' . ucfirst($product->base_unit), 'conversion_qty' => 1, 'price' => '', 'is_default' => true, 'has_orders' => false],
            ];
        }

        $this->showProductModal = true;
    }

    /** Unggahan masuk: periksa lalu pindahkan ke antrian foto baru. */
    public function updatedPhoto(): void
    {
        if (! $this->photo) {
            return;
        }

        if (count($this->savedImages) + count($this->newPhotos) >= Product::MAX_PHOTOS) {
            $this->reset('photo');
            $this->addError('photo', 'Maksimal ' . Product::MAX_PHOTOS . ' foto per produk. Hapus salah satu dulu.');

            return;
        }

        $this->validateOnly('photo', [
            'photo' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.image' => 'File harus berupa foto.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $this->newPhotos[] = $this->photo;
        $this->reset('photo');
        $this->resetErrorBag('photo');
    }

    public function removeSavedImage(int $index): void
    {
        $images = $this->savedImages;
        unset($images[$index]);
        $this->savedImages = array_values($images);
        $this->resetErrorBag('photo');
    }

    public function removeNewPhoto(int $index): void
    {
        $photos = $this->newPhotos;
        unset($photos[$index]);
        $this->newPhotos = array_values($photos);
        $this->resetErrorBag('photo');
    }

    public function addUnitRow(): void
    {
        $this->units[] = [
            'id' => null,
            'unit_name' => '',
            'conversion_qty' => 1,
            'price' => '',
            'is_default' => false,
            'has_orders' => false,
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

        if ($this->initialStockUnitIndex === (string) $index) {
            $this->initialStockUnitIndex = 'base';
        }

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

    public function getComputedInitialStock(): int
    {
        $qty = is_numeric($this->initialStockMultiplier) ? max(0, (int) $this->initialStockMultiplier) : 0;

        if ($this->initialStockUnitIndex === 'base') {
            return $qty;
        }

        $idx = (int) $this->initialStockUnitIndex;
        $conv = is_numeric($this->units[$idx]['conversion_qty'] ?? null)
            ? max(1, (int) $this->units[$idx]['conversion_qty'])
            : 1;

        return $qty * $conv;
    }

    public function saveProduct(ImageOptimizerService $imageOptimizer): void
    {
        $rules = [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'search_keywords' => ['nullable', 'string', 'max:255'],
            'base_unit' => ['required', 'string', 'max:30'],
            'min_stock_alert' => ['required', 'integer', 'min:0'],
            'newPhotos' => ['array', 'max:' . Product::MAX_PHOTOS],
            'newPhotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'units' => ['required', 'array', 'min:1'],
            'units.*.unit_name' => ['required', 'string', 'max:60'],
            'units.*.conversion_qty' => ['required', 'integer', 'min:1'],
            'units.*.price' => ['required', 'numeric', 'min:100'],
        ];

        if (! $this->editingProductId) {
            $rules['initialStockMultiplier'] = ['required', 'integer', 'min:0'];
        } elseif ($this->enableStockCorrection) {
            $rules['correctedStockQty'] = ['required', 'integer', 'min:0'];
            $rules['correctionReason'] = ['required', 'string', 'min:3', 'max:150'];
        }

        $this->validate($rules, [
            'category_id.required' => 'Pilih kategori produk.',
            'name.required' => 'Nama produk wajib diisi.',
            'base_unit.required' => 'Satuan dasar gudang wajib diisi.',
            'min_stock_alert.required' => 'Batas peringatan stok wajib diisi.',
            'initialStockMultiplier.required' => 'Jumlah stok awal wajib diisi (isi 0 jika belum ada stok).',
            'correctedStockQty.required' => 'Jumlah stok fisik hasil opname wajib diisi.',
            'correctionReason.required' => 'Tulis alasan koreksi stok (misal: Selisih hitung rak / rusak).',
            'units.*.unit_name.required' => 'Nama satuan jual wajib diisi.',
            'units.*.conversion_qty.required' => 'Isi konversi wajib diisi.',
            'units.*.conversion_qty.min' => 'Isi konversi minimal 1.',
            'units.*.price.required' => 'Harga jual wajib diisi.',
        ]);

        if (! collect($this->units)->contains('is_default', true)) {
            $this->units[0]['is_default'] = true;
        }

        if (count($this->savedImages) + count($this->newPhotos) > Product::MAX_PHOTOS) {
            $this->addError('photo', 'Maksimal ' . Product::MAX_PHOTOS . ' foto per produk.');

            return;
        }

        $storedNow = [];   // berkas baru, dihapus bila penyimpanan gagal
        $toDelete = [];    // berkas lama yang dibuang, dihapus setelah commit

        try {
            DB::transaction(function () use ($imageOptimizer, &$storedNow, &$toDelete) {
                // Jalur lama dibaca dari database (bukan dari klien), lalu hanya yang masih dipertahankan yang dipakai.
                $originalPaths = $this->editingProductId
                    ? Product::findOrFail($this->editingProductId)->galleryPaths()
                    : [];
                $kept = array_values(array_intersect($this->savedImages, $originalPaths));

                foreach ($this->newPhotos as $newPhoto) {
                    $storedNow[] = $imageOptimizer->storeOptimized($newPhoto, 'products', 1024, 80);
                }

                $allImages = array_slice([...$kept, ...$storedNow], 0, Product::MAX_PHOTOS);
                $imagePath = $allImages[0] ?? null;
                $extraImages = array_slice($allImages, 1) ?: null;
                $toDelete = array_values(array_diff($originalPaths, $kept));

                $slug = $this->generateUniqueSlug($this->name, $this->editingProductId);

                if (! $this->editingProductId) {
                    $initialStock = $this->getComputedInitialStock();

                    $product = Product::create([
                        'category_id' => $this->category_id,
                        'name' => trim($this->name),
                        'slug' => $slug,
                        'description' => trim($this->description) !== '' ? trim($this->description) : null,
                        'search_keywords' => $this->normalizedKeywords(),
                        'image_path' => $imagePath,
                        'extra_images' => $extraImages,
                        'base_unit' => strtolower(trim($this->base_unit)),
                        'stock_qty' => $initialStock,
                        'min_stock_alert' => (int) $this->min_stock_alert,
                        'is_active' => $this->is_active,
                    ]);

                    if ($initialStock > 0) {
                        $product->recordStockLog('initial', $initialStock, null, 'Stok awal produk baru');
                    }
                } else {
                    $product = Product::lockForUpdate()->findOrFail($this->editingProductId);
                    $oldStock = (int) $product->stock_qty;
                    $newStock = $this->enableStockCorrection ? (int) $this->correctedStockQty : $oldStock;

                    $product->update([
                        'category_id' => $this->category_id,
                        'name' => trim($this->name),
                        'slug' => $slug,
                        'description' => trim($this->description) !== '' ? trim($this->description) : null,
                        'search_keywords' => $this->normalizedKeywords(),
                        'image_path' => $imagePath,
                        'extra_images' => $extraImages,
                        'stock_qty' => $newStock,
                        'min_stock_alert' => (int) $this->min_stock_alert,
                        'is_active' => $this->is_active,
                    ]);

                    if ($this->enableStockCorrection && $newStock !== $oldStock) {
                        $diff = $newStock - $oldStock;
                        $product->recordStockLog('adjustment', $diff, null, trim($this->correctionReason));
                    }
                }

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

                \App\Models\AdminAuditLog::record($this->editingProductId ? 'product.updated' : 'product.created', $product, [], [
                    'name' => $product->name,
                    'units' => collect($this->units)->map(fn($u) => ($u['unit_name'] ?? '') . '=' . ($u['price'] ?? ''))->values()->all(),
                ]);
            });
        } catch (\Throwable $e) {
            if ($storedNow) {
                Storage::disk('public')->delete($storedNow);
            }

            throw $e;
        }

        if ($toDelete) {
            Storage::disk('public')->delete($toDelete);
        }

        \Illuminate\Support\Facades\Cache::forget('hemat_product_ids');
        \Illuminate\Support\Facades\Cache::forget(\App\Services\HomeHighlightService::CACHE_KEY);

        $msg = $this->editingProductId ? 'Perubahan produk berhasil disimpan.' : 'Produk baru berhasil ditambahkan.';
        $this->showProductModal = false;
        $this->resetProductForm();
        $this->dispatch('toast', message: $msg, type: 'success');
    }

    public function toggleActive(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $wasActive = (bool) $product->is_active;
        $product->update(['is_active' => ! $wasActive]);
        \Illuminate\Support\Facades\Cache::forget(\App\Services\HomeHighlightService::CACHE_KEY);
        \Illuminate\Support\Facades\Cache::forget('hemat_product_ids');
        \App\Models\AdminAuditLog::record('product.visibility_changed', $product, ['is_active' => $wasActive], ['is_active' => ! $wasActive]);

        $status = $product->is_active ? 'ditampilkan di katalog' : 'disembunyikan dari katalog';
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

        DB::transaction(function () {
            $product = Product::lockForUpdate()->findOrFail($this->restockProductId);
            $unit = ProductUnit::where('product_id', $product->id)->findOrFail($this->restockUnitId);

            $qty = (int) $this->restockQty;
            $addedBaseStock = $unit->conversion_qty * $qty;

            $product->increment('stock_qty', $addedBaseStock);
            $product->refresh();
            $product->recordStockLog('restock', $addedBaseStock, null, "Restok +{$qty} {$unit->unit_name}");
            \App\Models\AdminAuditLog::record('product.restocked', $product, [], ['added_base_stock' => $addedBaseStock, 'stock_qty' => $product->stock_qty]);

            $this->dispatch('toast', message: "Stok {$product->name} bertambah (+{$qty} {$unit->unit_name}).", type: 'success');
        });

        $this->restockProductId = null;
    }

    // --- Riwayat Mutasi Stok ---
    public function openStockHistory(int $productId): void
    {
        $this->historyProductId = $productId;
    }

    // --- Kelola Kategori ---
    public function openCategoryModal(): void
    {
        $this->resetCategoryForm();
        $this->showCategoryModal = true;
    }

    public function editCategory(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);

        $this->resetCategoryForm();
        $this->editingCategoryId = $category->id;
        $this->newCategoryName = $category->name;
        $this->newCategoryIcon = $category->icon ?: '📦';
    }

    public function resetCategoryForm(): void
    {
        $this->reset(['newCategoryName', 'editingCategoryId', 'deletingCategoryId', 'moveToCategoryId']);
        $this->newCategoryIcon = '📦';
        $this->resetErrorBag();
    }

    public function saveCategory(): void
    {
        $this->newCategoryName = trim($this->newCategoryName);

        $this->validate([
            'newCategoryName' => ['required', 'string', 'min:2', 'max:100', Rule::unique('categories', 'name')->ignore($this->editingCategoryId)],
            'newCategoryIcon' => ['required', 'string', 'max:10'],
        ], [
            'newCategoryName.required' => 'Nama kategori wajib diisi.',
            'newCategoryName.min' => 'Nama kategori minimal 2 huruf.',
            'newCategoryName.unique' => 'Nama kategori ini sudah dipakai.',
            'newCategoryIcon.required' => 'Isi satu emoji sebagai ikon.',
        ]);

        if ($this->editingCategoryId) {
            // Slug sengaja dipertahankan agar tautan katalog lama tetap berlaku
            $category = Category::findOrFail($this->editingCategoryId);
            $category->update([
                'name' => $this->newCategoryName,
                'icon' => trim($this->newCategoryIcon),
            ]);
            $message = "Kategori {$category->name} diperbarui.";
        } else {
            $slug = Str::slug($this->newCategoryName) ?: 'kategori';
            if (Category::where('slug', $slug)->exists()) {
                $slug .= '-' . strtolower(Str::random(3));
            }

            $category = Category::create([
                'name' => $this->newCategoryName,
                'slug' => $slug,
                'icon' => trim($this->newCategoryIcon),
                'sort_order' => (Category::max('sort_order') ?? 0) + 1,
                'is_active' => true,
            ]);

            $this->category_id = $category->id;
            $message = "Kategori {$category->name} ditambahkan.";
        }

        Cache::forget('active_categories');
        Cache::forget(\App\Services\HomeHighlightService::CACHE_KEY);

        $this->resetCategoryForm();
        $this->dispatch('toast', message: $message, type: 'success');
    }

    public function confirmDeleteCategory(int $categoryId): void
    {
        $this->resetCategoryForm();
        $this->deletingCategoryId = $categoryId;
    }

    public function deleteCategory(): void
    {
        $category = Category::withCount('products')->findOrFail($this->deletingCategoryId);

        // Produk tidak boleh kehilangan kategori: pindahkan dulu sebelum menghapus
        if ($category->products_count > 0) {
            $this->validate([
                'moveToCategoryId' => ['required', 'exists:categories,id', Rule::notIn([$category->id])],
            ], [
                'moveToCategoryId.required' => 'Pilih kategori tujuan untuk produknya.',
                'moveToCategoryId.not_in' => 'Pilih kategori lain sebagai tujuan.',
            ]);
        }

        DB::transaction(function () use ($category) {
            if ($category->products_count > 0) {
                $category->products()->update(['category_id' => $this->moveToCategoryId]);
            }

            $category->delete();
        });

        Cache::forget('active_categories');
        Cache::forget(\App\Services\HomeHighlightService::CACHE_KEY);

        if ($this->categoryFilter === (string) $category->id) {
            $this->categoryFilter = '';
            $this->resetPage();
        }

        if ($this->category_id === $category->id) {
            $this->category_id = null;
        }

        $this->resetCategoryForm();
        $this->dispatch('toast', message: "Kategori {$category->name} dihapus.", type: 'success');
    }

    /** Rapikan alias pencarian: spasi ganda dibuang, kosong menjadi null. */
    private function normalizedKeywords(): ?string
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', $this->search_keywords));

        return $clean !== '' ? $clean : null;
    }

    private function resetProductForm(): void
    {
        $this->reset([
            'editingProductId',
            'category_id',
            'name',
            'description',
            'search_keywords',
            'photo',
            'newPhotos',
            'savedImages',
            'units',
            'enableStockCorrection',
            'correctionReason',
        ]);
        $this->productType = 'unit';
        $this->base_unit = 'pcs';
        $this->stock_qty = 0;
        $this->correctedStockQty = 0;
        $this->min_stock_alert = 5;
        $this->is_active = true;
        $this->initialStockUnitIndex = 'base';
        $this->initialStockMultiplier = 0;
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
        $categories = Category::withCount('products')->orderBy('sort_order')->get();
        $lowStockCount = Product::whereColumn('stock_qty', '<=', 'min_stock_alert')->count();

        $products = Product::with(['category', 'units'])
            ->when($this->categoryFilter !== '', fn($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->onlyLowStock, fn($q) => $q->whereColumn('stock_qty', '<=', 'min_stock_alert'))
            ->when(trim($this->search) !== '', fn($q) => $q->where('name', 'like', '%' . trim($this->search) . '%'))
            ->orderBy('name')
            ->paginate(15);

        $restockProduct = $this->restockProductId
            ? Product::with('units')->find($this->restockProductId)
            : null;

        $historyProduct = $this->historyProductId
            ? Product::with(['stockLogs' => fn($q) => $q->limit(30)])->find($this->historyProductId)
            : null;

        return view('livewire.admin.product-manager', [
            'categories' => $categories,
            'products' => $products,
            'lowStockCount' => $lowStockCount,
            'restockProduct' => $restockProduct,
            'historyProduct' => $historyProduct,
        ]);
    }
}