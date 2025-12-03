<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\Account;
use App\Models\Product;
use App\Models\Currency;
use App\Models\Warehouse;
use App\Models\Category;

/**
 * خدمة التخزين المؤقت الشاملة للنظام
 * 
 * هذه الخدمة تدير التخزين المؤقت لجميع البيانات المتكررة في النظام
 * مع آلية إبطال ذكية عند حدوث تغييرات
 */
class CacheService
{
    // مفاتيح الكاش الأساسية
    const CACHE_KEYS = [
        'accounts_tree' => 'accounts:tree',
        'accounts_suppliers' => 'accounts:suppliers',
        'accounts_customers' => 'accounts:customers',
        'accounts_cashbanks' => 'accounts:cashbanks',
        'accounts_all_active' => 'accounts:all_active',
        'products_active' => 'products:active',
        'currencies_all' => 'currencies:all',
        'warehouses_all' => 'warehouses:all',
        'categories_all' => 'categories:all',
        // gold prices: per category and type per date cache key
        'gold_price' => 'gold_price:%d:%s:%s', // category_id, type(buy|sell), date(YYYY-MM-DD)
    ];

    // مدة التخزين المؤقت (بالدقائق)
    const CACHE_TTL = [
        'accounts' => 60,      // ساعة واحدة
        'products' => 30,      // 30 دقيقة
        'currencies' => 120,   // ساعتان
        'warehouses' => 60,    // ساعة واحدة
        'categories' => 60,    // ساعة واحدة
        'gold_price' => 10,    // 10 دقائق
    ];

