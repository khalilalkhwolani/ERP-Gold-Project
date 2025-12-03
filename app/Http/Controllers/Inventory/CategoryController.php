<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // GET /settings/categories
    public function index()
    {
        $purities = Category::purities()->orderBy('CategoryName')->get();
        $productTypes = Category::productTypes()->orderBy('CategoryName')->get();

        return view('settings.categories.index', compact('purities', 'productTypes'));
    }

    // GET /settings/categories/create
    public function create()
    {
        return view('settings.categories.create');
    }

    // POST /settings/categories
    public function store(Request $request)
    {
        $data = $request->validate([
            'CategoryName' => ['required', 'string', 'max:100'],
            'CategoryType' => ['required', 'in:Purity,ProductType'],
            'BuyPricePerGram' => ['nullable', 'numeric', 'min:0'],
            'SellPricePerGram' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'CategoryName' => 'اسم الفئة',
            'CategoryType' => 'نوع الفئة',
            'BuyPricePerGram' => 'سعر الشراء للجرام',
            'SellPricePerGram' => 'سعر البيع للجرام',
        ]);

        // التحقق من أن أسعار الذهب مطلوبة للعيارات
        if ($data['CategoryType'] === 'Purity') {
            $request->validate([
                'BuyPricePerGram' => ['required', 'numeric', 'min:0'],
                'SellPricePerGram' => ['required', 'numeric', 'min:0'],
            ], [], [
                'BuyPricePerGram' => 'سعر الشراء للجرام',
                'SellPricePerGram' => 'سعر البيع للجرام',
            ]);
        }

        // إزالة الأسعار إذا كان النوع "نوع منتج"
        if ($data['CategoryType'] === 'ProductType') {
            $data['BuyPricePerGram'] = null;
            $data['SellPricePerGram'] = null;
        }

        Category::create($data);

        return redirect()->route('settings.categories.index')
            ->with('success', 'تمت إضافة الفئة بنجاح');
    }

    // GET /settings/categories/{category}/edit
    public function edit(Category $category)
    {
        return view('settings.categories.edit', compact('category'));
    }

    // PUT /settings/categories/{category}
    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'CategoryName' => ['required', 'string', 'max:100'],
            'CategoryType' => ['required', 'in:Purity,ProductType'],
            'BuyPricePerGram' => ['nullable', 'numeric', 'min:0'],
            'SellPricePerGram' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'CategoryName' => 'اسم الفئة',
            'CategoryType' => 'نوع الفئة',
            'BuyPricePerGram' => 'سعر الشراء للجرام',
            'SellPricePerGram' => 'سعر البيع للجرام',
        ]);

        // التحقق من أن أسعار الذهب مطلوبة للعيارات
        if ($data['CategoryType'] === 'Purity') {
            $request->validate([
                'BuyPricePerGram' => ['required', 'numeric', 'min:0'],
                'SellPricePerGram' => ['required', 'numeric', 'min:0'],
            ], [], [
                'BuyPricePerGram' => 'سعر الشراء للجرام',
                'SellPricePerGram' => 'سعر البيع للجرام',
            ]);
        }

        // إزالة الأسعار إذا كان النوع "نوع منتج"
        if ($data['CategoryType'] === 'ProductType') {
            $data['BuyPricePerGram'] = null;
            $data['SellPricePerGram'] = null;
        }

        $category->update($data);

        return redirect()->route('settings.categories.index')
            ->with('success', 'تم تحديث الفئة بنجاح');
    }

    // DELETE /settings/categories/{category}
    public function destroy(Category $category)
    {
        // التحقق من عدم وجود منتجات مرتبطة
        $productsCount = $category->productsAsPurity()->count() + $category->productsAsType()->count();

        if ($productsCount > 0) {
            return redirect()->route('settings.categories.index')
                ->with('error', 'لا يمكن حذف هذه الفئة لأنها مرتبطة بمنتجات موجودة');
        }

        $category->delete();

        return redirect()->route('settings.categories.index')
            ->with('success', 'تم حذف الفئة بنجاح');
    }
}