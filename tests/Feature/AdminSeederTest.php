<?php

namespace Tests\Feature;

use App\Models\PaymentAccount;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
      use RefreshDatabase;

      // Langsung memanggil seeder (db:seed di produksi meminta konfirmasi interaktif).
      private function runSeeder(string $class): void
      {
            $seeder = $this->app->make($class);
            $seeder->setContainer($this->app);
            $seeder->run();
      }

      private function asProduction(array $admin): void
      {
            $this->app['env'] = 'production';
            config(['warung.admin' => array_merge(['name' => 'Pemilik', 'email' => '', 'phone' => '', 'password' => ''], $admin)]);
      }

      public function test_production_seed_creates_only_the_admin_from_env(): void
      {
            $this->asProduction(['phone' => '081355550001', 'password' => 'KataSandiKuat-2026']);

            $this->runSeeder(DatabaseSeeder::class);

            $this->assertSame(1, User::count());
            $admin = User::where('phone', '081355550001')->first();
            $this->assertSame('admin', $admin->role);
            $this->assertTrue(Hash::check('KataSandiKuat-2026', $admin->password));
            $this->assertSame(0, PaymentAccount::count());
            $this->assertSame(0, Product::count());
            $this->assertNull(User::where('phone', '081234567890')->first());
      }

      public function test_production_seed_refuses_missing_or_weak_credentials(): void
      {
            foreach (
                  [
                        ['phone' => '', 'password' => 'KataSandiKuat-2026'],
                        ['phone' => '081355550001', 'password' => ''],
                        ['phone' => '081355550001', 'password' => 'password'],
                        ['phone' => '081355550001', 'password' => 'pendek1'],
                        ['phone' => 'abc', 'password' => 'KataSandiKuat-2026'],
                  ] as $admin
            ) {
                  $this->asProduction($admin);
                  try {
                        $this->runSeeder(DatabaseSeeder::class);
                        $this->fail('Seeder seharusnya menolak kredensial: ' . json_encode($admin));
                  } catch (\RuntimeException $e) {
                        $this->assertSame(0, User::count());
                  }
            }
      }

      public function test_production_seed_is_idempotent_and_never_overwrites_password(): void
      {
            $this->asProduction(['phone' => '081355550001', 'password' => 'KataSandiKuat-2026']);
            $this->runSeeder(DatabaseSeeder::class);

            config(['warung.admin.password' => 'SandiLainYangBaru-99']);
            $this->runSeeder(DatabaseSeeder::class);

            $this->assertSame(1, User::count());
            $this->assertTrue(Hash::check('KataSandiKuat-2026', User::first()->password));
      }

      public function test_demo_seeder_refuses_to_run_in_production(): void
      {
            $this->app['env'] = 'production';

            $this->expectException(\RuntimeException::class);
            $this->runSeeder(DemoSeeder::class);
      }

      public function test_local_seed_still_provides_demo_data(): void
      {
            $this->runSeeder(DatabaseSeeder::class);

            $this->assertNotNull(User::where('phone', '081234567890')->first());
            $this->assertGreaterThan(0, Product::count());
      }
}