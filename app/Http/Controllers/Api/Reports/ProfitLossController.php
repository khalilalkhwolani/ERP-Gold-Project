<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Reports\ProfitLossService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

/**
 * API Controller لتقارير الأرباح والخسائر
 */
class ProfitLossController extends Controller
{
    protected ProfitLossService $profitLossService;

    public function __construct(ProfitLossService $profitLossService)
    {
        $this->profitLossService = $profitLossService;
    }

    /**
     * تقرير الأرباح والخسائر الشامل
     * GET /api/profit-loss/report
     */
    public function getReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'include_monthly' => 'nullable|boolean',
            'include_top_items' => 'nullable|boolean',
            'include_loss_items' => 'nullable|boolean',
            'include_details' => 'nullable|boolean',
            'top_items_limit' => 'nullable|integer|min:1|max:50'
        ]);

        try {
            $options = [
                'include_monthly' => $validated['include_monthly'] ?? true,
                'include_top_items' => $validated['include_top_items'] ?? true,
                'include_loss_items' => $validated['include_loss_items'] ?? true,
                'include_details' => $validated['include_details'] ?? false,
                'top_items_limit' => $validated['top_items_limit'] ?? 10
            ];

            $report = $this->profitLossService->generateProfitLossReport(
                $validated['start_date'],
                $validated['end_date'],
                $options
            );

            return response()->json([
                'success' => true,
                'data' => $report
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في إنشاء التقرير: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * ملخص الأرباح والخسائر السريع
     * GET /api/profit-loss/summary
     */
    public function getSummary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        try {
            $report = $this->profitLossService->generateProfitLossReport(
                $validated['start_date'],
                $validated['end_date'],
                [
                    'include_monthly' => false,
                    'include_top_items' => false,
                    'include_loss_items' => false,
                    'include_details' => false
                ]
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => $report['period'],
                    'summary' => $report['summary'],
                    'by_category' => $report['by_category']
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب الملخص: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * تقرير الأرباح والخسائر الشهري
     * GET /api/profit-loss/monthly
     */
    public function getMonthlyReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => 'nullable|integer|min:2020|max:' . (date('Y') + 1),
            'month' => 'nullable|integer|min:1|max:12'
        ]);

        try {
            $year = $validated['year'] ?? date('Y');
            $month = $validated['month'] ?? date('n');

            $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

            $report = $this->profitLossService->generateProfitLossReport(
                $startDate,
                $endDate,
                [
                    'include_monthly' => false,
                    'include_top_items' => true,
                    'include_loss_items' => true,
                    'include_details' => false,
                    'top_items_limit' => 5
                ]
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'month' => $month,
                    'year' => $year,
                    'period' => $report['period'],
                    'summary' => $report['summary'],
                    'by_category' => $report['by_category'],
                    'top_profitable_items' => $report['top_profitable_items'],
                    'loss_making_items' => $report['loss_making_items']
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب التقرير الشهري: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * تقرير الأرباح والخسائر حسب العيار
     * GET /api/profit-loss/by-category
     */
    public function getByCategoryReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'category_id' => 'nullable|integer|exists:categories,CategoryID'
        ]);

        try {
            $report = $this->profitLossService->generateProfitLossReport(
                $validated['start_date'],
                $validated['end_date'],
                [
                    'include_monthly' => true,
                    'include_top_items' => false,
                    'include_loss_items' => false,
                    'include_details' => true
                ]
            );

            $result = [
                'period' => $report['period'],
                'by_category' => $report['by_category'],
                'by_month' => $report['by_month']
            ];

            // إذا تم تحديد عيار معين، فلتر البيانات
            if (isset($validated['category_id'])) {
                $categoryId = $validated['category_id'];
                
                $result['by_category'] = array_filter(
                    $report['by_category'], 
                    fn($cat) => $cat['category_id'] == $categoryId
                );

                $result['detailed_items'] = array_filter(
                    $report['detailed_items'], 
                    fn($item) => $item['category_id'] == $categoryId
                );
            }

            return response()->json([
                'success' => true,
                'data' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب تقرير العيار: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * أفضل الأصناف ربحاً
     * GET /api/profit-loss/top-profitable
     */
    public function getTopProfitable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        try {
            $report = $this->profitLossService->generateProfitLossReport(
                $validated['start_date'],
                $validated['end_date'],
                [
                    'include_monthly' => false,
                    'include_top_items' => true,
                    'include_loss_items' => false,
                    'include_details' => false,
                    'top_items_limit' => $validated['limit'] ?? 20
                ]
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => $report['period'],
                    'top_profitable_items' => $report['top_profitable_items'],
                    'summary' => [
                        'total_profit' => $report['summary']['total_profit_loss'],
                        'profitable_items_count' => $report['summary']['profitable_items']
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب أفضل الأصناف: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * الأصناف الخاسرة
     * GET /api/profit-loss/loss-making
     */
    public function getLossMaking(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        try {
            $report = $this->profitLossService->generateProfitLossReport(
                $validated['start_date'],
                $validated['end_date'],
                [
                    'include_monthly' => false,
                    'include_top_items' => false,
                    'include_loss_items' => true,
                    'include_details' => false
                ]
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => $report['period'],
                    'loss_making_items' => $report['loss_making_items'],
                    'summary' => [
                        'total_loss' => abs($report['summary']['total_profit_loss']),
                        'loss_making_items_count' => $report['summary']['loss_making_items']
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب الأصناف الخاسرة: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * مقارنة الأرباح بين فترتين
     * GET /api/profit-loss/compare-periods
     */
    public function comparePeriods(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period1_start' => 'required|date',
            'period1_end' => 'required|date|after_or_equal:period1_start',
            'period2_start' => 'required|date',
            'period2_end' => 'required|date|after_or_equal:period2_start'
        ]);

        try {
            $period1Report = $this->profitLossService->generateProfitLossReport(
                $validated['period1_start'],
                $validated['period1_end'],
                ['include_monthly' => false, 'include_top_items' => false, 'include_loss_items' => false, 'include_details' => false]
            );

            $period2Report = $this->profitLossService->generateProfitLossReport(
                $validated['period2_start'],
                $validated['period2_end'],
                ['include_monthly' => false, 'include_top_items' => false, 'include_loss_items' => false, 'include_details' => false]
            );

            $comparison = [
                'period1' => [
                    'period' => $period1Report['period'],
                    'summary' => $period1Report['summary']
                ],
                'period2' => [
                    'period' => $period2Report['period'],
                    'summary' => $period2Report['summary']
                ],
                'changes' => [
                    'sales_change' => $period2Report['summary']['total_sales'] - $period1Report['summary']['total_sales'],
                    'profit_change' => $period2Report['summary']['total_profit_loss'] - $period1Report['summary']['total_profit_loss'],
                    'margin_change' => $period2Report['summary']['profit_margin_percent'] - $period1Report['summary']['profit_margin_percent'],
                    'items_sold_change' => $period2Report['summary']['items_sold'] - $period1Report['summary']['items_sold']
                ]
            ];

            return response()->json([
                'success' => true,
                'data' => $comparison
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في مقارنة الفترات: ' . $e->getMessage()
            ], 500);
        }
    }
}
