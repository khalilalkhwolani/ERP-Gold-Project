<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class SessionController extends Controller
{
    public function index()
    {
        // Get active sessions from database
        $sessions = DB::table('sessions')
            ->leftJoin('users', 'sessions.user_id', '=', 'users.UserID')
            ->select(
                'sessions.id',
                'sessions.user_id',
                'sessions.ip_address',
                'sessions.user_agent',
                'sessions.last_activity',
                'users.Username as username'
            )
            ->orderBy('sessions.last_activity', 'desc')
            ->get();

        // Convert timestamps and add status
        $sessions = $sessions->map(function ($session) {
            $session->last_activity_formatted = date('Y-m-d H:i:s', $session->last_activity);
            $session->is_active = $session->last_activity > (time() - 7200); // 2 hours
            $session->is_current = $session->id === Session::getId();
            return $session;
        });

        return view('settings.sessions.index', compact('sessions'));
    }

    public function destroy($id)
    {
        // Prevent deleting current session
        if ($id === Session::getId()) {
            return back()->with('error', 'لا يمكن حذف الجلسة الحالية');
        }

        DB::table('sessions')->where('id', $id)->delete();

        return back()->with('success', 'تم حذف الجلسة بنجاح');
    }
}