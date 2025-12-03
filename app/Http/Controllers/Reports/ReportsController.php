<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\Traits\ReportsHelperTrait;
use Illuminate\Http\Request;
use App\Services\Reports\IncomeStatementService;
use Carbon\Carbon;

/**
 * كونترولر التقارير المالية
 * 
 * يتولى هذا الكونترولر إدارة جميع التقارير المالية في النظام:
 * - تقرير قائمة الدخل (الأرباح والخسائر)
 * - تقرير الميزانية العمومية
 * - تقرير التدفقات النقدية
 * - تقارير المبيعات والمشتريات
 * 
 * @package App\Http\Controllers
 * @author Gold Trading System
 * @version 1.0
 */
class ReportsController extends Controller
{
    use ReportsHelperTrait;
    /**
     * خدمة تقرير قائمة الدخل
     * 
     * @var IncomeStatementService
     */
    private $incomeStatementService;
    
    /**
     * إنشاء مثيل جديد من الكونترولر
     * 
     * @param IncomeStatementService $incomeStatementService
     */
    public function __construct(IncomeStatementService $incomeStatementService)
    {
        $this->incomeStatementService = $incomeStatementService;
    }
    
    /**
     * عرض الصفحة الرئيسية للتقارير
     * 
     * تعرض هذه الدالة واجهة التقارير الرئيسية مع قائمة بجميع التقارير المتاحة
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        return view('reports.index');
    }
    
    /**
     * عرض واجهة تقرير قائمة الدخل
     * 
     * تعرض نموذج لإدخال الفترة الزمنية وإعدادات التقرير
     * 
     * @return \Illuminate\View\View
     */
    public function incomeStatement()
    {
        // تحديد التواريخ الافتراضية (الشهر الحالي)
        $defaultStartDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $defaultEndDate = Carbon::now()->endOfMonth()->format('Y-m-d');
        
        return view('reports.income-statement', compact('defaultStartDate', 'defaultEndDate'));
    }
    
