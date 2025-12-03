<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductTypeController extends Controller
{
    public function index(): View
    {
        $types = DB::table('categories')
            ->where('CategoryType','ProductType')
            ->orderBy('CategoryName')
            ->paginate(20);
        return view('settings.product_types.index', compact('types'));
    }

    public function create(): View
    {
        return view('settings.product_types.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'CategoryName' => ['required','string','max:100'],
        ], [], [ 'CategoryName' => 'اسم فئة المنتج' ]);

        DB::table('categories')->insert([
            'CategoryName' => $data['CategoryName'],
            'CategoryType' => 'ProductType',
        ]);

        return redirect()->route('settings.product_types.index')->with('success','تمت إضافة فئة المنتج');
    }

    public function edit(int $id): View
    {
        $type = DB::table('categories')->where('CategoryID',$id)->where('CategoryType','ProductType')->first();
        abort_if(!$type, 404);
        return view('settings.product_types.edit', compact('type'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'CategoryName' => ['required','string','max:100'],
        ], [], [ 'CategoryName' => 'اسم فئة المنتج' ]);

        DB::table('categories')
            ->where('CategoryID',$id)
            ->where('CategoryType','ProductType')
            ->update(['CategoryName'=>$data['CategoryName']]);

        return redirect()->route('settings.product_types.index')->with('success','تم تحديث فئة المنتج');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('categories')->where('CategoryID',$id)->where('CategoryType','ProductType')->delete();
        return redirect()->route('settings.product_types.index')->with('success','تم حذف فئة المنتج');
    }
}