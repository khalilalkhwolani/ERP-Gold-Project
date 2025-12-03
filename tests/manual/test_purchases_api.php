<?php

require_once 'vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// إنشاء تطبيق Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== اختبار API المشتريات ===\n\n";

try {
    // إنشاء طلب وهمي
    $request = Request::create('/purchases/search', 'GET', []);
    $request->headers->set('Accept', 'application/json');
    
    // إنشاء controller
    $controller = new \App\Http\Controllers\PurchasesController();
    $service = new \App\Services\Purchases\PurchaseService();
    
    // استدعاء الطريقة
    $response = $controller->search($request, $service);
    $data = $response->getData(true);
    
    echo "✅ نجح الاتصال بـ API المشتريات\n";
    echo "📊 الإحصائيات:\n";
    
    if (isset($data['stats'])) {
        $stats = $data['stats'];
        echo "   - إجمالي الفواتير: " . ($stats['total'] ?? 0) . "\n";
        echo "   - الفواتير المدفوعة: " . ($stats['paid'] ?? 0) . "\n";
        echo "   - الفواتير الجزئية: " . ($stats['partial'] ?? 0) . "\n";
        echo "   - الفواتير الآجلة: " . ($stats['due'] ?? 0) . "\n";
    } else {
        echo "   ❌ لا توجد إحصائيات في الاستجابة\n";
    }
    
    echo "\n📋 البيانات:\n";
    if (isset($data['data']) && is_array($data['data'])) {
        echo "   - عدد الفواتير: " . count($data['data']) . "\n";
        
        if (count($data['data']) > 0) {
            $first = $data['data'][0];
            echo "   - أول فاتورة: " . ($first['TransactionNumber'] ?? 'غير محدد') . "\n";
            echo "   - التاريخ: " . ($first['TransactionDate'] ?? 'غير محدد') . "\n";
            echo "   - الإجمالي: " . ($first['TotalAmount'] ?? 0) . " ريال\n";
        }
    } else {
        echo "   ❌ لا توجد بيانات فواتير\n";
    }
    
    echo "\n🔍 فحص قاعدة البيانات:\n";
    
    // فحص عدد فواتير الشراء في قاعدة البيانات
    $totalPurchases = \App\Models\Transaction::whereIn('TransactionType', ['Purchase', 'ScrapPurchase'])->count();
    echo "   - إجمالي فواتير الشراء في قاعدة البيانات: $totalPurchases\n";
    
    if ($totalPurchases > 0) {
        $latestPurchase = \App\Models\Transaction::whereIn('TransactionType', ['Purchase', 'ScrapPurchase'])
            ->orderByDesc('TransactionID')
            ->first();
        
        if ($latestPurchase) {
            echo "   - آخر فاتورة شراء: " . $latestPurchase->TransactionNumber . "\n";
            echo "   - تاريخها: " . $latestPurchase->TransactionDate . "\n";
            echo "   - قيمتها: " . $latestPurchase->TotalAmount . " ريال\n";
        }
    }
    
    echo "\n✅ تم الاختبار بنجاح!\n";
    
} catch (Exception $e) {
    echo "❌ خطأ في الاختبار: " . $e->getMessage() . "\n";
    echo "📍 الملف: " . $e->getFile() . "\n";
    echo "📍 السطر: " . $e->getLine() . "\n";
}
