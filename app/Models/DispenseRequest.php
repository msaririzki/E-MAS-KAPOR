<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DispenseRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'reason',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisibleInWarehouse(Builder $query): Builder
    {
        if (WarehouseItem::isOutsideStockVisible()) {
            return $query;
        }

        $hiddenReferences = self::hiddenWarehouseReferences();
        if ($hiddenReferences['items'] === []) {
            return $query;
        }

        // Existing requests store item and size IDs in either of two JSON payload formats.
        $hiddenIds = (clone $query)->withoutEagerLoads()->reorder()->select(['id', 'payload'])
            ->lazyById()
            ->filter(fn (self $request) => self::payloadIncludesHiddenItems($request->payload ?? [], $hiddenReferences))
            ->pluck('id')->all();

        return $query->whereIntegerNotInRaw('id', $hiddenIds);
    }

    public static function payloadIncludesHiddenItems(array $payload, ?array $hiddenReferences = null): bool
    {
        if ($hiddenReferences === null) {
            if (WarehouseItem::isOutsideStockVisible()) {
                return false;
            }

            $hiddenReferences = self::hiddenWarehouseReferences();
        }

        if (($payload['dispense_method'] ?? 'method_1') === 'method_1') {
            return array_intersect($hiddenReferences['sizes'], data_get($payload, 'items.*.sizes.*.warehouse_item_size_id', [])) !== [];
        }

        if (array_intersect($hiddenReferences['items'], (array) ($payload['selected_items'] ?? [])) !== []) {
            return true;
        }

        $sizeIds = collect($payload['quantities_size'] ?? [])->flatMap(
            fn ($items) => collect($items)->flatMap(fn ($sizes) => array_keys((array) $sizes)),
        );

        return array_intersect($hiddenReferences['sizes'], $sizeIds->all()) !== [];
    }

    private static function hiddenWarehouseReferences(): array
    {
        $items = WarehouseItem::withTrashed()->outsideStock();

        return [
            'items' => $items->pluck('id')->all(),
            'sizes' => WarehouseItemSize::withTrashed()->whereIn('warehouse_item_id', $items->select('id'))
                ->pluck('id')->all(),
        ];
    }

    public function getParsedItemsAttribute()
    {
        $payload = $this->payload;
        $method = $payload['dispense_method'] ?? 'method_1';
        $items = [];
        
        if ($method === 'method_1') {
            $satker = \App\Models\Satker::find($payload['satker_id'] ?? 0);
            $satkerName = $satker ? $satker->name : '-';
            
            foreach ($payload['items'] ?? [] as $itemData) {
                foreach ($itemData['sizes'] ?? [] as $sizeData) {
                    $size = \App\Models\WarehouseItemSize::with('item')->find($sizeData['warehouse_item_size_id'] ?? 0);
                    if ($size && $sizeData['quantity'] > 0) {
                        $items[] = [
                            'tujuan' => $satkerName,
                            'barang' => $size->item->name ?? '-',
                            'ukuran' => $size->size_label ?? '-',
                            'jumlah' => $sizeData['quantity']
                        ];
                    }
                }
            }
        } else {
            $mode = $payload['m2_mode'] ?? 'acak';
            
            $selectedItems = $payload['selected_items'] ?? [];
            foreach ($selectedItems as $itemId) {
                $item = \App\Models\WarehouseItem::find($itemId);
                $itemName = $item ? $item->name : '-';
                
                foreach ($payload['selected_satkers'] ?? [] as $satkerId) {
                    $satker = \App\Models\Satker::find($satkerId);
                    $satkerName = $satker ? $satker->name : '-';
                    
                    if ($mode === 'ukuran') {
                        $sizes = $payload['quantities_size'][$satkerId][$itemId] ?? [];
                        foreach ($sizes as $sizeId => $qty) {
                            if ($qty > 0) {
                                $sizeObj = \App\Models\WarehouseItemSize::find($sizeId);
                                $sizeLabel = $sizeObj ? $sizeObj->size_label : '-';
                                $items[] = [
                                    'tujuan' => $satkerName,
                                    'barang' => $itemName,
                                    'ukuran' => $sizeLabel,
                                    'jumlah' => $qty
                                ];
                            }
                        }
                    } else {
                        $qty = $payload['quantities'][$satkerId][$itemId] ?? 0;
                        if ($qty > 0) {
                            $items[] = [
                                'tujuan' => $satkerName,
                                'barang' => $itemName,
                                'ukuran' => 'Acak',
                                'jumlah' => $qty
                            ];
                        }
                    }
                }
            }
        }
        
        return $items;
    }
}
