<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Warehouse;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\GlEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private $customer;
    private $warehouse;
    private $currency;
    private $paymentAccount;
    private $inventoryItem;

    protected function setUp(): void
    {
        parent::setUp();

        // إنشاء العملة
        $this->currency = Currency::create([
            'CurrencyID' => 1,
            'CurrencyCode' => 'SAR',
            'CurrencyName' => 'Saudi Riyal',
            'IsActive' => 1,
        ]);

        // إنشاء العميل
        $this->customer = Account::create([
            'AccountID' => 1,
            'AccountType' => 'Customer',
            'AccountName' => 'عميل اختبار',
            'IsActive' => 1,
        ]);

        // إنشاء حساب الدفع (صندوق)
        $this->paymentAccount = Account::create([
            'AccountID' => 2,
            'AccountType' => 'Cashbox',
            'AccountName' => 'صندوق YER',
            'IsActive' => 1,
        ]);

        // إنشاء المستودع
        $this->warehouse = Warehouse::create([
            'WarehouseID' => 1,
            'WarehouseName' => 'المستودع الرئيسي',
            'IsActive' => 1,
        ]);

        // إنشاء منتج
        $product = Product::create([
            'ProductID' => 1,
            'ProductName' => 'خاتم ذهبي',
            'ProductCode' => 'RING-001',
            'IsActive' => 1,
        ]);

        // إنشاء عنصر مخزون
        $this->inventoryItem = InventoryItem::create([
            'ItemID' => 1,
            'ItemCode' => 'ITEM-000001',
            'ProductID' => $product->ProductID,
            'WarehouseID' => $this->warehouse->WarehouseID,
            'TotalWeight' => 100,
            'PiecesCount' => 1,
            'StoneWeight' => 5,
            'LaborCost' => 500,
            'cost_price' => 5000,
            'Status' => 'Available',
        ]);
    }

    /**
     * اختبار البحث عن الأصناف
     */
    public function test_can_search_items()
    {
        $response = $this->get('/api/sales/search-items?search=RING&warehouse_id=1');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonCount(1, 'data');
    }

    /**
     * اختبار البحث مع رقم مستودع غير صحيح
     */
    public function test_search_items_with_invalid_warehouse()
    {
        $response = $this->get('/api/sales/search-items?search=RING&warehouse_id=999');

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonCount(0, 'data');
    }

    /**
     * اختبار إنشاء فاتورة مبيعات بنجاح
     */
    public function test_can_create_sales_invoice()
    {
        $data = [
            'customer_id' => $this->customer->AccountID,
            'warehouse_id' => $this->warehouse->WarehouseID,
            'currency_id' => $this->currency->CurrencyID,
            'payment_account_id' => $this->paymentAccount->AccountID,
            'transaction_date' => now()->format('Y-m-d'),
            'paid_amount' => 5000,
            'notes' => 'اختبار',
            'items' => [
                [
                    'inventory_item_id' => $this->inventoryItem->ItemID,
                    'weight' => 50,
                    'gold_price_per_gram' => 100,
                    'labor_cost' => 250,
                    'stone_price' => 100,
                ]
            ]
        ];

        $response = $this->post('/api/sales/create', $data);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'transaction_id',
            'transaction_number',
            'total_amount'
        ]);

        // التحقق من إنشاء الفاتورة في قاعدة البيانات
        $this->assertDatabaseHas('transactions', [
            'TransactionType' => 'Sale',
            'AccountID' => $this->customer->AccountID,
        ]);

        // التحقق من تحديث المخزون
        $updatedItem = InventoryItem::find($this->inventoryItem->ItemID);
        $this->assertEquals(50, $updatedItem->TotalWeight); // 100 - 50
    }

    /**
     * اختبار فشل الإنشاء مع مخزون غير كافٍ
     */
    public function test_cannot_create_invoice_with_insufficient_stock()
    {
        $data = [
            'customer_id' => $this->customer->AccountID,
            'warehouse_id' => $this->warehouse->WarehouseID,
            'currency_id' => $this->currency->CurrencyID,
            'payment_account_id' => $this->paymentAccount->AccountID,
            'transaction_date' => now()->format('Y-m-d'),
            'paid_amount' => 5000,
            'items' => [
                [
                    'inventory_item_id' => $this->inventoryItem->ItemID,
                    'weight' => 150, // أكثر من المتاح (100)
                    'gold_price_per_gram' => 100,
                    'labor_cost' => 250,
                    'stone_price' => 100,
                ]
            ]
        ];

        $response = $this->post('/api/sales/create', $data);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    /**
     * اختبار فشل الإنشاء مع عميل غير موجود
     */
    public function test_cannot_create_invoice_with_invalid_customer()
    {
        $data = [
            'customer_id' => 999,
            'warehouse_id' => $this->warehouse->WarehouseID,
            'currency_id' => $this->currency->CurrencyID,
            'payment_account_id' => $this->paymentAccount->AccountID,
            'transaction_date' => now()->format('Y-m-d'),
            'paid_amount' => 5000,
            'items' => [
                [
                    'inventory_item_id' => $this->inventoryItem->ItemID,
                    'weight' => 50,
                    'gold_price_per_gram' => 100,
                    'labor_cost' => 250,
                    'stone_price' => 100,
                ]
            ]
        ];

        $response = $this->post('/api/sales/create', $data);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    /**
     * اختبار فشل الإنشاء مع بنود فارغة
     */
    public function test_cannot_create_invoice_with_no_items()
    {
        $data = [
            'customer_id' => $this->customer->AccountID,
            'warehouse_id' => $this->warehouse->WarehouseID,
            'currency_id' => $this->currency->CurrencyID,
            'payment_account_id' => $this->paymentAccount->AccountID,
            'transaction_date' => now()->format('Y-m-d'),
            'paid_amount' => 0,
            'items' => []
        ];

        $response = $this->post('/api/sales/create', $data);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    /**
     * اختبار إنشاء القيود المحاسبية
     */
    public function test_accounting_entries_created()
    {
        $data = [
            'customer_id' => $this->customer->AccountID,
            'warehouse_id' => $this->warehouse->WarehouseID,
            'currency_id' => $this->currency->CurrencyID,
            'payment_account_id' => $this->paymentAccount->AccountID,
            'transaction_date' => now()->format('Y-m-d'),
            'paid_amount' => 5000,
            'items' => [
                [
                    'inventory_item_id' => $this->inventoryItem->ItemID,
                    'weight' => 50,
                    'gold_price_per_gram' => 100,
                    'labor_cost' => 250,
                    'stone_price' => 100,
                ]
            ]
        ];

        $response = $this->post('/api/sales/create', $data);
        $response->assertStatus(201);

        // التحقق من إنشاء قيد محاسبي
        $entry = GlEntry::where('source_type', 'sale')->first();
        $this->assertNotNull($entry);
        $this->assertTrue($entry->is_balanced);
    }

    /**
     * اختبار توليد رقم الفاتورة الفريد
     */
    public function test_unique_invoice_number_generation()
    {
        $data = [
            'customer_id' => $this->customer->AccountID,
            'warehouse_id' => $this->warehouse->WarehouseID,
            'currency_id' => $this->currency->CurrencyID,
            'payment_account_id' => $this->paymentAccount->AccountID,
            'transaction_date' => now()->format('Y-m-d'),
            'paid_amount' => 5000,
            'items' => [
                [
                    'inventory_item_id' => $this->inventoryItem->ItemID,
                    'weight' => 25,
                    'gold_price_per_gram' => 100,
                    'labor_cost' => 250,
                    'stone_price' => 100,
                ]
            ]
        ];

        $response1 = $this->post('/api/sales/create', $data);
        $response2 = $this->post('/api/sales/create', $data);

        $number1 = $response1->json('transaction_number');
        $number2 = $response2->json('transaction_number');

        $this->assertNotEquals($number1, $number2);
        $this->assertStringContainsString('SAL-', $number1);
        $this->assertStringContainsString('SAL-', $number2);
    }
}