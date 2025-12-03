<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\Request;

class CoaController extends Controller
{
    public function index()
    {
        return view('coa.index'); // نفس ملف الواجهة الذي أرسلته
    }

    public function tree()
    {
        $roots = Account::whereNull('ParentAccountID')
            ->orderBy('AccountID')
            ->get()
            ->map(fn($a) => $this->transform($a));

        return response()->json(['data' => $roots]);
    }

    public function children($id)
    {
        $node = Account::findOrFail($id);

        $children = $node->children()
            ->orderBy('AccountID')
            ->get()
            ->map(fn($a) => $this->transform($a));

        return response()->json(['data' => $children]);
    }

    public function store(Request $request)
    {
        $parentId = $request->input('parent_id', $request->input('parent_account_id'));

        $request->validate([
            'name'          => ['required','string','max:100'],
            'account_type'  => ['required','in:Asset,Liability,Equity,Revenue,Expense,Customer,Supplier,Cashbox,Bank'],
            'is_group'      => ['nullable','boolean'],
            'is_active'     => ['nullable','boolean'],
            'phone_number'  => ['nullable','string','max:50'],
            'address'       => ['nullable','string','max:255'],
            'notes'         => ['nullable','string','max:500'],
            'parent_id'     => ['nullable','exists:accounts,AccountID'],
            'parent_account_id' => ['nullable','exists:accounts,AccountID'],
        ]);

        $acc = Account::create([
            'AccountName'     => $request->name,
            'ParentAccountID' => $parentId,
            'AccountType'     => $request->account_type,
            'is_group'        => (int) $request->boolean('is_group', false),
            'IsActive'        => (int) $request->boolean('is_active', true),
            'PhoneNumber'     => $request->phone_number,
            'Address'         => $request->address,
            'Notes'           => $request->notes,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'account' => $this->transform($acc)]);
        }

        return redirect()->route('coa.index')->with('success','تم إنشاء الحساب');
    }

    public function show($id)
    {
        $acc = Account::findOrFail($id);
        return response()->json(['ok' => true, 'account' => $this->transform($acc)]);
    }

    public function update(Request $request, $id)
    {
        $acc = Account::findOrFail($id);

        $request->validate([
            'name'          => ['nullable','string','max:100'],
            'phone_number'  => ['nullable','string','max:50'],
            'address'       => ['nullable','string','max:255'],
            'notes'         => ['nullable','string','max:500'],
            'is_active'     => ['nullable','boolean'],
        ]);

        // تحديث الحقول المسموح بتعديلها فقط (ليس نوع الحساب أو الحساب الأب)
        if ($request->has('name') && $request->input('name')) {
            $acc->AccountName = $request->name;
        }
        if ($request->has('phone_number')) {
            $acc->PhoneNumber = $request->phone_number;
        }
        if ($request->has('address')) {
            $acc->Address = $request->address;
        }
        if ($request->has('notes')) {
            $acc->Notes = $request->notes;
        }
        if ($request->has('is_active')) {
            $acc->IsActive = (int) $request->boolean('is_active');
        }

        $acc->save();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'account' => $this->transform($acc)]);
        }

        return redirect()->route('coa.index')->with('success','تم تعديل الحساب');
    }

    public function destroy(Request $request, $id)
    {
        $acc = Account::findOrFail($id);

        // منع حذف حساب لديه أبناء
        if ($acc->children()->exists()) {
            return response()->json(
                ['ok' => false, 'message' => 'لا يمكن حذف حساب يحتوي على حسابات فرعية'],
                409
            );
        }

        $acc->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'تم حذف الحساب بنجاح']);
        }

        return redirect()->route('coa.index')->with('success','تم حذف الحساب');
    }

    private function transform(Account $a): array
    {
        return [
            'id'            => (int) $a->AccountID,
            'parent_id'     => $a->ParentAccountID ? (int)$a->ParentAccountID : null,
            'name'          => $a->AccountName,
            'type'          => $a->AccountType,       // Asset/Liability/.../Customer/Supplier/...
            'is_group'      => (bool) $a->is_group,
            'has_children'  => $a->is_group ? true : $a->children()->exists(),
            'balance'       => 0.0,
            'phone'         => $a->PhoneNumber,
            'address'       => $a->Address,
            'notes'         => $a->Notes,
            'is_active'     => (bool) $a->IsActive,
        ];
    }
}
