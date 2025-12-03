<?php

namespace App\Http\Controllers\Api\Lookups;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class SalesSearchController extends Controller
{
    public function search(Request $request)
    {
        // 1. التحقق من المدخلات (Validation)
        // هذا يضمن أن المدخلات صحيحة وآمنة قبل استخدامها في الاستعلام.
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'], // يجب أن يكون تاريخ الانتهاء بعد أو يساوي تاريخ البداية
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // 2. بناء الاستعلام باستخدام Local Scope (شرح في الأسفل)
        $sales = Transaction::query()
            // استخدام scope لتطبيق الفلاتر
            ->saleType()
            ->filterByDate($validated)

            // التحميل المسبق للعلاقات
            ->with(['account', 'currency', 'user'])

            // الترتيب
            ->orderByDesc('TransactionDate')

            // التقسيم (Pagination)
            ->paginate($validated['per_page'] ?? 15); // استخدام القيمة المعتمدة أو الافتراضية

        // 3. الإرجاع كـ JSON
        return response()->json($sales);
    }
}
