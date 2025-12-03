<?php

namespace App\Services\Reports;

use App\Services\Pricing\GoldPricingService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * خدمة تقارير الأرباح والخسائر
 */
class ProfitLossService
{
    protected GoldPricingService $goldPricingService;

    public function __construct(GoldPricingService $goldPricingService)
    {
        $this->goldPricingService = $goldPricingService;
    }

    /**
     * تقرير الأرباح والخسائر الشامل لفترة معينة
     */
    public function generateProfitLossReport(string $startDate, string $endDate, array $options = []): array
    {
        $report = [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'days_count' => Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1
            ],
            'summary' => [
                'total_purchases' => 0,
                'total_sales' => 0,
                'total_profit_loss' => 0,
                'profit_margin_percent' => 0,
                'items_sold' => 0,
                'items_purchased' => 0
            ],
            'by_category' => [],
            'by_month' => [],
            'top_profitable_items' => [],
            'loss_making_items' => [],
            'detailed_items' => []
        ];

        // جلب البيانات الأساسية
        $transactions = $this->getTransactionsData($startDate, $endDate);
        $itemsData = $this->processTransactionsData($transactions);

        // حساب الملخص العام
        $report['summary'] = $this->calculateSummary($itemsData);

        // تجميع حسب العيار
        $report['by_category'] = $this->groupByCategory($itemsData);

        // تجميع حسب الشهر
        if ($options['include_monthly'] ?? true) {
            $report['by_month'] = $this->groupByMonth($itemsData, $startDate, $endDate);
        }

        // أفضل الأصناف ربحاً
        if ($options['include_top_items'] ?? true) {
            $report['top_profitable_items'] = $this->getTopProfitableItems($itemsData, $options['top_items_limit'] ?? 10);
        }

        // الأصناف الخاسرة
        if ($options['include_loss_items'] ?? true) {
            $report['loss_making_items'] = $this->getLossMakingItems($itemsData);
        }

        // التفاصيل الكاملة
        if ($options['include_details'] ?? false) {
            $report['detailed_items'] = $itemsData;
        }

