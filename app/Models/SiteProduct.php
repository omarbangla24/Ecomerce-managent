<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteProduct extends Model
{
    protected $fillable = ['site_id','remote_id','name','sku','price','raw'];

    protected $casts = ['raw' => 'array', 'price' => 'decimal:2'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
