<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteProduct extends Model
{
    protected $fillable = ['site_id','remote_id','name','sku','price','raw'];
    protected $casts = ['raw' => 'array'];

    public function site(){ return $this->belongsTo(Site::class); }
}
