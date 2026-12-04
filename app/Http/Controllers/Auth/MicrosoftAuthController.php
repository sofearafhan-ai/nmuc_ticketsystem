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

            $allowedDomains = ['@nmuc.edu.my', '@student.nmuc.edu.my'];
            $isAllowed = false;

            foreach ($allowedDomains as $domain) {
                if (str_ends_with($email, $domain)) {
                    $isAllowed = true;
                    break;
                }
            }

            if (!$isAllowed) {
                return redirect()->route('login')->with('error', 'Access denied. Please use an official @nmuc.edu.my or @student.nmuc.edu.my email address.');
            }

            $email    = strtolower(trim($microsoftUser->getEmail()));
            $nmucId   = \Illuminate\Support\Str::before($email, '@');
            $fullName = $microsoftUser->getName() ?: $nmucId;

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'nmuc_id'     => $nmucId,
                    'full_name'   => $fullName,
                    'password'    => bcrypt(\Illuminate\Support\Str::random(24)),
                    'role'        => 'Authentication User',
                    'user_status' => 'Active',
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