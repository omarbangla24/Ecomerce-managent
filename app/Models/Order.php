<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /**
     * Fillable columns
     */
    protected $fillable = [
        'site_id',
        'remote_id',
        'number',
        'status',
        'currency',

        'customer_name',
        'customer_phone',
        'customer_email',

        'total',
        'subtotal',
        'shipping_total',
        'discount_total',
        'tax_total',
        'payment_method',

        'shipping_address',
        'billing_address',

        'consignment_id',
        'tracking_code',
        'courier_slug',

        'placed_at',
        'updated_remote_at',

        'raw',
    ];

    /**
     * Casts
     */
    protected $casts = [
        'raw'               => 'array',
        'placed_at'         => 'datetime',
        'updated_remote_at' => 'datetime',
        // Money precision (keeps numeric; use number_format in views)
        'total'             => 'decimal:2',
        'subtotal'          => 'decimal:2',
        'shipping_total'    => 'decimal:2',
        'discount_total'    => 'decimal:2',
        'tax_total'         => 'decimal:2',
    ];

    /* -----------------------------------------------------------------
     |  Relationships
     |------------------------------------------------------------------*/

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

 public function notes(){ return $this->hasMany(\App\Models\OrderNote::class)->latest(); }
public function internalNotes(){ return $this->notes()->where('type','internal'); }
public function customerNotes(){ return $this->notes()->where('type','customer'); }


    public function activities(): HasMany
    {
        return $this->hasMany(OrderActivity::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /* -----------------------------------------------------------------
     |  Query Scopes (ফিল্টার/সার্চের জন্য)
     |------------------------------------------------------------------*/

    /**
     * Generic filter aggregator: $filters = [
     *   'site_id' => 1, 'status' => 'processing',
     *   'consignment_id' => '1424', 'search' => '018',
     *   'from' => '2025-09-01', 'to' => '2025-09-17'
     * ]
     */
    public function scopeFilter(Builder $q, array $filters): Builder
    {
        return $q
            ->when(!empty($filters['site_id']), fn ($qq) => $qq->where('site_id', $filters['site_id']))
            ->when(!empty($filters['status']), fn ($qq) => $qq->where('status', $filters['status']))
            ->when(!empty($filters['consignment_id']), fn ($qq) =>
                $qq->where('consignment_id', 'like', '%'.$filters['consignment_id'].'%'))
            ->when(!empty($filters['from']), fn ($qq) => $qq->whereDate('placed_at', '>=', $filters['from']))
            ->when(!empty($filters['to']), fn ($qq) => $qq->whereDate('placed_at', '<=', $filters['to']))
            ->when(!empty($filters['search']), function ($qq) use ($filters) {
                $s = $filters['search'];
                $qq->where(function ($w) use ($s) {
                    $w->where('number', 'like', "%{$s}%")
                      ->orWhere('remote_id', 'like', "%{$s}%")
                      ->orWhere('customer_name', 'like', "%{$s}%")
                      ->orWhere('customer_phone', 'like', "%{$s}%")
                      ->orWhere('customer_email', 'like', "%{$s}%");
                });
            });
    }

    public function scopeSite(Builder $q, int|string $siteId): Builder
    {
        return $q->where('site_id', $siteId);
    }

    public function scopeStatus(Builder $q, string $status): Builder
    {
        return $q->where('status', $status);
    }

    public function scopePlacedBetween(Builder $q, ?string $from, ?string $to): Builder
    {
        return $q
            ->when($from, fn ($qq) => $qq->whereDate('placed_at', '>=', $from))
            ->when($to, fn ($qq) => $qq->whereDate('placed_at', '<=', $to));
    }

    public function scopeQuickSearch(Builder $q, string $term): Builder
    {
        return $q->where(function ($w) use ($term) {
            $w->where('number', 'like', "%{$term}%")
              ->orWhere('remote_id', 'like', "%{$term}%")
              ->orWhere('customer_name', 'like', "%{$term}%")
              ->orWhere('customer_phone', 'like', "%{$term}%")
              ->orWhere('customer_email', 'like', "%{$term}%");
        });
    }

    /* -----------------------------------------------------------------
     |  Helpers
     |------------------------------------------------------------------*/

    /**
     * Recalculate subtotal/total from items + shipping/tax/discount.
     * (ম্যানুয়াল অর্ডারের পরে ব্যবহার করতে পারেন)
     */
    public function recomputeTotals(bool $save = true): static
    {
        $subtotal = $this->items()->get()->reduce(function ($sum, OrderItem $it) {
            return $sum + ($it->price * $it->quantity);
        }, 0);

        $this->subtotal = $subtotal;
        $this->total    = max(0, $subtotal + (float)$this->shipping_total - (float)$this->discount_total + (float)$this->tax_total);

        if ($save) {
            $this->save();
        }

        return $this;
    }

    /**
     * Convenience: is this a Woo order (remote id numeric)?
     */
    public function isRemoteWoo(): bool
    {
        return is_numeric($this->remote_id);
    }
public function tasks(){ return $this->hasMany(\App\Models\OrderTask::class); }

    /**
     * Add inline note + activity log
     */
    public function addInlineNote(int $userId, string $text): OrderNote
    {
        $note = $this->notes()->create([
            'user_id' => $userId,
            'note'    => $text,
        ]);

        $this->activities()->create([
            'user_id' => $userId,
            'type'    => 'note_added',
            'meta'    => ['note_id' => $note->id],
        ]);

        return $note;
    }

    /**
     * Change status + activity log
     */
    public function changeStatus(string $to, ?int $userId = null): static
    {
        $from = $this->status;
        $this->status = $to;
        $this->save();

        $this->activities()->create([
            'user_id' => $userId,
            'type'    => 'status_changed',
            'meta'    => ['from' => $from, 'to' => $to],
        ]);

        return $this;
    }
    public function shipment() // latest shipment (Laravel 9+)
{
    return $this->hasOne(\App\Models\Shipment::class)->latestOfMany();
}

public function getConsignmentDisplayAttribute(): ?string
{
    return $this->consignment_id ?: $this->shipment?->consignment_id;
}

public function getTrackingDisplayAttribute(): ?string
{
    return $this->tracking_code ?: $this->shipment?->tracking_code;
}

}
