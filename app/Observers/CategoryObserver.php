<?php

namespace App\Observers;

use App\Models\Category;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * Observer للفئات - إبطال الكاش عند التغيير
 */
class CategoryObserver
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Handle the Category "created" event.
     */
    public function created(Category $category): void
    {
        $this->invalidateCategoryCaches($category, 'created');
    }

    /**
     * Handle the Category "updated" event.
     */
    public function updated(Category $category): void
    {
        $this->invalidateCategoryCaches($category, 'updated');
    }

    /**
     * Handle the Category "deleted" event.
     */
    public function deleted(Category $category): void
    {
        $this->invalidateCategoryCaches($category, 'deleted');
    }

    /**
     * Handle the Category "restored" event.
     */
    public function restored(Category $category): void
    {
        $this->invalidateCategoryCaches($category, 'restored');
    }

    /**
     * Handle the Category "force deleted" event.
     */
    public function forceDeleted(Category $category): void
    {
        $this->invalidateCategoryCaches($category, 'force_deleted');
    }

    /**
     * إبطال الكاشات المرتبطة بالفئات
     */
    protected function invalidateCategoryCaches(Category $category, string $action): void
    {
        try {
            // إبطال كاش الفئات
            $this->cacheService->invalidateCache('categories_all');

            Log::info('Category cache invalidated', [
                'category_id' => $category->CategoryID ?? $category->id,
                'category_name' => $category->CategoryName ?? $category->name,
                'action' => $action
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to invalidate category cache', [
                'category_id' => $category->CategoryID ?? $category->id,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        }
    }
}