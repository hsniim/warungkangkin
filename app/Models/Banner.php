<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
      protected $fillable = ['image_path', 'alt', 'href', 'starts_on', 'ends_on', 'sort_order', 'is_active'];

      protected function casts(): array
      {
            return [
                  'starts_on' => 'date',
                  'ends_on' => 'date',
                  'is_active' => 'boolean',
            ];
      }

      /** Status tayang pada tanggal tertentu: live | scheduled | ended | inactive */
      public function statusOn(\Illuminate\Support\Carbon $today): string
      {
            return match (true) {
                  ! $this->is_active => 'inactive',
                  $this->starts_on && $today->lt($this->starts_on) => 'scheduled',
                  $this->ends_on && $today->gt($this->ends_on) => 'ended',
                  default => 'live',
            };
      }
}