    /**
     * إنشاء تقرير قائمة الدخل
     * 
     * يقوم بإنشاء تقرير الأرباح والخسائر للفترة المحددة
     * 
     * @param Request $request طلب HTTP يحتوي على معايير التقرير
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View
     */
    public function generateIncomeStatement(Request $request)
    {
        // التحقق من صحة البيانات المدخلة
        $validatedData = $request->validate([
            'start_date' => 'required|date|before_or_equal:end_date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'currency_id' => 'nullable|integer|exists:currencies,CurrencyID',
            'format' => 'nullable|in:html,json,excel,pdf'
        ], [
            'start_date.required' => 'تاريخ البداية مطلوب',
            'start_date.date' => 'تنسيق تاريخ البداية غير صحيح',
            'start_date.before_or_equal' => 'تاريخ البداية يجب أن يكون قبل أو يساوي تاريخ النهاية',
            'end_date.required' => 'تاريخ النهاية مطلوب',
            'end_date.date' => 'تنسيق تاريخ النهاية غير صحيح',
            'end_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية',
            'currency_id.exists' => 'العملة المحددة غير موجودة',
            'format.in' => 'تنسيق التقرير غير مدعوم'
        ]);
        
        try {
            // إنشاء التقرير
            $reportData = $this->incomeStatementService->generateIncomeStatement(
                $validatedData['start_date'],
                $validatedData['end_date'],
                $validatedData['currency_id'] ?? null
            );
            
            // تحديد تنسيق الاستجابة
            $format = $validatedData['format'] ?? 'html';
            
            switch ($format) {
                case 'json':
                    return response()->json([
                        'success' => true,
                        'data' => $reportData
                    ]);
                    
                case 'excel':
                    // تصدير إلى Excel (سيتم تطبيقه لاحقاً)
                    return response()->json([
                        'success' => false,
                        'message' => 'تصدير Excel قيد التطوير'
                    ], 501);
                    
                case 'pdf':
                    // تصدير إلى PDF (سيتم تطبيقه لاحقاً)
                    return response()->json([
                        'success' => false,
                        'message' => 'تصدير PDF قيد التطوير'
                    ], 501);
                    
                default:
                    // عرض HTML
                    return view('reports.income-statement-result', compact('reportData'));
            }
            
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'خطأ في إنشاء التقرير: ' . $e->getMessage()
                ], 422);
            }
            
            return back()->withErrors(['error' => 'خطأ في إنشاء التقرير: ' . $e->getMessage()]);
        }
    }
    
    /**
     * جلب بيانات تقرير قائمة الدخل عبر AJAX
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getIncomeStatementData(Request $request)
    {
        $validatedData = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'currency_id' => 'nullable|integer'
        ]);
        
        try {
            $reportData = $this->incomeStatementService->generateIncomeStatement(
                $validatedData['start_date'],
                $validatedData['end_date'],
                $validatedData['currency_id'] ?? null
            );
            
            return response()->json([
                'success' => true,
                'data' => $reportData
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }
    
    /**
     * عرض واجهة تقرير الميزانية العمومية
     * 
     * @return \Illuminate\View\View
     */
    public function balanceSheet()
    {
        // سيتم تطبيق هذا التقرير لاحقاً
        return view('reports.balance-sheet');
    }
    
    /**
     * عرض واجهة تقرير التدفقات النقدية
     * 
     * @return \Illuminate\View\View
     */
    public function cashFlow()
    {
        // سيتم تطبيق هذا التقرير لاحقاً
        return view('reports.cash-flow');
    }
    
    /**
     * عرض واجهة تقارير المبيعات
     * 
     * @return \Illuminate\View\View
     */
    public function salesReports()
    {
        return view('reports.sales-reports');
    }
    
    /**
     * عرض واجهة تقارير المشتريات
     * 
     * @return \Illuminate\View\View
     */
    public function purchaseReports()
    {
        return view('reports.purchase-reports');
    }
    
    /**
     * جلب قائمة العملات المتاحة للتقارير
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCurrencies()
    {
        try {
            $currencies = \DB::table('currencies')
                ->select('CurrencyID', 'CurrencyCode', 'CurrencyName')
                ->where('IsActive', 1)
                ->orderBy('CurrencyName')
                ->get();
            
            return response()->json([
                'success' => true,
                'data' => $currencies
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب العملات: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * معاينة سريعة للمؤشرات المالية
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function quickFinancialOverview(Request $request)
    {
        try {
            // الشهر الحالي
            $currentMonth = $this->incomeStatementService->generateIncomeStatement(
                Carbon::now()->startOfMonth()->format('Y-m-d'),
                Carbon::now()->endOfMonth()->format('Y-m-d')
            );
            
            // الشهر السابق
            $previousMonth = $this->incomeStatementService->generateIncomeStatement(
                Carbon::now()->subMonth()->startOfMonth()->format('Y-m-d'),
                Carbon::now()->subMonth()->endOfMonth()->format('Y-m-d')
            );
            
            // حساب النمو
            $revenueGrowth = $previousMonth['summary']['total_revenue'] > 0 
                ? (($currentMonth['summary']['total_revenue'] - $previousMonth['summary']['total_revenue']) / $previousMonth['summary']['total_revenue']) * 100
                : 0;
            
            $profitGrowth = $previousMonth['summary']['net_profit'] != 0
                ? (($currentMonth['summary']['net_profit'] - $previousMonth['summary']['net_profit']) / abs($previousMonth['summary']['net_profit'])) * 100
                : 0;
            
            return response()->json([
                'success' => true,
                'data' => [
                    'current_month' => $currentMonth['summary'],
                    'previous_month' => $previousMonth['summary'],
                    'growth' => [
                        'revenue_growth' => round($revenueGrowth, 2),
                        'profit_growth' => round($profitGrowth, 2)
                    ]
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في جلب المعاينة المالية: ' . $e->getMessage()
            ], 500);
        }
    }
}
