# 📡 API Reference - نظام XAU

## 🚀 نظرة عامة

هذا المرجع الشامل لجميع endpoints الخاصة بـ API نظام XAU، مع أمثلة عملية وتفاصيل كاملة.

## 🔗 Base URL

```
Production: https://xau.yourdomain.com/api
Development: https://xau.test/api
Local: http://localhost/api
```

## 🔐 Authentication

يدعم النظام نوعين من المصادقة:

### 1. JWT Bearer Token
```http
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

### 2. Personal Access Token
```http
Authorization: Bearer 1|abcdef123456789...
```

---

## 📋 Authentication Endpoints

### POST /api/login

تسجيل الدخول والحصول على JWT token.

**Request:**
```http
POST /api/login
Content-Type: application/json

{
    "username": "admin",
    "password": "password123"
}
```

**Response (200):**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJodHRwczovL3hhdS50ZXN0L2FwaS9sb2dpbiIsImlhdCI6MTcyNTAwMDAwMCwiZXhwIjoxNzI1MDAzNjAwLCJuYmYiOjE3MjUwMDAwMDAsImp0aSI6IjEyMzQ1Njc4OTAiLCJzdWIiOiIxIiwicHJ2IjoiMjNiZDVjODk0OWY2MDBhZGIzOWU3MDFjNDAwODcyZGI3YTU5NzZmNyIsInVpZCI6MSwidXNlcm5hbWUiOiJhZG1pbiJ9.signature"
}
```

**Response (401):**
```json
{
    "message": "بيانات الدخول غير صحيحة"
}
```

**Response (403):**
```json
{
    "message": "المستخدم غير فعّال"
}
```

**Response (429):**
```json
{
    "message": "تم تجاوز الحد المسموح من المحاولات. حاول مرة أخرى بعد 15 دقيقة.",
    "retry_after": 900
}
```

---

### POST /api/logout

تسجيل الخروج وإبطال الرمز الحالي.

**Request:**
```http
POST /api/logout
Authorization: Bearer {token}
```

**Response (200):**
```json
{
    "message": "تم تسجيل الخروج"
}
```

**Response (401):**
```json
{
    "message": "Unauthenticated"
}
```

---

### POST /api/refresh

تجديد JWT token.

**Request:**
```http
POST /api/refresh
Authorization: Bearer {token}
```

**Response (200):**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

**Response (401):**
```json
{
    "message": "Token has expired and can no longer be refreshed"
}
```

---

### GET /api/me

الحصول على معلومات المستخدم الحالي.

**Request:**
```http
GET /api/me
Authorization: Bearer {token}
```

**Response (200):**
```json
{
    "UserID": 1,
    "FullName": "المدير العام",
    "UserName": "admin",
    "Email": "admin@example.com",
    "GroupID": 1
}
```

**Response (401):**
```json
{
    "message": "Unauthenticated"
}
```

---

## 🎫 Personal Access Tokens Endpoints

### POST /api/tokens

إنشاء رمز وصول شخصي جديد.

**Request:**
```http
POST /api/tokens
Authorization: Bearer {jwt-token}
Content-Type: application/json

{
    "name": "Mobile App Token",
    "abilities": ["read:transactions", "write:payments"],
    "expires_at": "2025-12-31T23:59:59Z"
}
```

**Request Body Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| name | string | ✅ | اسم وصفي للرمز |
| abilities | array | ❌ | قائمة الصلاحيات |
| expires_at | datetime | ❌ | تاريخ انتهاء الصلاحية |

**Available Abilities:**
- `*` - جميع الصلاحيات
- `read:*` - قراءة جميع البيانات
- `write:*` - كتابة جميع البيانات
- `read:transactions` - قراءة المعاملات
- `write:transactions` - كتابة المعاملات
- `read:payments` - قراءة المدفوعات
- `write:payments` - كتابة المدفوعات
- `read:accounts` - قراءة الحسابات
- `write:accounts` - كتابة الحسابات
- `admin:users` - إدارة المستخدمين
- `admin:settings` - إدارة الإعدادات

**Response (200):**
```json
{
    "token": "1|abcdef123456789abcdef123456789abcdef12",
    "name": "Mobile App Token",
    "expires_at": "2025-12-31T23:59:59Z"
}
```

**Response (422):**
```json
{
    "message": "The given data was invalid.",
    "errors": {
        "name": ["The name field is required."],
        "expires_at": ["The expires at must be a date after now."]
    }
}
```

