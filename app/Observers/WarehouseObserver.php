<?php

namespace App\Observers;

use App\Models\Warehouse;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * Observer للمخازن - إبطال الكاش عند التغيير
 */
class WarehouseObserver
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Handle the Warehouse "created" event.
     */
    public function created(Warehouse $warehouse): void
    {
        $this->invalidateWarehouseCaches($warehouse, 'created');
    }

    /**
     * Handle the Warehouse "updated" event.
     */
    public function updated(Warehouse $warehouse): void
    {
        $this->invalidateWarehouseCaches($warehouse, 'updated');
    }

    /**
     * Handle the Warehouse "deleted" event.
     */
    public function deleted(Warehouse $warehouse): void
    {
        $this->invalidateWarehouseCaches($warehouse, 'deleted');
    }

    /**
     * Handle the Warehouse "restored" event.
     */
    public function restored(Warehouse $warehouse): void
    {
        $this->invalidateWarehouseCaches($warehouse, 'restored');
    }

    /**
     * Handle the Warehouse "force deleted" event.
     */
    public function forceDeleted(Warehouse $warehouse): void
    {
        $this->invalidateWarehouseCaches($warehouse, 'force_deleted');
    }

    /**
     * إبطال الكاشات المرتبطة بالمخازن
     */
    protected function invalidateWarehouseCaches(Warehouse $warehouse, string $action): void
    {
        try {
            // إبطال كاش المخازن
            $this->cacheService->invalidateCache('warehouses_all');

            Log::info('Warehouse cache invalidated', [
                'warehouse_id' => $warehouse->WarehouseID ?? $warehouse->id,
                'warehouse_name' => $warehouse->WarehouseName ?? $warehouse->name,
                'action' => $action
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to invalidate warehouse cache', [
                'warehouse_id' => $warehouse->WarehouseID ?? $warehouse->id,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        }
    }
}