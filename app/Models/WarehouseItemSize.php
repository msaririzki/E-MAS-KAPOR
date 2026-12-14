<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WarehouseItemSize extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'warehouse_item_id',
        'size_label',
        'stock',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(WarehouseItem::class, 'warehouse_item_id');
    }

    public function scopeVisibleInWarehouse(Builder $query): Builder
    {
        return WarehouseItem::isOutsideStockVisible()
            ? $query
            : $query->whereHas('item', fn (Builder $item) => $item->withTrashed()->outsideStock(false));
    }
}
