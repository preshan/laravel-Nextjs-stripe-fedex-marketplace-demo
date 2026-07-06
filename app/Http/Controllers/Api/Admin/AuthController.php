<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminLoginRequest;

class AuthController extends Controller
{
    public function login(AdminLoginRequest $request)
    {
        $data = $request->validated();

        $adminEmail = config('services.admin.email', 'admin@marketplace.demo');
        $adminPassword = config('services.admin.password', 'password');

        if ($data['email'] !== $adminEmail || $data['password'] !== $adminPassword) {
            return response()->json(['message' => 'Invalid credentials'], 422);
        }

        return response()->json([
            'data' => [
                'token' => config('services.admin.token', 'demo-admin-token'),
                'admin' => [
                    'email' => $adminEmail,
                    'name' => 'Demo Admin',
                ],
            ],
        ]);
    }
}
