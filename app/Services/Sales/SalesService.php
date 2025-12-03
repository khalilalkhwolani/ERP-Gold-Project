<?php

namespace App\Services\Sales;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class SalesService
{
    /**
     * البحث عن المنتجات المتاحة في المستودع
     * 
     * # 🔍 عملية البحث عن المنتجات وجلب البيانات
     * ## آلية العمل الكاملة:
     * 
     * 1. التحقق من المدخلات (معرف المستودع والبحث)
     * 2. البحث في جدول inventory_items حسب المعايير:
     *    - الحالة: Available فقط
     *    - المستودع المحدد
     *    - عدد القطع > 0
     * 3. البحث عن:
     *    - كود الصنف (ItemCode)
     *    - اسم المنتج (ProductName)
     *    - كود المنتج (ProductCode)
     * 4. جلب العيار والمعلومات المرتبطة
     * 5. إرجاع مصفوفة البيانات المتكاملة (حد أقصى 50 نتيجة)
     * 
     * @param string|null $query البحث عن (اسم، كود، إلخ)
     * @param int|null $warehouseId معرف المستودع
     * @return \Illuminate\Support\Collection مجموعة المنتجات المتاحة
     */
    public function lookupAvailableItems(?string $query = '', ?int $warehouseId = null)
    {
        try {
            // التحقق من صحة معرف المستودع
            if (!$warehouseId || $warehouseId <= 0) {
                Log::warning('SalesService::lookupAvailableItems - Invalid warehouse ID', [
                    'warehouseId' => $warehouseId
                ]);
                return collect([]);
            }

            $query = trim($query);

            Log::info('SalesService::lookupAvailableItems called', [
                'warehouseId' => $warehouseId,
                'query' => $query
            ]);

            // SQL لجلب أحدث أسعار الذهب لكل عيار حتى تاريخ اليوم
            $latestPricesSql = "
                SELECT gp.category_id, gp.sell_price_per_gram
                FROM gold_prices gp
                INNER JOIN (
                    SELECT category_id, MAX(price_date) AS max_date
                    FROM gold_prices
                    WHERE price_date <= CURDATE()
                    GROUP BY category_id
                ) last
                ON last.category_id = gp.category_id AND last.max_date = gp.price_date
            ";

            // بناء الاستعلام الأساسي
            $query_builder = DB::table('inventory_items as ii')
                ->join('products as p', 'p.ProductID', '=', 'ii.ProductID')
                ->join('categories as purity_cat', 'purity_cat.CategoryID', '=', 'p.PurityID')
                ->leftJoin('categories as stone_cat', 'p.StoneTypeID', '=', 'stone_cat.CategoryID')
                ->leftJoin('warehouses as w', 'w.WarehouseID', '=', 'ii.WarehouseID')
                ->leftJoin(DB::raw("($latestPricesSql) lp"), 'lp.category_id', '=', 'p.PurityID')
                // الفلاتر الأساسية
                ->where('ii.WarehouseID', $warehouseId)
                ->where('ii.Status', 'Available')
                ->where('ii.PiecesCount', '>', 0);

            // إذا تم إدخال نص البحث
            if ($query !== '') {
                $like = "%$query%";
                $query_builder->where(function ($sub) use ($like) {
                    $sub->where('ii.ItemCode', 'like', $like)          // كود الصنف
                        ->orWhere('p.ProductName', 'like', $like)       // اسم المنتج
                        ->orWhere('p.ProductCode', 'like', $like);      // كود المنتج
                });
            }

            // تنفيذ الاستعلام وجلب البيانات
            $items = $query_builder
                ->orderBy('p.ProductName')
                ->orderBy('ii.ItemCode')
                ->limit(50)
                ->get([
                    'ii.ItemID',
                    'ii.ItemCode',
                    'p.ProductID',
                    'p.ProductName',
                    'p.ProductCode',
                    'p.PurityID',
                    'purity_cat.CategoryName as PurityName',
                    DB::raw('(ii.TotalWeight - COALESCE(ii.StoneWeight, 0)) as NetGoldWeight'),
                    'ii.TotalWeight',
                    'ii.StoneWeight',
                    'ii.LaborCost',
                    'ii.StonePrice',
                    'p.CostPrice',
                    'w.WarehouseName',
                    DB::raw('COALESCE(lp.sell_price_per_gram, purity_cat.SellPricePerGram, 0) as CurrentPricePerGram')
                ]);

            // تحويل النتائج إلى صيغة موحدة
            $results = $items->map(function ($item) {
                return [
                    'ItemID' => $item->ItemID,
                    'ItemCode' => $item->ItemCode,
                    'ProductID' => $item->ProductID,
                    'ProductName' => $item->ProductName,
                    'ProductCode' => $item->ProductCode,
                    'PurityID' => $item->PurityID,
                    'PurityName' => $item->PurityName,
                    'NetGoldWeight' => (float) $item->NetGoldWeight,
                    'TotalWeight' => (float) $item->TotalWeight,
                    'StoneWeight' => (float) $item->StoneWeight,
                    'LaborCost' => (float) $item->LaborCost,
                    'StonePrice' => (float) $item->StonePrice,
                    'CostPrice' => (float) $item->CostPrice,
                    'WarehouseName' => $item->WarehouseName,
                    'CurrentPricePerGram' => (float) $item->CurrentPricePerGram,
                ];
            });

            Log::info('SalesService::lookupAvailableItems - Results found', [
                'count' => $results->count(),
                'warehouseId' => $warehouseId
            ]);

            return $results;

        } catch (Exception $e) {
            Log::error('SalesService::lookupAvailableItems - Error', [
                'message' => $e->getMessage(),
                'warehouseId' => $warehouseId,
                'query' => $query
            ]);
            return collect([]);
        }
    }

