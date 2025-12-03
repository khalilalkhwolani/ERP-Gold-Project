<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * Observer للمنتجات - إبطال الكاش عند التغيير
 */
class ProductObserver
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Handle the Product "created" event.
     */
    public function created(Product $product): void
    {
        $this->invalidateProductCaches($product, 'created');
    }

    /**
     * Handle the Product "updated" event.
     */
    public function updated(Product $product): void
    {
        $this->invalidateProductCaches($product, 'updated');
    }

    /**
     * Handle the Product "deleted" event.
     */
    public function deleted(Product $product): void
    {
        $this->invalidateProductCaches($product, 'deleted');
    }

    /**
     * Handle the Product "restored" event.
     */
    public function restored(Product $product): void
    {
        $this->invalidateProductCaches($product, 'restored');
    }

    /**
     * Handle the Product "force deleted" event.
     */
    public function forceDeleted(Product $product): void
    {
        $this->invalidateProductCaches($product, 'force_deleted');
    }

    /**
     * إبطال الكاشات المرتبطة بالمنتجات
     */
    protected function invalidateProductCaches(Product $product, string $action): void
    {
        try {
            // إبطال كاش المنتجات النشطة
            $this->cacheService->invalidateCache('products_active');

            Log::info('Product cache invalidated', [
                'product_id' => $product->ProductID,
                'product_name' => $product->ProductName,
                'action' => $action
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to invalidate product cache', [
                'product_id' => $product->ProductID,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        }
    }
}