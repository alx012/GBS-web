<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * 用戶註冊
     */
    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
            ]);

            // 創建新用戶
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            // 自動登入
            Auth::login($user);

            return redirect()->route('home')->with('success', 'registrationSuccessful');
        } catch (ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->validator)
                ->withInput($request->only(['name', 'email']));
        }
    }

    /**
     * 用戶登入
     */
    public function login(Request $request)
    {
        try {
            $credentials = $request->validate([
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            if (Auth::attempt($credentials, $request->boolean('remember'))) {
                $request->session()->regenerate();

                return redirect()->intended(route('home'))->with('success', 'loginSuccessful');
            }

            return $this->redirectWithError('loginFailed', $request);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->validator)
                ->withInput($request->only('email'));
        } catch (\Exception $e) {
            return $this->redirectWithError('loginFailed', $request);
        }
    }

    /**
     * 重定向並帶錯誤訊息的輔助方法
     */
    private function redirectWithError($errorKey, Request $request)
    {
        return redirect()->back()
            ->withErrors(['login' => $errorKey])
            ->withInput($request->only('email'));
    }

    /**
     * 用戶登出
     */
    public function logout(Request $request)
    {
        try {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => '登出成功',
            ]);
        } catch (\Exception $e) {
            \Log::error('用戶登出時發生錯誤: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => '登出時發生系統錯誤',
            ], 500);
        }
    }

    /**
     * 獲取當前用戶資訊
     */
    public function profile()
    {
        try {
            $user = Auth::user();

            if (! $user) {
                return response()->json([
                    'message' => '用戶未登入',
                ], 401);
            }

            return response()->json([
                'user' => $user->only(['id', 'name', 'email']),
            ]);
        } catch (\Exception $e) {
            \Log::error('獲取用戶資訊時發生錯誤: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => '獲取用戶資訊時發生系統錯誤',
            ], 500);
        }
    }
}
