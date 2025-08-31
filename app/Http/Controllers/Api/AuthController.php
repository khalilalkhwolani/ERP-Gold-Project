<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Auth\AuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * تسجيل الدخول
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $result = $this->authService->authenticate($request->only('username', 'password'));

        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 401);
        }

        return response()->json(['token' => $result['token']]);
    }

    /**
     * تسجيل الخروج
     */
    public function logout()
    {
        $this->authService->logout();
        return response()->json(['message' => 'تم تسجيل الخروج']);
    }

    /**
     * تجديد الرمز
     */
    public function refresh()
    {
        $result = $this->authService->refresh();
        
        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 401);
        }

        return response()->json(['token' => $result['token']]);
    }

    /**
     * معلومات المستخدم الحالي
     */
    public function me()
    {
        $user = $this->authService->getCurrentUser();
        
        return response()->json([
            'UserID'   => $user->UserID,
            'FullName' => $user->FullName,
            'UserName' => $user->UserName ?? null,
            'Email'    => $user->Email ?? null,
            'GroupID'  => $user->GroupID ?? null,
        ]);
    }
}