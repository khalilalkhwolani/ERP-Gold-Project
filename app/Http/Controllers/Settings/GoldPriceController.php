<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\GoldPrice;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GoldPriceController extends Controller
{
    public function index(Request $request, CacheService $cacheService)
    {
        $this->authorize('manage_gold_prices');

        $date = $request->get('date', date('Y-m-d'));

        // Get Purity categories
        $purities = Category::where('CategoryType', 'Purity')
            ->orderBy('CategoryName')
            ->get();

        // Load latest price (for the date) per category
        $rows = [];
        foreach ($purities as $cat) {
            $buy = $cacheService->getGoldPrice($cat->CategoryID, 'buy', $date);
            $sell = $cacheService->getGoldPrice($cat->CategoryID, 'sell', $date);

            // Last updater info (for the exact date if exists)
            $last = GoldPrice::with('user')
                ->where('category_id', $cat->CategoryID)
                ->whereDate('price_date', '<=', $date)
                ->orderByDesc('price_date')
                ->orderByDesc('id')
                ->first();

            $rows[] = [
                'category' => $cat,
                'buy' => $buy,
                'sell' => $sell,
                'last_user' => $last?->user?->name,
                'last_at' => $last?->created_at,
            ];
        }

        return view('settings.gold_prices.index', [
            'date' => $date,
            'rows' => $rows,
        ]);
    }

    public function save(Request $request, CacheService $cacheService)
    {
        $this->authorize('manage_gold_prices');

        $validated = $request->validate([
            'category_id' => 'required|integer|exists:categories,CategoryID',
            'price_date' => 'required|date',
            'buy_price_per_gram' => 'nullable|numeric|min:0',
            'sell_price_per_gram' => 'nullable|numeric|min:0',
        ]);

        $userId = auth()->user()->UserID ?? null;
        $date = date('Y-m-d', strtotime($validated['price_date']));

        DB::transaction(function () use ($validated, $userId, $date) {
            $existing = GoldPrice::where('category_id', $validated['category_id'])
                ->whereDate('price_date', $date)
                ->first();

            if ($existing) {
                $existing->update([
                    'buy_price_per_gram' => $validated['buy_price_per_gram'],
                    'sell_price_per_gram' => $validated['sell_price_per_gram'],
                    'user_id' => $userId,
                ]);
            } else {
                GoldPrice::create([
                    'category_id' => $validated['category_id'],
                    'price_date' => $date,
                    'buy_price_per_gram' => $validated['buy_price_per_gram'],
                    'sell_price_per_gram' => $validated['sell_price_per_gram'],
                    'user_id' => $userId,
                ]);
            }
        });

        // Invalidate cache for both types on that date
        $categoryId = (int) $validated['category_id'];
        foreach (['buy', 'sell'] as $type) {
            $key = sprintf(CacheService::CACHE_KEYS['gold_price'], $categoryId, $type, $date);
            \Cache::forget($key);
        }

        return response()->json(['status' => 'success']);
    }
}