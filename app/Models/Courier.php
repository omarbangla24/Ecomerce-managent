<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Courier extends Model
{
    protected $fillable = ['name','slug','is_active','config'];

    protected $casts = ['config' => 'array', 'is_active' => 'boolean'];

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
