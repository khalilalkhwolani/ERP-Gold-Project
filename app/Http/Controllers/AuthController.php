<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ChartAccount;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;

class AuthController extends Controller
{
    /** Show login form */
    public function showLogin()
    {
        // If already logged in, go to dashboard
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    /** Handle login with legacy-hash upgrade (MD5 -> bcrypt) */
    public function login(\App\Http\Requests\LoginRequest $request)
    {
        // Validated input via FormRequest
        $credentials = $request->validated();

        $remember = (bool) $request->boolean('remember');

        // Find user by either Username (snake) or UserName (Pascal) columns
        $user = User::where('Username', $credentials['username'])
            ->orWhere('UserName', $credentials['username'])
            ->first();
        if ($user) {
            // Block inactive users explicitly
            $isActive = (bool)($user->is_active ?? $user->IsActive ?? false);
            if (!$isActive) {
                return back()->withErrors(['username' => 'هذا الحساب غير فعّال.'])->onlyInput('username');
            }

            $stored = (string) $user->PasswordHash;

            // Detect bcrypt by prefix; otherwise treat as legacy (e.g., MD5)
            $isBcrypt = str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$2b$');

            if ($isBcrypt) {
                if (Hash::check($credentials['password'], $stored)) {
                    Auth::login($user, $remember);
                    $request->session()->regenerate();
                    return redirect()->intended(route('dashboard'));
                }
            } else {
                // Legacy check: common case is 32-char hex MD5
                $md5 = md5($credentials['password']);
                if (strcasecmp($md5, $stored) === 0) {
                    // Upgrade hash to bcrypt and login
                    $user->PasswordHash = Hash::make($credentials['password']);
                    $user->save();

                    Auth::login($user, $remember);
                    $request->session()->regenerate();
                    return redirect()->intended(route('dashboard'));
                }
            }
        }

        // Fallback: invalid credentials
        return back()->withErrors([
            'username' => 'بيانات تسجيل الدخول غير صحيحة.',
        ])->onlyInput('username');
    }

    /** Logout */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    /** Enhanced dashboard: provide stats and summaries for the view (single $data array) */
    public function dashboard()
    {
        // نطاقات زمنية
        $todayStart = now()->startOfDay();
        $todayEnd   = now()->endOfDay();
        $yestStart  = now()->copy()->subDay()->startOfDay();
        $yestEnd    = now()->copy()->subDay()->endOfDay();

        // معرّف العملة الافتراضي
        $defaultCurrencyId = (int) (\DB::table('currencies')->where('IsDefault', 1)->value('CurrencyID')
            ?: (\DB::table('currencies')->min('CurrencyID') ?? 1));

        // المبيعات: اليوم/أمس، هذا الشهر/الشهر الماضي (مع التخزين المؤقت 10 دقائق)
        [$salesToday, $salesYesterday, $salesThisMonth, $salesLastMonth] = Cache::remember('dashboard:sales:summary', 600, function () use ($todayStart, $todayEnd, $yestStart, $yestEnd) {
            $thisMonth = now();
            $lastMonth = now()->copy()->subMonth();
            $salesToday = (float) (\DB::table('transactions')
                ->where('TransactionType', 'Sale')
                ->whereBetween('TransactionDate', [$todayStart, $todayEnd])
                ->sum('TotalAmount'));
            $salesYesterday = (float) (\DB::table('transactions')
                ->where('TransactionType', 'Sale')
                ->whereBetween('TransactionDate', [$yestStart, $yestEnd])
                ->sum('TotalAmount'));
            $salesThisMonth = (float) (\DB::table('transactions')
                ->where('TransactionType', 'Sale')
                ->whereYear('TransactionDate', $thisMonth->year)
                ->whereMonth('TransactionDate', $thisMonth->month)
                ->sum('TotalAmount'));
            $salesLastMonth = (float) (\DB::table('transactions')
                ->where('TransactionType', 'Sale')
                ->whereYear('TransactionDate', $lastMonth->year)
                ->whereMonth('TransactionDate', $lastMonth->month)
                ->sum('TotalAmount'));
            return [$salesToday, $salesYesterday, $salesThisMonth, $salesLastMonth];
        });

        $salesTodayChange = $salesYesterday > 0 ? (($salesToday - $salesYesterday) / $salesYesterday) * 100 : 0;
        $salesMonthChange = $salesLastMonth > 0 ? (($salesThisMonth - $salesLastMonth) / $salesLastMonth) * 100 : 0;

        // العملاء
        $totalCustomers = (int) \DB::table('accounts')->where('AccountType','Customer')->count();
        $newCustomersThisMonth = 0; // لا يوجد created_at في الجدول legacy

        // المخزون (قيمة مبسطة = مجموع الوحدات)
        $inventoryUnits = 0.0;
        if (\Schema::hasTable('products')) {
            $qtyCol = \Schema::hasColumn('products','StockByUnit') ? 'StockByUnit' : (\Schema::hasColumn('products','stock_by_unit') ? 'stock_by_unit' : null);
            if ($qtyCol) {
                $inventoryUnits = (float) (\DB::table('products')->sum($qtyCol));
            }
        }
        $totalItems = (int) (\Schema::hasTable('products') ? \DB::table('products')->count() : 0);

        // أفضل المنتجات (آخر 30 يوم) — مع التخزين المؤقت
        $topProducts = Cache::remember('dashboard:top_products', 600, function () {
            if (!\Schema::hasTable('transactiondetails') || !\Schema::hasTable('transactions') || !\Schema::hasTable('inventory_items')) {
                return collect();
            }
            return \DB::table('transactiondetails as td')
                ->join('transactions as t', 't.TransactionID', '=', 'td.TransactionID')
                ->leftJoin('inventory_items as ii', 'ii.ItemID', '=', 'td.ItemID')
                ->leftJoin('products as p', 'p.ProductID', '=', 'ii.ProductID')
                ->where('t.TransactionType', 'Sale')
                ->where('t.TransactionDate', '>=', now()->subDays(30))
                ->groupBy('ii.ProductID', 'p.ProductName')
                ->orderByDesc(\DB::raw('SUM(td.Quantity)'))
                ->limit(5)
                ->get([
                    'ii.ProductID as product_id',
                    \DB::raw("COALESCE(p.ProductName, CONCAT('منتج #', ii.ProductID)) as name"),
                    \DB::raw('SUM(td.Quantity) as sold'),
                    \DB::raw('SUM(td.LineTotal) as total'),
                ]);
        });

        // آخر 5 مبيعات — Eager Loading عبر Eloquent + Cache
        $recentSales = Cache::remember('dashboard:recent_sales', 600, function () {
            // ملاحظة: جدول accounts يستخدم المفتاح AccountID وليس id
            return Transaction::with(['account:AccountID,AccountName'])
                ->where('TransactionType', 'Sale')
                ->orderByDesc('TransactionDate')
                ->limit(5)
                ->get(['TransactionNumber','AccountID','TotalAmount']);
        });

        // بيانات الرسم (آخر 6 أشهر) — مع التخزين المؤقت
        [$labels, $series] = Cache::remember('dashboard:sales:chart_6m', 600, function () {
            $months = 6;
            $labels = [];
            $series = [];
            for ($i = $months - 1; $i >= 0; $i--) {
                $d = now()->copy()->subMonths($i);
                $labels[] = $d->format('M Y');
                $sum = (float) \DB::table('transactions')
                    ->where('TransactionType','Sale')
                    ->whereYear('TransactionDate', $d->year)
                    ->whereMonth('TransactionDate', $d->month)
                    ->sum('TotalAmount');
                $series[] = $sum;
            }
            return [$labels, $series];
        });

        // إحصائيات وملخصات إضافية (متوافقة مع القالب الحالي)
        $hasIsActiveCol = \Schema::hasColumn('accounts','IsActive');
        $hasSnakeActive = \Schema::hasColumn('accounts','is_active');
        $accQ = \DB::table('accounts');
        if ($hasIsActiveCol || $hasSnakeActive) {
            $accQ->where(function($q) use ($hasIsActiveCol,$hasSnakeActive) {
                if ($hasIsActiveCol) { $q->orWhere('IsActive', 1); }
                if ($hasSnakeActive) { $q->orWhere('is_active', 1); }
            });
        }
        $activeAccounts = (int) $accQ->count();

        $stats = [
            'sales_today' => $salesToday,
            'sales_today_change' => round($salesTodayChange, 1),
            'payments_today' => 0,
            'payments_today_change' => 0,
            'inventory_value' => $inventoryUnits,
            'inventory_value_change' => '',
            'inventory_change_dir' => 'up',
            'active_accounts' => $activeAccounts,
        ];

        $accIdCol = \Schema::hasColumn('account_balances','AccountID') ? 'AccountID' : 'account_id';
        $curIdCol = \Schema::hasColumn('account_balances','CurrencyID') ? 'CurrencyID' : 'currency_id';
        $balCol   = \Schema::hasColumn('account_balances','CurrentBalance') ? 'CurrentBalance' : 'current_balance';
        $sumByType = function(array $types) use ($accIdCol,$curIdCol,$balCol,$defaultCurrencyId) {
            return (float) (\DB::table('account_balances as ab')
                ->join('accounts as a', 'a.AccountID', '=', \DB::raw("ab.$accIdCol"))
                ->where(\DB::raw("ab.$curIdCol"), $defaultCurrencyId)
                ->whereIn('a.AccountType', $types)
                ->sum(\DB::raw("ab.$balCol")));
        };
        $balances = [
            'cash' => $sumByType(['Cashbox']),
            'bank' => $sumByType(['Bank']),
            'receivables' => (float) (\DB::table('account_balances as ab')
                ->join('accounts as a', 'a.AccountID', '=', \DB::raw("ab.$accIdCol"))
                ->where(\DB::raw("ab.$curIdCol"), $defaultCurrencyId)
                ->where('a.AccountType','Customer')
                ->where(\DB::raw("ab.$balCol"), '>', 0)
                ->sum(\DB::raw("ab.$balCol"))),
        ];

        // تجميع كل البيانات في مصفوفة واحدة
        $data = [
            'todaySales' => $salesToday,
            'todaySalesGrowth' => round($salesTodayChange, 1),
            'monthlySales' => $salesThisMonth,
            'monthlySalesGrowth' => round($salesMonthChange, 1),
            'totalCustomers' => $totalCustomers,
            'newCustomersThisMonth' => $newCustomersThisMonth,
            'inventoryValue' => $inventoryUnits,
            'totalItems' => $totalItems,
            'topProducts' => $topProducts,
            'recentSales' => $recentSales,
            'salesChartLabels' => $labels,
            'salesChartData' => $series,

            // إبقاء المفاتيح القديمة للاستخدام الاختياري في الواجهة
            'stats' => $stats,
            'balances' => $balances,
        ];

        return view('dashboard', $data);
    }
}