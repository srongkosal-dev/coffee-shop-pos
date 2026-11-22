<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiningTable extends Model
{
    use HasFactory;

    public const AVAILABLE = 'available';
    public const OCCUPIED = 'occupied';

    /** Default values for new records (same as the database defaults). */
    protected $attributes = ['status' => 'available', 'is_active' => true];

    protected $fillable = ['table_number', 'capacity', 'status', 'is_active'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'is_active' => 'boolean'];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
