<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        $groupId = $request->query('group_id');
        // Detect username column (legacy: UserName, alt: Username)
        $usernameCol = Schema::hasColumn('users', 'UserName') ? 'UserName' : (Schema::hasColumn('users','Username') ? 'Username' : null);
        $nameCol = Schema::hasColumn('users', 'FullName') ? 'FullName' : (Schema::hasColumn('users','name') ? 'name' : null);
        $emailCol = Schema::hasColumn('users', 'Email') ? 'Email' : (Schema::hasColumn('users','email') ? 'email' : null);

        $users = DB::table('users')
            ->leftJoin('usergroups as g', 'g.GroupID', '=', 'users.GroupID')
            ->select('users.*', DB::raw('g.GroupName as GroupName'))
            ->when($q !== '' && $nameCol, function ($query) use ($q, $nameCol) {
                $query->where($nameCol, 'like', "%$q%");
            })
            ->when($q !== '' && $usernameCol, function ($query) use ($q, $usernameCol) {
                $query->orWhere($usernameCol, 'like', "%$q%");
            })
            ->when($groupId !== null && $groupId !== '', function ($query) use ($groupId) {
                $query->where('users.GroupID', (int)$groupId);
            })
            ->orderBy('UserID', 'desc')
            ->paginate(15)
            ->withQueryString();

        $groups = DB::table('usergroups')->select('GroupID', 'GroupName')->orderBy('GroupName')->get();

        return view('settings.users', [
            'users'   => $users,
            'groups'  => $groups,
            'q'       => $q,
            'groupId' => $groupId,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'FullName' => 'required|string|max:100',
            'GroupID'  => 'nullable|integer|exists:usergroups,GroupID',
            'IsActive' => 'required|boolean',
        ]);

        DB::table('users')->where('UserID', $id)->update([
            'FullName' => $data['FullName'],
            'GroupID'  => $data['GroupID'] ?? null,
            'IsActive' => (int)$data['IsActive'],
        ]);

        return back()->with('status', 'تم تحديث بيانات المستخدم');
    }

    public function destroy(int $id)
    {
        DB::table('users')->where('UserID', $id)->delete();
        return back()->with('status', 'تم حذف المستخدم');
    }

    public function store(Request $request)
    {
        $usernameCol = Schema::hasColumn('users', 'UserName') ? 'UserName' : (Schema::hasColumn('users','Username') ? 'Username' : null);

        $data = $request->validate([
            'FullName'  => 'required|string|max:100',
            // validate unique on detected username column if present
            'UserName'  => $usernameCol === 'UserName' ? 'required|string|max:60|unique:users,UserName' : 'nullable|string|max:60',
            'Username'  => $usernameCol === 'Username' ? 'required|string|max:60|unique:users,Username' : 'nullable|string|max:60',
            'Password'  => 'required|string|min:6',
            'GroupID'   => 'nullable|integer|exists:usergroups,GroupID',
            'IsActive'  => 'nullable|boolean',
        ]);

        // choose incoming username field based on schema
        $inputUsername = $usernameCol === 'Username' ? ($data['Username'] ?? $request->input('UserName')) : ($data['UserName'] ?? $request->input('Username'));

        DB::table('users')->insert([
            'FullName'     => $data['FullName'],
            $usernameCol   => $inputUsername,
            'PasswordHash' => Hash::make($data['Password']),
            'GroupID'      => $data['GroupID'] ?? null,
            'IsActive'     => (int)($data['IsActive'] ?? 1),
        ]);

        return redirect()->route('settings.users')->with('status', 'تم إضافة المستخدم بنجاح');
    }

    public function activate(int $id)
    {
        DB::table('users')->where('UserID', $id)->update(['IsActive' => 1]);
        return back()->with('status', 'تم تفعيل المستخدم');
    }

    public function deactivate(int $id)
    {
        DB::table('users')->where('UserID', $id)->update(['IsActive' => 0]);
        return back()->with('status', 'تم تعطيل المستخدم');
    }

    public function resetPassword(Request $request, int $id)
    {
        $data = $request->validate([
            'new_password' => 'required|string|min:6|max:100',
        ]);
        DB::table('users')->where('UserID', $id)->update([
            'PasswordHash' => Hash::make($data['new_password']),
        ]);
        return back()->with('status', 'تم تحديث كلمة المرور للمستخدم');
    }
}