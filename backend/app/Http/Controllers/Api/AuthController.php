<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate(
            [
                'first_name' => ['required', 'string', 'max:255'],
                'last_name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'unique:users,email'],
                'phone' => ['required', 'unique:users,phone', 'string', 'regex:/^\+?[0-9]{10,15}$/',],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]
        );
        $role = Role::where('name', 'Customer')->firstOrFail();
        $roleId = $role->id;

        return DB::transaction(function() use ($request, $roleId){
            $user = User::create(
                [
                    'first_name' => $request->first_name,
                    'last_name' => $request->last_name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'password' => $request->password,
                    'role_id' => $roleId,
                ]
            );
            $token = $user->createToken('auth_token');
            return response()->json(
                [
                    'message' => 'User created successfully.',
                    'user' => [
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                    ],
                    'token' => $token->plainTextToken
                ],201
            );
        });
    }

    public function login(Request $request)
    {
        $request->validate(
            [
                'email' => ['required', 'email'],
                'password' => ['required', 'string']
            ]
        );
        $user = User::where('email', $request->email)->first();
        
        if(!$user || !Hash::check($request->password, $user->password))
            return response()->json(
        [
            'message' => 'Email or password is not correct',
        ], 401);
        
        $token = $user->createToken('auth_token');
        return response()->json(
            [
                'message' => 'Login successfully',
                'user' => [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role->name,
                ],
                'token' => $token->plainTextToken
            ], 200
        );
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'message' => 'User logged out.'
        ], 200);
    }
}
