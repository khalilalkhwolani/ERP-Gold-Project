<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * API Controller for Authentication Operations
 *
 * This controller handles all authentication-related API endpoints including
 * login, logout, token refresh, and user information retrieval.
 *
 * @package App\Http\Controllers\Api
 * @author Gold Trading System
 * @version 1.0
 *
 * @api {group} Authentication API endpoints for user authentication
 */
class AuthController extends Controller
{
    /**
     * Authentication service instance
     *
     * @var AuthService
     */
    private AuthService $authService;

    /**
     * Constructor - Inject AuthService dependency
     *
     * @param AuthService $authService The authentication service
     */
    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Authenticate user and generate access token
     *
     * This endpoint authenticates a user with username and password,
     * and returns a JWT token for subsequent API requests.
     *
     * @api {post} /api/auth/login User Login
     * @apiName LoginUser
     * @apiGroup Authentication
     * @apiVersion 1.0.0
     *
     * @apiParam {String} username User's username (required)
     * @apiParam {String} password User's password (required)
     *
     * @apiSuccess {String} token JWT access token
     * @apiSuccessExample {json} Success Response:
     *     HTTP/1.1 200 OK
     *     {
     *       "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
     *     }
     *
     * @apiError {String} message Error message
     * @apiErrorExample {json} Error Response:
     *     HTTP/1.1 401 Unauthorized
     *     {
     *       "message": "بيانات الدخول غير صحيحة"
     *     }
     *
     * @param Request $request The HTTP request containing login credentials
     * @return JsonResponse JSON response with token or error message
     */
    public function login(Request $request): JsonResponse
    {
        // Validate input parameters
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Attempt authentication through service
        $result = $this->authService->authenticate($request->only('username', 'password'));

        // Check if authentication failed
        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 401);
        }

        // Return success response with token
        return response()->json(['token' => $result['token']]);
    }

    /**
     * Logout user and invalidate token
     *
     * This endpoint logs out the current user and invalidates their JWT token.
     *
     * @api {post} /api/auth/logout User Logout
     * @apiName LogoutUser
     * @apiGroup Authentication
     * @apiVersion 1.0.0
     * @apiHeader {String} Authorization Bearer JWT token
     *
     * @apiSuccess {String} message Success message
     * @apiSuccessExample {json} Success Response:
     *     HTTP/1.1 200 OK
     *     {
     *       "message": "تم تسجيل الخروج"
     *     }
     *
     * @return JsonResponse JSON response with success message
     */
    public function logout(): JsonResponse
    {
        // Logout user through service (invalidates token)
        $this->authService->logout();

        return response()->json(['message' => 'تم تسجيل الخروج']);
    }

    /**
     * Refresh JWT token
     *
     * This endpoint refreshes the current JWT token and returns a new one.
     *
     * @api {post} /api/auth/refresh Refresh Token
     * @apiName RefreshToken
     * @apiGroup Authentication
     * @apiVersion 1.0.0
     * @apiHeader {String} Authorization Bearer JWT token
     *
     * @apiSuccess {String} token New JWT access token
     * @apiSuccessExample {json} Success Response:
     *     HTTP/1.1 200 OK
     *     {
     *       "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
     *     }
     *
     * @apiError {String} message Error message
     * @apiErrorExample {json} Error Response:
     *     HTTP/1.1 401 Unauthorized
     *     {
     *       "message": "الرمز المميز غير صالح"
     *     }
     *
     * @return JsonResponse JSON response with new token or error message
     */
    public function refresh(): JsonResponse
    {
        // Attempt to refresh token through service
        $result = $this->authService->refresh();

        // Check if refresh failed
        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 401);
        }

        // Return success response with new token
        return response()->json(['token' => $result['token']]);
    }

    /**
     * Get current authenticated user information
     *
     * This endpoint returns information about the currently authenticated user.
     *
     * @api {get} /api/auth/me Get User Info
     * @apiName GetUserInfo
     * @apiGroup Authentication
     * @apiVersion 1.0.0
     * @apiHeader {String} Authorization Bearer JWT token
     *
     * @apiSuccess {Number} UserID User's unique identifier
     * @apiSuccess {String} FullName User's full name
     * @apiSuccess {String} UserName User's username (nullable)
     * @apiSuccess {String} Email User's email address (nullable)
     * @apiSuccess {Number} GroupID User's group/role identifier (nullable)
     *
     * @apiSuccessExample {json} Success Response:
     *     HTTP/1.1 200 OK
     *     {
     *       "UserID": 1,
     *       "FullName": "أحمد محمد",
     *       "UserName": "ahmed",
     *       "Email": "ahmed@example.com",
     *       "GroupID": 2
     *     }
     *
     * @apiError {String} message Error message
     * @apiErrorExample {json} Error Response:
     *     HTTP/1.1 401 Unauthorized
     *     {
     *       "message": "غير مصرح"
     *     }
     *
     * @return JsonResponse JSON response with user information
     */
    public function me(): JsonResponse
    {
        // Get current authenticated user from service
        $user = $this->authService->getCurrentUser();

        // Return user information
        return response()->json([
            'UserID'   => $user->UserID,
            'FullName' => $user->FullName,
            'UserName' => $user->UserName ?? null,
            'Email'    => $user->Email ?? null,
            'GroupID'  => $user->GroupID ?? null,
        ]);
    }

    /**
     * Get JWT token for authenticated user
     *
     * @return JsonResponse
     */
    public function getToken(): JsonResponse
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح'
            ], 401);
        }

        return response()->json([
            'success' => true,
            'user' => [
                'UserID' => $user->UserID,
                'FullName' => $user->FullName,
                'UserName' => $user->UserName ?? null,
            ]
        ]);
    }
}