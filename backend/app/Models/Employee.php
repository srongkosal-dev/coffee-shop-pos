<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    /** Default values for new records (same as the database defaults). */
    protected $attributes = ['status' => 'active', 'salary' => 0];

    protected $fillable = [
        'employee_code', 'first_name', 'last_name', 'gender', 'phone', 'email',
        'address', 'position', 'salary', 'hire_date', 'status',
    ];

    protected function casts(): array
    {
        return [
            'salary' => 'decimal:2',
            'hire_date' => 'date',
        ];
    }

    /** The login account linked to this employee (if any). */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
