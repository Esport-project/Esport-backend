<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class DiscordController extends Controller
{

    public function redirectToDiscord(): RedirectResponse
    {
        return Socialite::driver('discord')->redirect();
    }


    public function handleDiscordCallback(Request $request): RedirectResponse
    {
        $frontend = rtrim(config('app.frontend_url'), '/');

        try {
            $discordUser = Socialite::driver('discord')->user();
        } catch (Throwable $e) {
            Log::warning('Discord login failed', ['message' => $e->getMessage()]);

            return redirect("{$frontend}/logowanie?error=discord");
        }

        $discordId = (string) $discordUser->getId();
        $email = $discordUser->getEmail();
        $emailVerified = (bool) ($discordUser->user['verified'] ?? false);

        $user = User::where('discord_id', $discordId)->first();

        if (! $user) {
            if (! $email) {
                return redirect("{$frontend}/logowanie?error=discord");
            }

            $user = User::where('email', $email)->first();

            if ($user && ! $emailVerified) {
                return redirect("{$frontend}/logowanie?error=discord");
            }
        }

        if ($user) {
            $user->update([
                'discord_id' => $discordId,
                'avatar' => $discordUser->getAvatar(),
            ]);
        } else {
            $user = User::create([
                'name' => $discordUser->getName() ?? $discordUser->getNickname() ?? 'Discord user',
                'email' => $email,
                'discord_id' => $discordId,
                'avatar' => $discordUser->getAvatar(),
                'password' => Str::random(32),
            ]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect("{$frontend}/auth/callback");
    }
}