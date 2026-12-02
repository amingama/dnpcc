<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Services\AuditService;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Favor prenxe username.',
            'password.required' => 'Favor prenxe password.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            if (!$user->is_active) {
                Auth::logout();
                AuditService::log('Tentativa Login Konta Inativa', 'User', $user->id, null, null, "Username: {$credentials['username']}");
                return back()->withErrors([
                    'username' => 'Ita-boot nia konta dezativadu ona. Favor kontaktu Administradór Sistema.',
                ])->withInput($request->only('username'));
            }

            // Update login stats
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            $request->session()->regenerate();
            AuditService::log('Login Susesu', 'User', $user->id, null, null, "Utilizador tama ba sistema");

            return redirect()->intended(route('dashboard'))
                ->with('success', "Benvindu mai SIKK, {$user->name}!");
        }

        AuditService::log('Login Falha', 'User', null, null, null, "Tentativa login falha ba username: {$credentials['username']}");

        return back()->withErrors([
            'username' => 'Username ka password ne\'ebé Ita hatama la loos.',
        ])->withInput($request->only('username'));
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditService::log('Logout', 'User', $user->id, null, null, "Utilizador sai husi sistema");
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'Ita-boot sai ona husi sistema.');
    }

    public function showProfile()
    {
        $user = Auth::user();
        return view('auth.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:50',
            'avatar' => 'nullable|image|max:2048',
        ], [
            'name.required' => 'Naran kompletu tenke prenxe.',
            'email.required' => 'Email tenke prenxe.',
            'email.unique' => 'Email ne\'e uza ona husi utilizador seluk.',
            'avatar.image' => 'Arkivu foto tenke ho formatu imajen (JPG/PNG).',
        ]);

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $validated['avatar'] = $path;
        }

        $old = $user->toArray();
        $user->update($validated);

        AuditService::log('Atualiza Perfil', 'User', $user->id, $old, $user->toArray(), "Atualiza perfil rasik");

        return back()->with('success', 'Perfil atualizadu ho susesu!');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Password atual tenke prenxe.',
            'password.required' => 'Password foun tenke prenxe.',
            'password.min' => 'Password foun tenke pelumenus karaktér 6.',
            'password.confirmed' => 'Konfirmasaun password foun la hanesan.',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password atual la loos.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        AuditService::log('Troka Password', 'User', $user->id, null, null, "Troka password rasik");

        return back()->with('success', 'Password foun salva ho susesu!');
    }
}