        return $report;
    }

    /**
     * جلب بيانات المعاملات من قاعدة البيانات
     */
    protected function getTransactionsData(string $startDate, string $endDate): \Illuminate\Support\Collection
    {
        return DB::table('transactions as t')
            ->join('transactiondetails as td', 't.TransactionID', '=', 'td.TransactionID')
            ->join('inventory_items as ii', 'td.ItemID', '=', 'ii.ItemID')
            ->join('products as p', 'ii.ProductID', '=', 'p.ProductID')
            ->join('categories as c', 'p.PurityID', '=', 'c.CategoryID')
            ->leftJoin('accounts as account', 't.AccountID', '=', 'account.AccountID')
            ->whereBetween('t.TransactionDate', [$startDate, $endDate])
            ->whereIn('t.TransactionType', ['Sale', 'Purchase'])
            ->select([
                't.TransactionID',
                't.TransactionType',
                't.TransactionDate',
                't.AccountID',
                'account.AccountName as AccountName',
                'account.AccountType',
                'td.ItemID',
                'td.Weight',
                'td.GoldPricePerGram',
                'td.LaborCost',
                'td.StonePrice',
                'td.LineTotal',
                'ii.ItemCode',
                'ii.TotalWeight',
                'ii.NetGoldWeight',
                'p.ProductName',
                'p.PurityID',
                'c.CategoryName as PurityName'
            ])
            ->orderBy('t.TransactionDate')
            ->get();
    }

    /**
     * معالجة بيانات المعاملات وحساب الأرباح والخسائر
     */
    protected function processTransactionsData(\Illuminate\Support\Collection $transactions): array
    {
        $itemsData = [];

        foreach ($transactions as $transaction) {
            $itemId = $transaction->ItemID;
            
            if (!isset($itemsData[$itemId])) {
                $itemsData[$itemId] = [
                    'item_id' => $itemId,
                    'item_code' => $transaction->ItemCode,
                    'product_name' => $transaction->ProductName,
                    'category_id' => $transaction->PurityID,
                    'category_name' => $transaction->PurityName,
                    'weight' => $transaction->NetGoldWeight ?? $transaction->TotalWeight ?? 0,
                    'purchase' => null,
                    'sale' => null,
                    'profit_loss' => null
                ];
            }

            if ($transaction->TransactionType === 'Purchase') {
                $itemsData[$itemId]['purchase'] = [
                    'transaction_id' => $transaction->TransactionID,
                    'date' => $transaction->TransactionDate,
                    'account_id' => $transaction->AccountID,
                    'account_name' => $transaction->AccountName,
                    'account_type' => $transaction->AccountType,
                    'category_id' => $transaction->PurityID,
                    'weight' => $transaction->Weight,
                    'price_per_gram' => $transaction->GoldPricePerGram, // السعر الفعلي من الفاتورة
                    'labor_cost' => $transaction->LaborCost ?? 0,
                    'stone_price' => $transaction->StonePrice ?? 0,
                    'actual_line_total' => $transaction->LineTotal, // الإجمالي الفعلي من الفاتورة
                    'total_cost' => $transaction->LineTotal
                ];
            } elseif ($transaction->TransactionType === 'Sale') {
                $itemsData[$itemId]['sale'] = [
                    'transaction_id' => $transaction->TransactionID,
                    'date' => $transaction->TransactionDate,
                    'account_id' => $transaction->AccountID,
                    'account_name' => $transaction->AccountName,
                    'account_type' => $transaction->AccountType,
                    'category_id' => $transaction->PurityID,
                    'weight' => $transaction->Weight,
                    'price_per_gram' => $transaction->GoldPricePerGram, // السعر الفعلي من الفاتورة
                    'labor_cost' => $transaction->LaborCost ?? 0,
                    'stone_price' => $transaction->StonePrice ?? 0,
                    'actual_line_total' => $transaction->LineTotal, // الإجمالي الفعلي من الفاتورة
                    'total_revenue' => $transaction->LineTotal
                ];
            }
        }

        // حساب الأرباح والخسائر للأصناف المكتملة
        foreach ($itemsData as $itemId => &$itemData) {
            if (isset($itemData['purchase']) && isset($itemData['sale']) &&
                $itemData['purchase'] !== null && $itemData['sale'] !== null) {
                $itemData['profit_loss'] = $this->goldPricingService->calculateItemProfitLoss(
                    $itemData['purchase'],
                    $itemData['sale']
                );
            } else {
                $itemData['profit_loss'] = null;
            }
        }

        return array_filter($itemsData, fn($item) => $item['profit_loss'] !== null);
    }

    /**
     * حساب الملخص العام
     */
    protected function calculateSummary(array $itemsData): array
    {
        $summary = [
            'total_purchases' => 0,
            'total_sales' => 0,
            'total_profit_loss' => 0,
            'profit_margin_percent' => 0,
            'items_sold' => 0,
            'items_purchased' => 0,
            'profitable_items' => 0,
            'loss_making_items' => 0
        ];

        foreach ($itemsData as $item) {
            if ($item['purchase']) {
                $summary['total_purchases'] += $item['purchase']['total_cost'];
                $summary['items_purchased']++;
            }

            if ($item['sale']) {
                $summary['total_sales'] += $item['sale']['total_revenue'];
                $summary['items_sold']++;
            }

            if ($item['profit_loss']) {
                // استخدام الأرباح الفعلية من البيانات المحدثة
                $actualProfit = $item['profit_loss']['actual'] ?? $item['profit_loss'];

                if (isset($actualProfit['profit_loss'])) {
                    $summary['total_profit_loss'] += $actualProfit['profit_loss'];

                    if ($actualProfit['is_profit']) {
                        $summary['profitable_items']++;
                    } else {
                        $summary['loss_making_items']++;
                    }
                }
            }
        }

        $summary['profit_margin_percent'] = $summary['total_purchases'] > 0 
            ? ($summary['total_profit_loss'] / $summary['total_purchases']) * 100 
            : 0;

        // تقريب الأرقام
        $summary['total_purchases'] = round($summary['total_purchases'], 2);
        $summary['total_sales'] = round($summary['total_sales'], 2);
        $summary['total_profit_loss'] = round($summary['total_profit_loss'], 2);
        $summary['profit_margin_percent'] = round($summary['profit_margin_percent'], 2);

        return $summary;
    }

    /**
     * تجميع البيانات حسب العيار
     */
    protected function groupByCategory(array $itemsData): array
    {
        $categories = [];

        foreach ($itemsData as $item) {
            $categoryId = $item['category_id'];
            
            if (!isset($categories[$categoryId])) {
                $categories[$categoryId] = [
                    'category_id' => $categoryId,
                    'category_name' => $item['category_name'],
                    'items_count' => 0,
                    'total_purchases' => 0,
                    'total_sales' => 0,
                    'total_profit_loss' => 0,
                    'profit_margin_percent' => 0
                ];
            }

            $categories[$categoryId]['items_count']++;
            
            if ($item['purchase']) {
                $categories[$categoryId]['total_purchases'] += $item['purchase']['total_cost'];
            }
            
            if ($item['sale']) {
                $categories[$categoryId]['total_sales'] += $item['sale']['total_revenue'];
            }
            
            if ($item['profit_loss']) {
                // استخدام الأرباح الفعلية من البيانات المحدثة
                $actualProfit = $item['profit_loss']['actual'] ?? $item['profit_loss'];

                if (isset($actualProfit['profit_loss'])) {
                    $categories[$categoryId]['total_profit_loss'] += $actualProfit['profit_loss'];
                }
            }
        }

        // حساب هامش الربح لكل عيار
        foreach ($categories as &$category) {
            $category['profit_margin_percent'] = $category['total_purchases'] > 0 
                ? ($category['total_profit_loss'] / $category['total_purchases']) * 100 
                : 0;
            
            // تقريب الأرقام
            $category['total_purchases'] = round($category['total_purchases'], 2);
            $category['total_sales'] = round($category['total_sales'], 2);
            $category['total_profit_loss'] = round($category['total_profit_loss'], 2);
            $category['profit_margin_percent'] = round($category['profit_margin_percent'], 2);
        }

        return array_values($categories);
    }

    /**
     * تجميع البيانات حسب الشهر
     */
    protected function groupByMonth(array $itemsData, string $startDate, string $endDate): array
    {
        $months = [];
        
        foreach ($itemsData as $item) {
            if ($item['sale']) {
                $month = Carbon::parse($item['sale']['date'])->format('Y-m');
                
                if (!isset($months[$month])) {
                    $months[$month] = [
                        'month' => $month,
                        'items_count' => 0,
                        'total_sales' => 0,
                        'total_profit_loss' => 0
                    ];
                }
                
                $months[$month]['items_count']++;
                $months[$month]['total_sales'] += $item['sale']['total_revenue'];
                
                if ($item['profit_loss']) {
                    $months[$month]['total_profit_loss'] += $item['profit_loss']['profit_loss'];
                }
            }
        }

        // ترتيب حسب الشهر
        ksort($months);
        
        return array_values($months);
    }

    /**
     * جلب أفضل الأصناف ربحاً
     */
    protected function getTopProfitableItems(array $itemsData, int $limit = 10): array
    {
        $profitableItems = array_filter($itemsData, function($item) {
            if (!$item['profit_loss']) return false;

            $actualProfit = $item['profit_loss']['actual'] ?? $item['profit_loss'];
            return isset($actualProfit['is_profit']) && $actualProfit['is_profit'];
        });

        usort($profitableItems, function($a, $b) {
            $profitA = $a['profit_loss']['actual'] ?? $a['profit_loss'];
            $profitB = $b['profit_loss']['actual'] ?? $b['profit_loss'];

            return ($profitB['profit_loss'] ?? 0) <=> ($profitA['profit_loss'] ?? 0);
        });

        return array_slice($profitableItems, 0, $limit);
    }

    /**
     * جلب الأصناف الخاسرة
     */
    protected function getLossMakingItems(array $itemsData): array
    {
        $lossItems = array_filter($itemsData, function($item) {
            if (!$item['profit_loss']) return false;

            $actualProfit = $item['profit_loss']['actual'] ?? $item['profit_loss'];
            return isset($actualProfit['is_profit']) && !$actualProfit['is_profit'];
        });

        usort($lossItems, function($a, $b) {
            $profitA = $a['profit_loss']['actual'] ?? $a['profit_loss'];
            $profitB = $b['profit_loss']['actual'] ?? $b['profit_loss'];

            return ($profitA['profit_loss'] ?? 0) <=> ($profitB['profit_loss'] ?? 0);
        });

        return array_values($lossItems);
    }
}