    /**
     * جلب تفاصيل صنف واحد
     * 
     * @param int $itemId معرف الصنف
     * @return array|null تفاصيل الصنف أو null
     */
    public function getItemDetails(int $itemId): ?array
    {
        try {
            $latestPricesSql = "
                SELECT gp.category_id, gp.sell_price_per_gram
                FROM gold_prices gp
                INNER JOIN (
                    SELECT category_id, MAX(price_date) AS max_date
                    FROM gold_prices
                    WHERE price_date <= CURDATE()
                    GROUP BY category_id
                ) last
                ON last.category_id = gp.category_id AND last.max_date = gp.price_date
            ";

            $item = DB::table('inventory_items as ii')
                ->join('products as p', 'p.ProductID', '=', 'ii.ProductID')
                ->join('categories as purity_cat', 'purity_cat.CategoryID', '=', 'p.PurityID')
                ->leftJoin('warehouses as w', 'w.WarehouseID', '=', 'ii.WarehouseID')
                ->leftJoin(DB::raw("($latestPricesSql) lp"), 'lp.category_id', '=', 'p.PurityID')
                ->where('ii.ItemID', $itemId)
                ->where('ii.Status', 'Available')
                ->first([
                    'ii.ItemID',
                    'ii.ItemCode',
                    'p.ProductID',
                    'p.ProductName',
                    'p.ProductCode',
                    'p.PurityID',
                    'purity_cat.CategoryName as PurityName',
                    DB::raw('(ii.TotalWeight - COALESCE(ii.StoneWeight, 0)) as NetGoldWeight'),
                    'ii.TotalWeight',
                    'ii.StoneWeight',
                    'ii.LaborCost',
                    'ii.StonePrice',
                    'p.CostPrice',
                    'w.WarehouseName',
                    DB::raw('COALESCE(lp.sell_price_per_gram, purity_cat.SellPricePerGram, 0) as CurrentPricePerGram')
                ]);

            if (!$item) {
                return null;
            }

            return [
                'ItemID' => $item->ItemID,
                'ItemCode' => $item->ItemCode,
                'ProductID' => $item->ProductID,
                'ProductName' => $item->ProductName,
                'ProductCode' => $item->ProductCode,
                'PurityID' => $item->PurityID,
                'PurityName' => $item->PurityName,
                'NetGoldWeight' => (float) $item->NetGoldWeight,
                'TotalWeight' => (float) $item->TotalWeight,
                'StoneWeight' => (float) $item->StoneWeight,
                'LaborCost' => (float) $item->LaborCost,
                'StonePrice' => (float) $item->StonePrice,
                'CostPrice' => (float) $item->CostPrice,
                'WarehouseName' => $item->WarehouseName,
                'CurrentPricePerGram' => (float) $item->CurrentPricePerGram,
            ];

        } catch (Exception $e) {
            Log::error('SalesService::getItemDetails - Error', [
                'message' => $e->getMessage(),
                'itemId' => $itemId
            ]);
            return null;
        }
    }

