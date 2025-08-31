<?php
echo "=== اختبار JWT عبر API ===\n";
echo "الموقع: https://xau.test\n";
echo "التاريخ: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 60) . "\n";

// إعداد cURL
function makeApiRequest($url, $method = 'GET', $data = null, $headers = []) {
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => array_merge([
            'Content-Type: application/json',
            'Accept: application/json'
        ], $headers)
    ]);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    return [
        'success' => empty($error) && $httpCode < 400,
        'http_code' => $httpCode,
        'response' => $response,
        'error' => $error
    ];
}

try {
    // 1. اختبار تسجيل الدخول
    echo "1. اختبار تسجيل الدخول:\n";
    $loginData = [
        'username' => 'admin',
        'password' => 'password' // كلمة مرور افتراضية
    ];
    
    $loginResult = makeApiRequest('https://xau.test/api/login', 'POST', $loginData);
    
    if ($loginResult['success']) {
        $loginResponse = json_decode($loginResult['response'], true);
        if (isset($loginResponse['token'])) {
            $token = $loginResponse['token'];
            echo "   ✓ تم تسجيل الدخول بنجاح\n";
            echo "   Token: " . substr($token, 0, 50) . "...\n";
            
            // 2. اختبار الحصول على معلومات المستخدم
            echo "\n2. اختبار الحصول على معلومات المستخدم:\n";
            $meResult = makeApiRequest('https://xau.test/api/me', 'GET', null, [
                'Authorization: Bearer ' . $token
            ]);
            
            if ($meResult['success']) {
                $meResponse = json_decode($meResult['response'], true);
                echo "   ✓ تم الحصول على معلومات المستخدم\n";
                echo "   الاسم: " . ($meResponse['FullName'] ?? 'غير محدد') . "\n";
                echo "   اسم المستخدم: " . ($meResponse['UserName'] ?? 'غير محدد') . "\n";
                echo "   ID: " . ($meResponse['UserID'] ?? 'غير محدد') . "\n";
            } else {
                echo "   ✗ فشل في الحصول على معلومات المستخدم\n";
                echo "   HTTP Code: " . $meResult['http_code'] . "\n";
                echo "   Response: " . $meResult['response'] . "\n";
            }
            
            // 3. اختبار تجديد Token
            echo "\n3. اختبار تجديد Token:\n";
            $refreshResult = makeApiRequest('https://xau.test/api/refresh', 'POST', null, [
                'Authorization: Bearer ' . $token
            ]);
            
            if ($refreshResult['success']) {
                $refreshResponse = json_decode($refreshResult['response'], true);
                if (isset($refreshResponse['token'])) {
                    $newToken = $refreshResponse['token'];
                    echo "   ✓ تم تجديد Token بنجاح\n";
                    echo "   Token الجديد: " . substr($newToken, 0, 50) . "...\n";
                    $token = $newToken; // استخدام Token الجديد
                } else {
                    echo "   ⚠ تم التجديد لكن لا يوجد token في الاستجابة\n";
                }
            } else {
                echo "   ✗ فشل في تجديد Token\n";
                echo "   HTTP Code: " . $refreshResult['http_code'] . "\n";
                echo "   Response: " . $refreshResult['response'] . "\n";
            }
            
            // 4. اختبار تسجيل الخروج
            echo "\n4. اختبار تسجيل الخروج:\n";
            $logoutResult = makeApiRequest('https://xau.test/api/logout', 'POST', null, [
                'Authorization: Bearer ' . $token
            ]);
            
            if ($logoutResult['success']) {
                echo "   ✓ تم تسجيل الخروج بنجاح\n";
                
                // 5. اختبار استخدام Token بعد تسجيل الخروج
                echo "\n5. اختبار Token بعد تسجيل الخروج:\n";
                $testResult = makeApiRequest('https://xau.test/api/me', 'GET', null, [
                    'Authorization: Bearer ' . $token
                ]);
                
                if (!$testResult['success'] || $testResult['http_code'] === 401) {
                    echo "   ✓ تم رفض Token بعد تسجيل الخروج (صحيح)\n";
                } else {
                    echo "   ⚠ Token لا يزال يعمل بعد تسجيل الخروج (مشكلة!)\n";
                }
            } else {
                echo "   ✗ فشل في تسجيل الخروج\n";
                echo "   HTTP Code: " . $logoutResult['http_code'] . "\n";
            }
            
        } else {
            echo "   ✗ لا يوجد token في استجابة تسجيل الدخول\n";
            echo "   Response: " . $loginResult['response'] . "\n";
        }
    } else {
        echo "   ✗ فشل في تسجيل الدخول\n";
        echo "   HTTP Code: " . $loginResult['http_code'] . "\n";
        echo "   Response: " . $loginResult['response'] . "\n";
        echo "   Error: " . $loginResult['error'] . "\n";
        
        if ($loginResult['http_code'] === 0) {
            echo "   💡 تأكد من أن Laragon يعمل وأن الموقع متاح على https://xau.test\n";
        }
    }
    
    // 6. اختبار Token منتهي الصلاحية (محاكاة)
    echo "\n6. معلومات إضافية:\n";
    echo "   - مدة صلاحية Token: 60 دقيقة\n";
    echo "   - يتم تسجيل الخروج التلقائي بعد انتهاء الصلاحية\n";
    echo "   - يمكن تجديد Token قبل انتهاء الصلاحية\n";
    echo "   - Token يُضاف إلى blacklist عند تسجيل الخروج\n";
    
} catch (Exception $e) {
    echo "خطأ في اختبار API: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "✓ انتهى اختبار JWT عبر API\n";

// 7. أمثلة على استخدام API
echo "\n7. أمثلة على استخدام API:\n";
echo "\n# تسجيل الدخول:\n";
echo "curl -X POST https://xau.test/api/login \\\n";
echo "  -H 'Content-Type: application/json' \\\n";
echo "  -d '{\"username\":\"admin\",\"password\":\"password\"}'\n";

echo "\n# الحصول على معلومات المستخدم:\n";
echo "curl -X GET https://xau.test/api/me \\\n";
echo "  -H 'Authorization: Bearer YOUR_TOKEN_HERE'\n";

echo "\n# تجديد Token:\n";
echo "curl -X POST https://xau.test/api/refresh \\\n";
echo "  -H 'Authorization: Bearer YOUR_TOKEN_HERE'\n";

echo "\n# تسجيل الخروج:\n";
echo "curl -X POST https://xau.test/api/logout \\\n";
echo "  -H 'Authorization: Bearer YOUR_TOKEN_HERE'\n";