<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\TokenService;
use Illuminate\Http\Request;

class PersonalAccessTokenController extends Controller
{
    private TokenService $tokenService;

    public function __construct(TokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    /**
     * إنشاء رمز وصول شخصي جديد
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'abilities' => 'array',
            'expires_at' => 'nullable|date|after:now'
        ]);

        $result = $this->tokenService->createToken(
            auth()->user()->UserID,
            $request->name,
            $request->abilities ?? [],
            $request->expires_at
        );

        return response()->json([
            'token' => $result['plainTextToken'],
            'name' => $request->name,
            'expires_at' => $request->expires_at
        ]);
    }

    /**
     * عرض جميع الرموز الشخصية للمستخدم
     */
    public function index()
    {
        $tokens = $this->tokenService->getUserTokens(auth()->user()->UserID);
        return response()->json($tokens);
    }

    /**
     * حذف رمز شخصي
     */
    public function destroy($id)
    {
        $result = $this->tokenService->deleteToken(auth()->user()->UserID, $id);

        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 404);
        }

        return response()->json(['message' => 'تم حذف الرمز بنجاح']);
    }

    /**
     * إحصائيات الرموز للمستخدم الحالي
     */
    public function stats()
    {
        $stats = $this->tokenService->getTokenStats();
        return response()->json($stats);
    }
}