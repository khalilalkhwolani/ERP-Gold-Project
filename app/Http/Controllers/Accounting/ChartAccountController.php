<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\ChartAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChartAccountController extends Controller
{
    /**
     * عرض صفحة دليل الحسابات (الشجرة).
     */
    public function index()
    {
        return view('coa.index');
    }

    /**
     * جلب الجذور للشجرة: /coa/tree
     */
    public function tree()
    {
        $roots = ChartAccount::query()
            ->whereNull('parent_id')
            ->orderBy('position')
            ->get(['id','parent_id','code','name','root','nature','is_group','position'])
            ->map(function ($n) {
                return [
                    'id'            => $n->id,
                    'parent_id'     => $n->parent_id,
                    'code'          => $n->code,
                    'name'          => $n->name,
                    'type'          => $this->mapRootToType($n->root), // Asset/Liability/...
                    'root'          => $n->root,
                    'nature'        => $n->nature,
                    'is_group'      => (bool) $n->is_group,
                    'position'      => (int) $n->position,
                    'has_children'  => $n->is_group ? true : $n->children()->exists(),
                    'balance'       => 0.0, // يمكن لاحقًا ربطه بالقيود
                ];
            });

        return response()->json(['data' => $roots]);
    }

    /**
     * جلب الأبناء المباشرين لعقدة: /coa/{node}/children
     */
    public function children(ChartAccount $node)
    {
        $children = $node->children()
            ->orderBy('position')
            ->get(['id','parent_id','code','name','root','nature','is_group','position'])
            ->map(function ($c) {
                return [
                    'id'            => $c->id,
                    'parent_id'     => $c->parent_id,
                    'code'          => $c->code,
                    'name'          => $c->name,
                    'type'          => $this->mapRootToType($c->root),
                    'root'          => $c->root,
                    'nature'        => $c->nature,
                    'is_group'      => (bool) $c->is_group,
                    'position'      => (int) $c->position,
                    'has_children'  => $c->is_group ? true : $c->children()->exists(),
                    'balance'       => 0.0, // يمكن لاحقًا ربطه بالقيود
                ];
            });

        return response()->json(['data' => $children]);
    }

    /**
     * إنشاء عقدة جديدة في شجرة الحسابات.
     * يقبل parent_id أو parent_account_id.
     * يرجع JSON إذا كان الطلب يريده (Accept: application/json).
     */
    public function store(Request $request)
    {
        // دعم الاسمين للقيمة نفسها
        $parentId = $request->input('parent_id', $request->input('parent_account_id'));

        $data = $request->validate([
            'name'   => ['required','string','max:100'],
            // نتحقق يدويًا من parentId أدناه
            'is_group' => ['nullable','boolean'],
            'nature'   => ['nullable','in:debit,credit'],
            'root'     => ['nullable','in:assets,liabilities,equity,income,expenses'],
        ], [], [
            'name' => 'اسم الحساب',
        ]);

        if ($parentId !== null) {
            // وجود الأب اختياري، لكن إن أُرسل يجب أن يكون صحيحًا
            $request->merge(['__parent_id' => $parentId]); // لتمريره للـ validator مؤقتًا
            $request->validate([
                '__parent_id' => ['exists:chart_accounts,id'],
            ], [], [
                '__parent_id' => 'الحساب الأب',
            ]);
        }

        $isGroup = (bool)($data['is_group'] ?? true); // الوضع الافتراضي: مجموعة

        $account = DB::transaction(function () use ($data, $parentId, $isGroup) {
            $parent = null;
            $root   = $data['root'] ?? null;

            if (!empty($parentId)) {
                $parent = ChartAccount::findOrFail($parentId);
                $root   = $parent->root; // توريث الجذر من الأب
            } else {
                // الجذور يجب تحديد root لها
                if (!$root) {
                    abort(422, 'Root must be one of: assets, liabilities, equity, income, expenses');
                }
            }

            // تحديد ترتيب الأخوة
            if ($parent) {
                $position = (int) ChartAccount::where('parent_id', $parent->id)->max('position') + 1;
            } else {
                $position = (int) ChartAccount::whereNull('parent_id')->max('position') + 1;
            }

            // توليد كود هرمي بسيط
            if ($parent) {
                $nextIndex = (int) ChartAccount::where('parent_id', $parent->id)->count() + 1;
                $code = rtrim((string)$parent->code, '.') . '.' . $nextIndex;
            } else {
                // رقم تسلسلي للجذور
                $existingRootCodes = ChartAccount::whereNull('parent_id')->pluck('code')->toArray();
                $maxTop = 0;
                foreach ($existingRootCodes as $rc) {
                    $n = (int) preg_replace('/[^0-9]/', '', (string) $rc);
                    $maxTop = max($maxTop, $n);
                }
                $code = (string) ($maxTop + 1);
            }

            $account = ChartAccount::create([
                'parent_id' => $parent->id ?? null,
                'code'      => $code,
                'name'      => $data['name'],
                'root'      => $root,
                'nature'    => $isGroup ? null : ($data['nature'] ?? null),
                'is_group'  => $isGroup,
                'position'  => $position,
            ]);

            return $account;
        });

        // إن كان الطلب يريد JSON (fetch/axios)
        if ($request->wantsJson()) {
            return response()->json([
                'ok'      => true,
                'account' => [
                    'id'           => $account->id,
                    'parent_id'    => $account->parent_id,
                    'code'         => $account->code,
                    'name'         => $account->name,
                    'type'         => $this->mapRootToType($account->root),
                    'root'         => $account->root,
                    'nature'       => $account->nature,
                    'is_group'     => (bool) $account->is_group,
                    'position'     => (int) $account->position,
                    'has_children' => (bool) $account->is_group,
                    'balance'      => 0.0,
                ]
            ]);
        }

        // وإلا نعيد توجيه تقليدي
        return redirect()->route('coa.index')->with('success', 'تم إنشاء الحساب في شجرة الحسابات');
    }

    /**
     * تحويل قيمة root النصية إلى قيمة type التي يتوقعها الواجهة (بالإنجليزية).
     */
    private function mapRootToType(?string $root): string
    {
        return match ($root) {
            'assets'      => 'Asset',
            'liabilities' => 'Liability',
            'equity'      => 'Equity',
            'income'      => 'Revenue',
            'expenses'    => 'Expense',
            default       => 'Asset', // افتراضي آمن
        };
    }
}
