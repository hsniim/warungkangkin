<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\Banner;
use App\Services\BannerService;
use App\Services\ImageOptimizerService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class BannerManager extends Component
{
      use WithFileUploads;

      public bool $showForm = false;
      public ?int $editingId = null;

      public $image = null;
      public string $alt = '';
      public string $href = '';
      public string $starts_on = '';
      public string $ends_on = '';

      public function openCreate(): void
      {
            if (Banner::count() >= BannerService::MAX) {
                  $this->dispatch('toast', message: 'Maksimal ' . BannerService::MAX . ' banner. Hapus salah satu dulu.', type: 'error');
                  return;
            }

            $this->resetForm();
            $this->showForm = true;
      }

      public function openEdit(int $id): void
      {
            $banner = Banner::findOrFail($id);

            $this->resetForm();
            $this->editingId = $banner->id;
            $this->alt = $banner->alt;
            $this->href = (string) $banner->href;
            $this->starts_on = $banner->starts_on?->toDateString() ?? '';
            $this->ends_on = $banner->ends_on?->toDateString() ?? '';
            $this->showForm = true;
      }

      public function closeForm(): void
      {
            $this->resetForm();
      }

      public function save(ImageOptimizerService $imageOptimizer): void
      {
            $this->href = trim($this->href);

            $this->validate([
                  'image' => [$this->editingId ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                  'alt' => ['required', 'string', 'max:120'],
                  // Hanya jalur internal ("/produk") atau https
                  'href' => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)\S*|https://\S+)$#i'],
                  'starts_on' => ['nullable', 'date'],
                  'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            ], [
                  'image.required' => 'Pilih gambar banner dulu.',
                  'image.image' => 'Berkas harus berupa gambar.',
                  'image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
                  'image.max' => 'Ukuran gambar maksimal 5 MB.',
                  'alt.required' => 'Isi deskripsi singkat banner.',
                  'href.regex' => 'Tautan harus diawali "/" (halaman toko, mis. /produk) atau "https://".',
                  'ends_on.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
            ]);

            if (! $this->editingId && Banner::count() >= BannerService::MAX) {
                  $this->addError('image', 'Maksimal ' . BannerService::MAX . ' banner.');
                  return;
            }

            $banner = $this->editingId ? Banner::findOrFail($this->editingId) : new Banner(['sort_order' => (int) Banner::max('sort_order') + 1]);
            $old = $banner->exists ? $banner->only(['alt', 'href', 'starts_on', 'ends_on', 'is_active']) : [];

            if ($this->image) {
                  $previous = $banner->image_path;
                  $banner->image_path = $imageOptimizer->storeOptimized($this->image, 'banners', 1600, 82);
                  if ($previous) {
                        Storage::disk('public')->delete($previous);
                  }
            }

            $banner->fill([
                  'alt' => trim($this->alt),
                  'href' => $this->href !== '' ? $this->href : null,
                  'starts_on' => $this->starts_on !== '' ? $this->starts_on : null,
                  'ends_on' => $this->ends_on !== '' ? $this->ends_on : null,
            ])->save();

            AdminAuditLog::record($old === [] ? 'banner.created' : 'banner.updated', $banner, $old, $banner->only(['alt', 'href', 'starts_on', 'ends_on', 'is_active']));
            BannerService::forget();

            $this->resetForm();
            $this->dispatch('toast', message: 'Banner disimpan.', type: 'success');
      }

      public function toggleActive(int $id): void
      {
            $banner = Banner::findOrFail($id);
            $banner->update(['is_active' => ! $banner->is_active]);

            AdminAuditLog::record('banner.toggled', $banner, [], ['is_active' => $banner->is_active]);
            BannerService::forget();
      }

      /** Geser urutan: -1 ke depan, +1 ke belakang. */
      public function move(int $id, int $direction): void
      {
            $banners = Banner::orderBy('sort_order')->orderBy('id')->get()->values();
            $index = $banners->search(fn(Banner $b) => $b->id === $id);

            if ($index === false) {
                  return;
            }

            $target = $index + ($direction < 0 ? -1 : 1);
            if ($target < 0 || $target >= $banners->count()) {
                  return;
            }

            $ordered = $banners->all();
            [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];

            foreach ($ordered as $position => $banner) {
                  if ($banner->sort_order !== $position) {
                        $banner->update(['sort_order' => $position]);
                  }
            }

            BannerService::forget();
      }

      public function delete(int $id): void
      {
            $banner = Banner::findOrFail($id);
            $path = $banner->image_path;
            $snapshot = $banner->only(['alt', 'href']);

            $banner->delete();
            if ($path) {
                  Storage::disk('public')->delete($path);
            }

            AdminAuditLog::record('banner.deleted', Banner::class, $snapshot, []);
            BannerService::forget();
            $this->dispatch('toast', message: 'Banner dihapus.', type: 'success');
      }

      private function resetForm(): void
      {
            $this->reset(['showForm', 'editingId', 'image', 'alt', 'href', 'starts_on', 'ends_on']);
            $this->resetValidation();
      }

      public function render()
      {
            $banners = Banner::orderBy('sort_order')->orderBy('id')->get();

            return view('livewire.admin.banner-manager', [
                  'banners' => $banners,
                  'today' => Carbon::today(),
                  'max' => BannerService::MAX,
                  'editing' => $this->editingId ? $banners->firstWhere('id', $this->editingId) : null,
            ]);
      }
}