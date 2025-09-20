<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderTask extends Model
{
    protected $fillable = ['order_id','assign_to','title','note','status','due_at'];
    protected $casts = ['due_at'=>'datetime'];

    public function order(){ return $this->belongsTo(Order::class); }
    public function assignee(){ return $this->belongsTo(User::class, 'assign_to'); }
}
