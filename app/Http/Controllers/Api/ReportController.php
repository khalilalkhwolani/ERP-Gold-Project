<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Reports\ReportService;
use App\Services\Reports\LSPTestService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    private ReportService $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * الحصول على قائمة التقارير المتاحة
     */
    public function index()
    {
        try {
            $reports = $this->reportService->getAvailableReports();
            
            return response()->json([
                'success' => true,
                'message' => 'تم الحصول على قائمة التقارير بنجاح',
                'data' => $reports
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في الحصول على قائمة التقارير',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * توليد تقرير
     */
    public function generate(Request $request, string $type)
    {
        try {
            // التحقق من صحة المعاملات
            $validation = $this->reportService->validateReportParameters($type, $request->all());
            
            if (!$validation['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => 'معاملات غير صالحة',
                    'errors' => $validation['errors']
                ], 422);
            }

            // توليد التقرير
            $useCache = $request->boolean('use_cache', true);
            $report = $this->reportService->generateReport($type, $request->except('use_cache'), $useCache);

            return response()->json([
                'success' => true,
                'message' => 'تم توليد التقرير بنجاح',
                'data' => $report
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'نوع تقرير غير صالح',
                'error' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في توليد التقرير',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تصدير تقرير
     */
    public function export(Request $request, string $type)
    {
        $request->validate([
            'format' => 'required|in:json,csv,xml'
        ]);

        try {
            // التحقق من صحة المعاملات
            $parameters = $request->except('format');
            $validation = $this->reportService->validateReportParameters($type, $parameters);
            
            if (!$validation['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => 'معاملات غير صالحة',
                    'errors' => $validation['errors']
                ], 422);
            }

            // تصدير التقرير
            $format = $request->input('format', 'json');
            $exportedData = $this->reportService->exportReport($type, $parameters, $format);

            // تحديد نوع المحتوى وامتداد الملف
            $contentType = $this->getContentType($format);
            $filename = "{$type}_report_" . date('Y-m-d_H-i-s') . ".{$format}";

            return response($exportedData, 200)
                ->header('Content-Type', $contentType)
                ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
                ->header('Cache-Control', 'no-cache, must-revalidate');

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'نوع تقرير أو صيغة تصدير غير صالحة',
                'error' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في تصدير التقرير',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * مسح التخزين المؤقت للتقارير
     */
    public function clearCache(Request $request)
    {
        try {
            $type = $request->input('type');
            $cleared = $this->reportService->clearReportCache($type);

            $message = $type 
                ? "تم مسح التخزين المؤقت لتقارير {$type} بنجاح"
                : 'تم مسح جميع التقارير المؤقتة بنجاح';

            return response()->json([
                'success' => true,
                'message' => $cleared ? $message : 'لا توجد بيانات مؤقتة لمسحها',
                'cleared' => $cleared
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في مسح التخزين المؤقت',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على إحصائيات التخزين المؤقت
     */
    public function cacheStats()
    {
        try {
            $stats = $this->reportService->getCacheStats();

            return response()->json([
                'success' => true,
                'message' => 'تم الحصول على إحصائيات التخزين المؤقت بنجاح',
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في الحصول على إحصائيات التخزين المؤقت',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * جدولة توليد تقرير
     */
    public function schedule(Request $request, string $type)
    {
        $request->validate([
            'schedule' => 'required|in:hourly,daily,weekly,monthly'
        ]);

        try {
            // التحقق من صحة المعاملات
            $parameters = $request->except('schedule');
            $validation = $this->reportService->validateReportParameters($type, $parameters);
            
            if (!$validation['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => 'معاملات غير صالحة',
                    'errors' => $validation['errors']
                ], 422);
            }

            $schedule = $request->input('schedule');
            $scheduled = $this->reportService->scheduleReportGeneration($type, $parameters, $schedule);

            return response()->json([
                'success' => $scheduled,
                'message' => $scheduled 
                    ? "تم جدولة التقرير {$type} بنجاح ({$schedule})"
                    : 'فشل في جدولة التقرير'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في جدولة التقرير',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * معاينة سريعة للتقرير (بيانات محدودة)
     */
    public function preview(Request $request, string $type)
    {
        try {
            // إضافة حد أقصى للنتائج للمعاينة
            $parameters = array_merge($request->all(), ['limit' => 10]);
            
            $validation = $this->reportService->validateReportParameters($type, $parameters);
            
            if (!$validation['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => 'معاملات غير صالحة',
                    'errors' => $validation['errors']
                ], 422);
            }

            // توليد التقرير بدون تخزين مؤقت للمعاينة
            $report = $this->reportService->generateReport($type, $parameters, false);
            
            // إرجاع ملخص فقط
            $preview = [
                'report_name' => $report['report_name'],
                'generated_at' => $report['generated_at'],
                'summary' => $report['summary'],
                'sample_data' => array_slice($report['data'], 0, 5), // أول 5 عناصر فقط
                'performance' => $report['performance']
            ];

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء معاينة التقرير بنجاح',
                'data' => $preview
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في إنشاء معاينة التقرير',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * اختبار مبدأ LSP
     */
    public function testLSP()
    {
        try {
            $lspTestService = new LSPTestService($this->reportService);
            $results = $lspTestService->runAllTests();

            return response()->json([
                'success' => true,
                'message' => 'تم تشغيل اختبارات LSP بنجاح',
                'data' => $results
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في تشغيل اختبارات LSP',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * اختبار مولد تقرير واحد
     */
    public function testSingleGenerator(string $type)
    {
        try {
            $lspTestService = new LSPTestService($this->reportService);
            $result = $lspTestService->testReportGenerator($type);

            return response()->json([
                'success' => true,
                'message' => "تم اختبار مولد التقرير {$type} بنجاح",
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "فشل في اختبار مولد التقرير {$type}",
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على نوع المحتوى حسب الصيغة
     */
    private function getContentType(string $format): string
    {
        return match ($format) {
            'json' => 'application/json',
            'csv' => 'text/csv',
            'xml' => 'application/xml',
            default => 'text/plain'
        };
    }
}