---

### GET /api/tokens

عرض جميع الرموز الشخصية للمستخدم الحالي.

**Request:**
```http
GET /api/tokens
Authorization: Bearer {jwt-token}
```

**Response (200):**
```json
[
    {
        "id": 1,
        "name": "Mobile App Token",
        "abilities": ["read:transactions", "write:payments"],
        "last_used_at": "2025-08-30T10:30:00Z",
        "expires_at": "2025-12-31T23:59:59Z",
        "created_at": "2025-08-30T09:00:00Z"
    },
    {
        "id": 2,
        "name": "External Service",
        "abilities": ["read:accounts"],
        "last_used_at": null,
        "expires_at": null,
        "created_at": "2025-08-29T14:20:00Z"
    }
]
```

---

### DELETE /api/tokens/{id}

حذف رمز وصول شخصي.

**Request:**
```http
DELETE /api/tokens/1
Authorization: Bearer {jwt-token}
```

**Response (200):**
```json
{
    "message": "تم حذف الرمز بنجاح"
}
```

**Response (404):**
```json
{
    "message": "الرمز غير موجود"
}
```

---

## 📊 Rate Limiting

جميع endpoints محمية بـ Rate Limiting:

| Endpoint | Limit | Window | Description |
|----------|-------|--------|-------------|
| POST /api/login | 5 requests | 1 minute | تسجيل الدخول |
| POST /api/refresh | 30 requests | 1 minute | تجديد الرموز |
| GET /api/me | 60 requests | 1 minute | معلومات المستخدم |
| POST /api/logout | 30 requests | 1 minute | تسجيل الخروج |
| POST /api/tokens | 10 requests | 1 minute | إنشاء رموز |
| GET /api/tokens | 60 requests | 1 minute | عرض الرموز |
| DELETE /api/tokens/* | 30 requests | 1 minute | حذف الرموز |

### Rate Limit Headers

```http
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
X-RateLimit-Reset: 1725003600
```

### Rate Limit Exceeded Response

```http
HTTP/1.1 429 Too Many Requests
Retry-After: 60

{
    "message": "تم تجاوز الحد المسموح من الطلبات",
    "retry_after": 60
}
```

---

## 🔍 Error Responses

### Standard Error Format

```json
{
    "message": "رسالة الخطأ",
    "errors": {
        "field_name": ["تفاصيل الخطأ"]
    }
}
```

### HTTP Status Codes

| Code | Meaning | Description |
|------|---------|-------------|
| 200 | OK | نجح الطلب |
| 201 | Created | تم إنشاء المورد |
| 400 | Bad Request | طلب غير صحيح |
| 401 | Unauthorized | غير مصرح |
| 403 | Forbidden | ممنوع |
| 404 | Not Found | غير موجود |
| 422 | Unprocessable Entity | بيانات غير صحيحة |
| 429 | Too Many Requests | تجاوز الحد المسموح |
| 500 | Internal Server Error | خطأ في الخادم |

---

## 🧪 Testing Examples

### cURL Examples

#### تسجيل الدخول
```bash
curl -X POST https://xau.test/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "password123"
  }'
```

#### الحصول على معلومات المستخدم
```bash
curl -X GET https://xau.test/api/me \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
```

#### إنشاء رمز شخصي
```bash
curl -X POST https://xau.test/api/tokens \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..." \
  -H "Content-Type: application/json" \
  -d '{
    "name": "API Integration",
    "abilities": ["read:transactions"],
    "expires_at": "2025-12-31T23:59:59Z"
  }'
```

### JavaScript Examples

#### تسجيل الدخول
```javascript
const response = await fetch('https://xau.test/api/login', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        username: 'admin',
        password: 'password123'
    })
});

const data = await response.json();
const token = data.token;
```

#### استخدام الرمز
```javascript
const userResponse = await fetch('https://xau.test/api/me', {
    headers: {
        'Authorization': `Bearer ${token}`
    }
});

const userData = await userResponse.json();
console.log(userData);
```

### PHP Examples

#### تسجيل الدخول
```php
$response = Http::post('https://xau.test/api/login', [
    'username' => 'admin',
    'password' => 'password123'
]);

$token = $response->json()['token'];
```

#### استخدام الرمز
```php
$response = Http::withToken($token)
    ->get('https://xau.test/api/me');

$userData = $response->json();
```

### Python Examples

#### تسجيل الدخول
```python
import requests

response = requests.post('https://xau.test/api/login', json={
    'username': 'admin',
    'password': 'password123'
})

token = response.json()['token']
```

#### استخدام الرمز
```python
headers = {'Authorization': f'Bearer {token}'}
response = requests.get('https://xau.test/api/me', headers=headers)
user_data = response.json()
```

---

## 🔧 SDK Examples

### Laravel HTTP Client

```php
use Illuminate\Support\Facades\Http;

class XauApiClient
{
    private $baseUrl;
    private $token;

    public function __construct($baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function login($username, $password)
    {
        $response = Http::post("{$this->baseUrl}/api/login", [
            'username' => $username,
            'password' => $password
        ]);

        if ($response->successful()) {
            $this->token = $response->json()['token'];
            return $this->token;
        }

        throw new Exception('Login failed: ' . $response->json()['message']);
    }

    public function me()
    {
        return $this->makeRequest('GET', '/api/me');
    }

    public function createToken($name, $abilities = [], $expiresAt = null)
    {
        return $this->makeRequest('POST', '/api/tokens', [
            'name' => $name,
            'abilities' => $abilities,
            'expires_at' => $expiresAt
        ]);
    }

    private function makeRequest($method, $endpoint, $data = [])
    {
        $request = Http::withToken($this->token);

        $response = $request->$method("{$this->baseUrl}{$endpoint}", $data);

        if ($response->successful()) {
            return $response->json();
        }

        throw new Exception("API Error: " . $response->json()['message']);
    }
}

// الاستخدام
$client = new XauApiClient('https://xau.test');
$client->login('admin', 'password123');
$userData = $client->me();
```

---

## 📝 Postman Collection

يمكنك استيراد هذه المجموعة إلى Postman:

```json
{
    "info": {
        "name": "XAU API",
        "description": "API collection for XAU system",
        "version": "1.0.0"
    },
    "auth": {
        "type": "bearer",
        "bearer": [
            {
                "key": "token",
                "value": "{{jwt_token}}",
                "type": "string"
            }
        ]
    },
    "variable": [
        {
            "key": "base_url",
            "value": "https://xau.test/api"
        },
        {
            "key": "jwt_token",
            "value": ""
        }
    ],
    "item": [
        {
            "name": "Authentication",
            "item": [
                {
                    "name": "Login",
                    "request": {
                        "method": "POST",
                        "header": [
                            {
                                "key": "Content-Type",
                                "value": "application/json"
                            }
                        ],
                        "body": {
                            "mode": "raw",
                            "raw": "{\n    \"username\": \"admin\",\n    \"password\": \"password123\"\n}"
                        },
                        "url": {
                            "raw": "{{base_url}}/login",
                            "host": ["{{base_url}}"],
                            "path": ["login"]
                        }
                    }
                },
                {
                    "name": "Get User Info",
                    "request": {
                        "method": "GET",
                        "header": [],
                        "url": {
                            "raw": "{{base_url}}/me",
                            "host": ["{{base_url}}"],
                            "path": ["me"]
                        }
                    }
                }
            ]
        }
    ]
}
```

---

## 🚀 Quick Start Guide

### 1. الحصول على JWT Token

```bash
# تسجيل الدخول
curl -X POST https://xau.test/api/login \
  -H "Content-Type: application/json" \
  -d '{"username": "admin", "password": "password123"}'

# النتيجة
{"token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."}
```

### 2. استخدام JWT Token

```bash
# الحصول على معلومات المستخدم
curl -X GET https://xau.test/api/me \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
```

### 3. إنشاء Personal Access Token

```bash
# إنشاء رمز شخصي
curl -X POST https://xau.test/api/tokens \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..." \
  -H "Content-Type: application/json" \
  -d '{
    "name": "My API Token",
    "abilities": ["read:transactions"]
  }'

# النتيجة
{"token": "1|abcdef123456789...", "name": "My API Token"}
```

### 4. استخدام Personal Access Token

```bash
# استخدام الرمز الشخصي
curl -X GET https://xau.test/api/me \
  -H "Authorization: Bearer 1|abcdef123456789..."
```

---

**آخر تحديث:** 30 أغسطس 2025  
**الإصدار:** 1.0  
**المطور:** فريق XAU