<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WarehouseItem extends Model
{
    use SoftDeletes;

    public const SHOW_OUTSIDE_STOCK_SETTING = 'warehouse_show_outside_stock';

    public const OUTSIDE_STOCK_CATEGORY = 'Luar Stok';

    protected $fillable = [
        'name',
        'tahun',
        'unit',
        'price',
        'sumber_pengadaan',
        'kategori_stok',
        'deletion_reason',
        'deleted_at_stock',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public static function showsOutsideStock(): bool
    {
        return Setting::getValue(self::SHOW_OUTSIDE_STOCK_SETTING, 'on') === 'on';
    }

    public static function isOutsideStockVisible(): bool
    {
        $user = auth()->user();

        return self::showsOutsideStock()
            || ($user?->hasRole('kabak_bekum') && ! $user->hasAnyRole(['superadmin', 'kepala_gudang', 'admin_gudang']));
    }

    public function scopeVisibleInWarehouse(Builder $query): Builder
    {
        return self::isOutsideStockVisible()
            ? $query
            : $query->outsideStock(false);
    }

    public function scopeOutsideStock(Builder $query, bool $outside = true): Builder
    {
        $operator = $outside ? '=' : '!=';

        return $query->whereRaw("LOWER(TRIM(kategori_stok)) {$operator} ?", [strtolower(self::OUTSIDE_STOCK_CATEGORY)]);
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->visibleInWarehouse();
    }

    /**
     * Format harga ke Rupiah
     */
    public function getFormattedPriceAttribute(): string
    {
        $price = (float) $this->price;
        $decimals = floor($price) == $price ? 0 : 2;

        return 'Rp '.number_format($price, $decimals, ',', '.');
    }

    public function sizes(): HasMany
    {
        return $this->hasMany(WarehouseItemSize::class);
    }
}
