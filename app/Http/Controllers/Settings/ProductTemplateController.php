<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductTemplateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $q = DB::table('products as p')
            ->leftJoin('categories as t', 't.CategoryID','=','p.ProductTypeID')
            ->leftJoin('categories as pu','pu.CategoryID','=','p.PurityID')
            ->select([
                'p.ProductID','p.ProductName','p.DefaultLaborCost',
                // 'p.DefaultStonePrice',  // تم تعليق الحقول المتعلقة بالأحجار
                't.CategoryName as ProductTypeName','pu.CategoryName as PurityName',
                'p.ProductTypeID','p.PurityID'
            ])
            ->orderBy('p.ProductName');

        $products = $q->paginate(15);

        // Lists for modal create form
        $productTypes = DB::table('categories')->where('CategoryType','ProductType')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);
        $purities     = DB::table('categories')->where('CategoryType','Purity')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);

        return view('settings.products.index', compact('products','productTypes','purities'));
    }

    public function create(): View
    {
        $productTypes = DB::table('categories')->where('CategoryType','ProductType')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);
        $purities     = DB::table('categories')->where('CategoryType','Purity')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);
        return view('settings.products.create', compact('productTypes','purities'));
    }

    public function store(ProductTemplateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        DB::table('products')->insert([
            'ProductName'        => $data['ProductName'],
            'ProductTypeID'      => (int)$data['ProductTypeID'],
            'PurityID'           => (int)$data['PurityID'],
            'DefaultLaborCost'   => (float)$data['DefaultLaborCost'],
            // 'DefaultStonePrice'  => (float)$data['DefaultStonePrice'],  // تم تعليق الحقول المتعلقة بالأحجار
        ]);
        return redirect()->route('settings.products.index')->with('success','تم إضافة القالب بنجاح');
    }

    public function edit(int $id): View
    {
        $product = DB::table('products')->where('ProductID',$id)->first();
        abort_if(!$product, 404);
        $productTypes = DB::table('categories')->where('CategoryType','ProductType')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);
        $purities     = DB::table('categories')->where('CategoryType','Purity')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);
        return view('settings.products.edit', compact('product','productTypes','purities'));
    }

    public function update(ProductTemplateRequest $request, int $id): RedirectResponse
    {
        $data = $request->validated();
        DB::table('products')->where('ProductID',$id)->update([
            'ProductName'        => $data['ProductName'],
            'ProductTypeID'      => (int)$data['ProductTypeID'],
            'PurityID'           => (int)$data['PurityID'],
            'DefaultLaborCost'   => (float)$data['DefaultLaborCost'],
            // 'DefaultStonePrice'  => (float)$data['DefaultStonePrice'],  // تم تعليق الحقول المتعلقة بالأحجار
        ]);
        return redirect()->route('settings.products.index')->with('success','تم تحديث القالب بنجاح');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('products')->where('ProductID',$id)->delete();
        return redirect()->route('settings.products.index')->with('success','تم حذف القالب');
    }
}