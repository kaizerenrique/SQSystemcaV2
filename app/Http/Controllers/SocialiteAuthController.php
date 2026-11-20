<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialiteAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('facebook')->redirect();
    }

    public function callback()
    {
        $providerUser = Socialite::driver('facebook')->user();
        $email = $providerUser->getEmail();

        abort_unless($email, 422, 'Facebook no proporcionó un correo electrónico.');

        $user = User::where('email', $email)->first();
        
        //comprobar si el usuario está registrado
        if (!$user) {
            $user = User::create([
                'email' => $email,
                'name' => $providerUser->getName(),
                'password' => Hash::make(Str::random(64)),
            ])->assignRole('Usuario');
        }

        $user->authProviders()->updateOrCreate([
            'provider' => 'facebook',
        ], [
            'provider_id' => $providerUser->getId(),
            'avatar' => $providerUser->getAvatar() ?? '',
            'token' => $providerUser->token,
            'nickname' => $providerUser->getNickname() ?? $providerUser->getName() ?? '',
            'login_at' => now(),
        ]);

        Auth::login($user);

        return redirect('/dashboard');
        
    }
}
