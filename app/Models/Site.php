<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    protected $fillable = ['code', 'name', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
