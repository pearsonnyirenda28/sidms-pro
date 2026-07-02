<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\SessionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /**
     * Show login page
     */
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Handle login
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($validated, $request->boolean('remember'))) {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            // Update last login info
            $user->updateLastLogin($request->ip());

            // Log session
            SessionLog::create([
                'user_id' => $user->id,
                'session_id' => session()->getId(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'login_at' => now(),
                'status' => 'active',
            ]);

            activity('auth')
                ->causedBy($user)
                ->withProperties(['ip' => $request->ip()])
                ->log('User logged in');

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Handle logout
     */
    public function logout(Request $request)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if ($user) {
            try {
                $sessionId = session()->getId();
                $sessionLog = SessionLog::where('user_id', $user->id)
                    ->where('session_id', $sessionId)
                    ->first();
                if ($sessionLog) {
                    $sessionLog->update([
                        'logout_at' => now(),
                        'status' => 'closed',
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('Could not update session log on logout: ' . $e->getMessage());
            }

            activity('auth')
                ->causedBy($user)
                ->log('User logged out');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Show registration page
     */
    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle registration
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|alpha_dash|unique:users,username',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]+$/',
            ],
        ], [
            'email.unique' => 'This email is already registered.',
            'username.unique' => 'This username is already taken.',
            'password.regex' => 'Password must contain at least one uppercase letter, one digit, and one special character (@$!%*?&).',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        // Assign default role (if roles table exists)
        try {
            $user->assignRole('user');
        } catch (\Exception $e) {
            // Roles may not be set up yet – ignore
        }

        Auth::login($user);

        activity('auth')
            ->causedBy($user)
            ->log('User registered');

        return redirect()->route('dashboard');
    }

    /**
     * Show forgot password page
     */
    public function showForgotPassword(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    /**
     * Send password reset link
     */
    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $validated['email'])->first();
        $token = \Illuminate\Support\Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        // In production, send the reset email here
        return back()->with('status', 'Password reset link sent to your email.');
    }

    /**
     * Show OTP verification page (optional)
     */
    public function showVerifyOTP(): Response
    {
        return Inertia::render('Auth/VerifyOTP');
    }

    /**
     * Verify OTP (optional)
     */
    public function verifyOTP(Request $request)
    {
        // OTP implementation would go here
        return redirect()->route('dashboard');
    }
}