<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductManager;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryOrderTest extends TestCase
{
    use RefreshDatabase;

    private function cats(): array
    {
        Cache::flush();

        return collect(['A', 'B', 'C', 'D'])->map(fn ($n, $i) => Category::create([
            'name' => $n, 'slug' => strtolower($n), 'sort_order' => $i + 1, 'is_active' => true,
        ]))->all();
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'phone' => '081355550899', 'password' => 'Rahasia-Panjang-123', 'role' => 'admin']);
    }

    public function test_drag_moves_category_and_updates_storefront_order(): void
    {
        [$a, $b, $c, $d] = $this->cats();
        $this->assertSame(['A', 'B', 'C', 'D'], Category::activeList()->pluck('name')->all());

        $admin = $this->admin();
        Livewire::actingAs($admin)->test(ProductManager::class)->call('sortCategory', $d->id, 1);

        $this->assertSame(['A', 'D', 'B', 'C'], Category::orderBy('sort_order')->pluck('name')->all());
        $this->assertSame(['A', 'D', 'B', 'C'], Category::activeList()->pluck('name')->all());

        Livewire::actingAs($admin)->test(ProductManager::class)->call('sortCategory', $a->id, 3);
        $this->assertSame(['D', 'B', 'C', 'A'], Category::orderBy('sort_order')->pluck('name')->all());
    }

    public function test_unknown_category_is_ignored(): void
    {
        $this->cats();
        Livewire::actingAs($this->admin())->test(ProductManager::class)->call('sortCategory', 9999, 0);
        $this->assertSame(['A', 'B', 'C', 'D'], Category::orderBy('sort_order')->pluck('name')->all());
    }
}