    /**
     * الحصول على شجرة الحسابات الكاملة
     */
    public function getAccountsTree(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['accounts_tree'],
            now()->addMinutes(self::CACHE_TTL['accounts']),
            function () {
                Log::info('CacheService: Loading accounts tree from database');
                return Account::with(['balances.currency'])
                    ->where('IsActive', true)
                    ->orderBy('AccountName')
                    ->get();
            }
        );
    }

    /**
     * الحصول على قائمة الموردين
     */
    public function getSuppliers(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['accounts_suppliers'],
            now()->addMinutes(self::CACHE_TTL['accounts']),
            function () {
                Log::info('CacheService: Loading suppliers from database');
                return Account::where('AccountType', 'Supplier')
                    ->where('IsActive', true)
                    ->where('is_group', false)
                    ->orderBy('AccountName')
                    ->get();
            }
        );
    }

    /**
     * الحصول على قائمة العملاء
     */
    public function getCustomers(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['accounts_customers'],
            now()->addMinutes(self::CACHE_TTL['accounts']),
            function () {
                Log::info('CacheService: Loading customers from database');
                return Account::where('AccountType', 'Customer')
                    ->where('IsActive', true)
                    ->where('is_group', false)
                    ->orderBy('AccountName')
                    ->get();
            }
        );
    }

    /**
     * الحصول على قائمة الصناديق والبنوك
     */
    public function getCashAndBanks(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['accounts_cashbanks'],
            now()->addMinutes(self::CACHE_TTL['accounts']),
            function () {
                Log::info('CacheService: Loading cash and banks from database');
                return Account::whereIn('AccountType', ['Cashbox', 'Bank'])
                    ->where('IsActive', true)
                    ->where('is_group', false)
                    ->orderBy('AccountName')
                    ->get();
            }
        );
    }

    /**
     * الحصول على جميع الحسابات النشطة
     */
    public function getAllActiveAccounts(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['accounts_all_active'],
            now()->addMinutes(self::CACHE_TTL['accounts']),
            function () {
                Log::info('CacheService: Loading all active accounts from database');
                return Account::where('IsActive', true)
                    ->orderBy('AccountName')
                    ->get();
            }
        );
    }

    /**
     * الحصول على قائمة المنتجات النشطة
     */
    public function getActiveProducts(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['products_active'],
            now()->addMinutes(self::CACHE_TTL['products']),
            function () {
                Log::info('CacheService: Loading active products from database');
                return Product::where('IsActive', true)
                    ->with(['category', 'currency'])
                    ->orderBy('ProductName')
                    ->get();
            }
        );
    }

    /**
     * الحصول على قائمة العملات
     */
    public function getCurrencies(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['currencies_all'],
            now()->addMinutes(self::CACHE_TTL['currencies']),
            function () {
                Log::info('CacheService: Loading currencies from database');
                return Currency::orderBy('IsDefault', 'desc')
                    ->orderBy('CurrencyName')
                    ->get();
            }
        );
    }

    /**
     * الحصول على قائمة المخازن
     */
    public function getWarehouses(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['warehouses_all'],
            now()->addMinutes(self::CACHE_TTL['warehouses']),
            function () {
                Log::info('CacheService: Loading warehouses from database');
                return Warehouse::orderBy('WarehouseName')->get();
            }
        );
    }

    /**
     * الحصول على قائمة الفئات
     */
    public function getCategories(): \Illuminate\Database\Eloquent\Collection
    {
        return Cache::remember(
            self::CACHE_KEYS['categories_all'],
            now()->addMinutes(self::CACHE_TTL['categories']),
            function () {
                Log::info('CacheService: Loading categories from database');
                return Category::orderBy('CategoryName')->get();
            }
        );
    }

    /**
     * إبطال كاش الحسابات
     */
    public function invalidateAccountsCache(): void
    {
        $keys = [
            self::CACHE_KEYS['accounts_tree'],
            self::CACHE_KEYS['accounts_suppliers'],
            self::CACHE_KEYS['accounts_customers'],
            self::CACHE_KEYS['accounts_cashbanks'],
            self::CACHE_KEYS['accounts_all_active'],
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }

        Log::info('CacheService: Invalidated accounts cache');
    }

    /**
     * إبطال كاش المنتجات
     */
    public function invalidateProductsCache(): void
    {
        Cache::forget(self::CACHE_KEYS['products_active']);
        Log::info('CacheService: Invalidated products cache');
    }

    /**
     * إبطال كاش العملات
     */
    public function invalidateCurrenciesCache(): void
    {
        Cache::forget(self::CACHE_KEYS['currencies_all']);
        Log::info('CacheService: Invalidated currencies cache');
    }

    /**
     * إبطال كاش المخازن
     */
    public function invalidateWarehousesCache(): void
    {
        Cache::forget(self::CACHE_KEYS['warehouses_all']);
        Log::info('CacheService: Invalidated warehouses cache');
    }

    /**
     * إبطال كاش الفئات
     */
    public function invalidateCategoriesCache(): void
    {
        Cache::forget(self::CACHE_KEYS['categories_all']);
        Log::info('CacheService: Invalidated categories cache');
    }

    /**
     * إبطال كاش محدد
     */
    public function invalidateCache(string $cacheName): void
    {
        if (isset(self::CACHE_KEYS[$cacheName])) {
            Cache::forget(self::CACHE_KEYS[$cacheName]);
            Log::info("CacheService: Invalidated cache: {$cacheName}");
        }
    }

    /**
     * إبطال جميع الكاش
     */
    public function invalidateAllCache(): void
    {
        foreach (self::CACHE_KEYS as $name => $key) {
            // Skip parameterized keys like gold_price pattern
            if ($name === 'gold_price') continue;
            Cache::forget($key);
        }
        Log::info('CacheService: Invalidated all cache');
    }

    /**
     * سعر الذهب لعيار محدد وتاريخ معين (مع تخزين مؤقت قصير)
     * type: 'buy' | 'sell'
     */
    public function getGoldPrice(int $categoryId, string $type = 'sell', ?string $date = null): ?float
    {
        $type = $type === 'buy' ? 'buy' : 'sell';
        $date = $date ? date('Y-m-d', strtotime($date)) : date('Y-m-d');
        $cacheKey = sprintf(self::CACHE_KEYS['gold_price'], $categoryId, $type, $date);

        return Cache::remember($cacheKey, now()->addMinutes(self::CACHE_TTL['gold_price']), function () use ($categoryId, $type, $date) {
            \Log::info("CacheService: Loading gold price from DB for category={$categoryId}, type={$type}, date={$date}");
            $record = \App\Models\GoldPrice::where('category_id', $categoryId)
                ->whereDate('price_date', $date)
                ->orderByDesc('id')
                ->first();

            if (!$record) {
                // Fallback: latest price before the date
                $record = \App\Models\GoldPrice::where('category_id', $categoryId)
                    ->where('price_date', '<=', $date)
                    ->orderByDesc('price_date')
                    ->orderByDesc('id')
                    ->first();
            }

            if (!$record) return null;

            return (float) ($type === 'buy' ? $record->buy_price_per_gram : $record->sell_price_per_gram);
        });
    }

    /**
     * الحصول على إحصائيات الكاش
     */
    public function getCacheStats(): array
    {
        $stats = [];
        
        foreach (self::CACHE_KEYS as $name => $key) {
            // Skip parameterized keys like gold_price pattern
            if ($name === 'gold_price') {
                $stats[$name] = [
                    'key' => $key,
                    'exists' => false,
                    'size' => 0,
                    'items' => 0,
                    'note' => 'patterned key; not directly countable',
                ];
                continue;
            }

            $exists = Cache::has($key);
            $size = 0;
            $items = 0;
            
            if ($exists) {
                $data = Cache::get($key);
                $size = strlen(serialize($data));
                
                // حساب عدد العناصر
                if (is_array($data)) {
                    $items = count($data);
                } elseif (is_object($data) && method_exists($data, 'count')) {
                    $items = $data->count();
                } elseif ($data instanceof \Countable) {
                    $items = count($data);
                }
            }
            
            $stats[$name] = [
                'key' => $key,
                'exists' => $exists,
                'size' => $size,
                'items' => $items
            ];
        }

        return $stats;
    }

    /**
     * تسخين الكاش (تحميل جميع البيانات مسبقاً)
     */
    /**
     * تسخين كاش أسعار الذهب لليوم (جميع عيارات Purity لكلا النوعين)
     */
    public function warmGoldPricesForDate(?string $date = null): void
    {
        $date = $date ? date('Y-m-d', strtotime($date)) : date('Y-m-d');
        try {
            $purities = \App\Models\Category::where('CategoryType', 'Purity')->pluck('CategoryID');
            foreach ($purities as $cid) {
                foreach (['buy','sell'] as $t) {
                    // Calling will populate cache via remember()
                    $this->getGoldPrice((int)$cid, $t, $date);
                }
            }
            Log::info('CacheService: warmed gold prices', ['date' => $date, 'count' => count($purities)]);
        } catch (\Throwable $e) {
            Log::warning('CacheService: warmGoldPricesForDate failed', ['error' => $e->getMessage()]);
        }
    }

    public function warmUpCache(bool $force = false): void
    {
        Log::info('CacheService: Starting cache warm-up', ['force' => $force]);
        
        $this->getAccountsTree();
        $this->getSuppliers();
        $this->getCustomers();
        $this->getCashAndBanks();
        $this->getAllActiveAccounts();
        $this->getActiveProducts();
        $this->getCurrencies();
        $this->getWarehouses();
        $this->getCategories();

        // Gold prices for today
        $this->warmGoldPricesForDate(date('Y-m-d'));
        
        Log::info('CacheService: Cache warm-up completed');
    }

    /**
     * البحث في الحسابات المخزنة مؤقتاً
     */
    public function searchAccounts(string $query, string $type = null): \Illuminate\Database\Eloquent\Collection
    {
        $accounts = match($type) {
            'Supplier' => $this->getSuppliers(),
            'Customer' => $this->getCustomers(),
            'Cashbox', 'Bank' => $this->getCashAndBanks(),
            default => $this->getAllActiveAccounts()
        };

        return $accounts->filter(function ($account) use ($query) {
            return stripos($account->AccountName, $query) !== false;
        });
    }

    /**
     * البحث في المنتجات المخزنة مؤقتاً
     */
    public function searchProducts(string $query): \Illuminate\Database\Eloquent\Collection
    {
        $products = $this->getActiveProducts();

        return $products->filter(function ($product) use ($query) {
            return stripos($product->ProductName, $query) !== false ||
                   stripos($product->ProductCode ?? '', $query) !== false;
        });
    }


}