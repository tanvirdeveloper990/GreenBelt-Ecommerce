<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ProductReviewReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialLoginController extends Controller
{
    private const PROVIDERS = ['google', 'facebook'];

    public function redirect(Request $request, string $provider)
    {
        $reviewProduct = ProductReviewReturn::productId($request->query('review_product'));
        if (! $this->configured($provider)) {
            return redirect(ProductReviewReturn::authUrl('/login', $reviewProduct))->with('error', ucfirst($provider).' login is not set up yet. Please use email and password for now.');
        }

        $request->session()->put('social_review_product', $reviewProduct);
        $driver = Socialite::driver($provider);

        return $provider === 'facebook' ? $driver->scopes(['email'])->redirect() : $driver->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        $reviewProduct = $request->session()->pull('social_review_product');
        if (! $this->configured($provider)) {
            return redirect(ProductReviewReturn::authUrl('/login', $reviewProduct))->with('error', ucfirst($provider).' login is not set up yet.');
        }
        if ($request->filled('error')) {
            return redirect(ProductReviewReturn::authUrl('/login', $reviewProduct))->with('error', ucfirst($provider).' sign in was cancelled.');
        }

        try {
            $social = Socialite::driver($provider)->user();
        } catch (\Throwable $exception) {
            Log::warning('Social login failed', ['provider' => $provider, 'message' => $exception->getMessage()]);

            return redirect(ProductReviewReturn::authUrl('/login', $reviewProduct))->with('error', 'We could not sign you in with '.ucfirst($provider).'. Please try again.');
        }

        $email = $social->getEmail();
        if (! $email) {
            return redirect(ProductReviewReturn::authUrl('/login', $reviewProduct))->with('error', 'Your '.ucfirst($provider).' account did not share an email address. Please register with email instead.');
        }

        $column = $provider.'_id';
        $user = User::where($column, $social->getId())->first() ?? User::where('email', $email)->first();

        // Social sign in is for customers only; admins keep using the admin login.
        if ($user?->is_admin) {
            return redirect(ProductReviewReturn::authUrl('/login', $reviewProduct))->with('error', 'This email belongs to an admin account. Please sign in from the admin login page.');
        }

        $isNew = ! $user;
        if ($isNew) {
            $user = User::create([
                'name' => $social->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
            ]);
            $user->forceFill(['email_verified_at' => now()]);
        }
        $user->forceFill([
            $column => $social->getId(),
            'avatar' => $social->getAvatar() ?: $user->avatar,
            'last_ip_address' => $request->ip(),
        ])->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        $destination = $user->isCustomer() ? ProductReviewReturn::productUrl($reviewProduct) : null;

        return redirect($destination ?? '/my-account')->with('success', $isNew ? 'Your account is ready. Welcome, '.$user->name.'!' : 'Welcome back, '.$user->name.'!');
    }

    private function configured(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true)
            && filled(config("services.$provider.client_id"))
            && filled(config("services.$provider.client_secret"));
    }
}