    /**
     * حساب سعر المنتج الكلي بناءً على أسعار الذهب الحالية
     * 
     * @param array $item تفاصيل الصنف
     * @return array المنتج مع السعر المحسوب
     */
    public function calculateItemPrice(array $item): array
    {
        try {
            // حساب سعر الذهب = الوزن الصافي × سعر الجرام
            $goldPrice = $item['NetGoldWeight'] * $item['CurrentPricePerGram'];
            
            // السعر الكلي = سعر الذهب + تكلفة المصنعية + سعر الأحجار
            $totalPrice = $goldPrice + $item['LaborCost'] + $item['StonePrice'];

            return array_merge($item, [
                'GoldPrice' => round($goldPrice, 2),
                'TotalPrice' => round($totalPrice, 2),
            ]);

        } catch (Exception $e) {
            Log::error('SalesService::calculateItemPrice - Error', [
                'message' => $e->getMessage()
            ]);
            return $item;
        }
    }

    /**
     * التحقق من توفر الصنف في المستودع
     * 
     * @param int $itemId معرف الصنف
     * @param int $warehouseId معرف المستودع
     * @return bool
     */
    public function isItemAvailable(int $itemId, int $warehouseId): bool
    {
        try {
            $exists = DB::table('inventory_items')
                ->where('ItemID', $itemId)
                ->where('WarehouseID', $warehouseId)
                ->where('Status', 'Available')
                ->where('PiecesCount', '>', 0)
                ->exists();

            return $exists;

        } catch (Exception $e) {
            Log::error('SalesService::isItemAvailable - Error', [
                'message' => $e->getMessage(),
                'itemId' => $itemId,
                'warehouseId' => $warehouseId
            ]);
            return false;
        }
    }

    /**
     * البحث عن الأصناف (دالة مساعدة)
     * 
     * @param string $search نص البحث
     * @param int $warehouseId معرف المستودع
     * @return array نتائج البحث
     */
    public function searchItems(string $search, int $warehouseId): array
    {
        return $this->lookupAvailableItems($search, $warehouseId)->toArray();
    }

    /**
     * إنشاء فاتورة مبيعات جديدة
     * 
     * @param array $data بيانات الفاتورة
     * @return array النتيجة
     */
    public function createSale(array $data): array
    {
        try {
            Log::info('SalesService::createSale - Starting', [
                'customer_id' => $data['customer_id'],
                'warehouse_id' => $data['warehouse_id'],
                'items_count' => count($data['items'] ?? [])
            ]);

            // هنا يتم إنشاء الفاتورة - سيتم تطويره لاحقاً
            // TODO: تطبيق منطق إنشاء الفاتورة الكامل

            return [
                'success' => true,
                'message' => 'تم إنشاء الفاتورة بنجاح',
                'data' => []
            ];

        } catch (Exception $e) {
            Log::error('SalesService::createSale - Error', [
                'message' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}