<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class MicrosoftAuthController extends Controller
{
    public function redirectToMicrosoft()
    {
        return Socialite::driver('microsoft')->redirect();
    }

    public function handleMicrosoftCallback()
    {
        try {
            $microsoftUser = Socialite::driver('microsoft')->user();
            $email = strtolower($microsoftUser->getEmail());

            if (!str_ends_with($email, '@nmuc.edu.my')) {
                return redirect()->route('login')->with('error', 'Access denied. Please use an official @nmuc.edu.my email address.');
            }

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'     => $microsoftUser->getName(),
                    'password' => bcrypt(Str::random(24)),
                    'role'     => 'Authentication User',
                ]
            );

            Auth::login($user);

            if ($user->role === 'Super Admin') {
                return redirect()->route('superadmin.dashboard');
            } elseif ($user->role === 'Admin') {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('messages.index');

        } catch (\Exception $e) {
            return redirect()->route('login')->with('error', 'Microsoft login failed: ' . $e->getMessage());
        }
    }
}