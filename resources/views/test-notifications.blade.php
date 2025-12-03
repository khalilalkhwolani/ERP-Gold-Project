@extends('layouts.app')

@section('title', 'اختبار نظام التنبيهات الموحد')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-bell me-2"></i>
                        اختبار نظام التنبيهات الموحد
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>اختبار أنواع التنبيهات المختلفة:</h5>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-success" onclick="testSuccess()">
                                    <i class="fas fa-check-circle me-2"></i>
                                    تنبيه نجح
                                </button>
                                <button type="button" class="btn btn-danger" onclick="testError()">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    تنبيه خطأ
                                </button>
                                <button type="button" class="btn btn-warning" onclick="testWarning()">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    تنبيه تحذير
                                </button>
                                <button type="button" class="btn btn-info" onclick="testInfo()">
                                    <i class="fas fa-info-circle me-2"></i>
                                    تنبيه معلومات
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h5>اختبارات متقدمة:</h5>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-primary" onclick="testMultiple()">
                                    <i class="fas fa-layer-group me-2"></i>
                                    تنبيهات متعددة
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="testDuplicates()">
                                    <i class="fas fa-copy me-2"></i>
                                    اختبار التكرار
                                </button>
                                <button type="button" class="btn btn-dark" onclick="testLongMessage()">
                                    <i class="fas fa-align-left me-2"></i>
                                    رسالة طويلة
                                </button>
                                <button type="button" class="btn btn-outline-danger" onclick="clearAll()">
                                    <i class="fas fa-trash me-2"></i>
                                    مسح جميع التنبيهات
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="row">
                        <div class="col-12">
                            <h5>معلومات النظام:</h5>
                            <div class="alert alert-info">
                                <strong>حالة النظام:</strong>
                                <span id="systemStatus">جاري التحقق...</span>
                            </div>
                            <div class="alert alert-secondary">
                                <strong>إحصائيات:</strong>
                                <ul class="mb-0">
                                    <li>عدد التنبيهات النشطة: <span id="activeCount">0</span></li>
                                    <li>آخر تنبيه: <span id="lastNotification">لا يوجد</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// فحص حالة النظام
document.addEventListener('DOMContentLoaded', function() {
    checkSystemStatus();
    updateStats();
    
    // تحديث الإحصائيات كل ثانية
    setInterval(updateStats, 1000);
});

function checkSystemStatus() {
    const statusElement = document.getElementById('systemStatus');
    
    if (typeof window.notifications !== 'undefined') {
        statusElement.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>نظام التنبيهات الموحد يعمل بشكل صحيح</span>';
    } else {
        statusElement.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i>نظام التنبيهات الموحد غير متاح</span>';
    }
}

function updateStats() {
    const container = document.getElementById('toast-container');
    const activeCount = container ? container.children.length : 0;
    document.getElementById('activeCount').textContent = activeCount;
}

// اختبارات التنبيهات
function testSuccess() {
    if (window.notifications) {
        window.notifications.success('تم تنفيذ العملية بنجاح! 🎉');
        document.getElementById('lastNotification').textContent = 'تنبيه نجح - ' + new Date().toLocaleTimeString();
    } else {
        alert('نظام التنبيهات غير متاح');
    }
}

function testError() {
    if (window.notifications) {
        window.notifications.error('حدث خطأ أثناء تنفيذ العملية! ❌');
        document.getElementById('lastNotification').textContent = 'تنبيه خطأ - ' + new Date().toLocaleTimeString();
    } else {
        alert('نظام التنبيهات غير متاح');
    }
}

function testWarning() {
    if (window.notifications) {
        window.notifications.warning('تحذير: يرجى مراجعة البيانات المدخلة! ⚠️');
        document.getElementById('lastNotification').textContent = 'تنبيه تحذير - ' + new Date().toLocaleTimeString();
    } else {
        alert('نظام التنبيهات غير متاح');
    }
}

function testInfo() {
    if (window.notifications) {
        window.notifications.info('معلومات: تم حفظ البيانات تلقائياً! ℹ️');
        document.getElementById('lastNotification').textContent = 'تنبيه معلومات - ' + new Date().toLocaleTimeString();
    } else {
        alert('نظام التنبيهات غير متاح');
    }
}

function testMultiple() {
    if (window.notifications) {
        window.notifications.success('التنبيه الأول');
        setTimeout(() => window.notifications.warning('التنبيه الثاني'), 500);
        setTimeout(() => window.notifications.info('التنبيه الثالث'), 1000);
        setTimeout(() => window.notifications.error('التنبيه الأخير'), 1500);
        document.getElementById('lastNotification').textContent = 'تنبيهات متعددة - ' + new Date().toLocaleTimeString();
    } else {
        alert('نظام التنبيهات غير متاح');
    }
}

function testDuplicates() {
    if (window.notifications) {
        const message = 'هذا تنبيه مكرر - يجب أن يظهر مرة واحدة فقط';
        window.notifications.info(message);
        window.notifications.info(message); // يجب أن يتم منع التكرار
        window.notifications.info(message); // يجب أن يتم منع التكرار
        document.getElementById('lastNotification').textContent = 'اختبار التكرار - ' + new Date().toLocaleTimeString();
    } else {
        alert('نظام التنبيهات غير متاح');
    }
}

function testLongMessage() {
    if (window.notifications) {
        const longMessage = 'هذه رسالة طويلة جداً لاختبار كيفية تعامل نظام التنبيهات مع النصوص الطويلة. يجب أن تظهر بشكل صحيح ومقروء دون أن تؤثر على تصميم الصفحة أو تسبب مشاكل في العرض. هذا النص يحتوي على معلومات مهمة يجب أن تكون واضحة ومفهومة للمستخدم.';
        window.notifications.info(longMessage, 10000); // عرض لمدة 10 ثوان
        document.getElementById('lastNotification').textContent = 'رسالة طويلة - ' + new Date().toLocaleTimeString();
    } else {
        alert('نظام التنبيهات غير متاح');
    }
}

function clearAll() {
    if (window.notifications) {
        window.notifications.clearAll();
        document.getElementById('lastNotification').textContent = 'تم مسح جميع التنبيهات - ' + new Date().toLocaleTimeString();
    } else {
        alert('نظام التنبيهات غير متاح');
    }
}
</script>
@endsection
