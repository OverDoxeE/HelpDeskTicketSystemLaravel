<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->mergeIfMissing(['login' => $request->input('email')]);
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $field = str_contains($data['login'], '@') ? 'email' : 'username';
        if (! Auth::attempt([$field => $data['login'], 'password' => $data['password']])) {
            return back()
                ->withErrors(['login' => 'Nieprawidłowy login, adres e-mail lub hasło.'])
                ->onlyInput('login');
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => User::usernameRules(),
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'USER',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Wybierz hasło inne niż aktualne.']);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        $request->session()->regenerate();

        return redirect()->route('account')->with('status', 'Hasło zostało zmienione.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Wylogowano pomyślnie.');
    }

    public function dashboard()
    {
        $user = Auth::user();

        if ($user->role === 'USER') {
            return redirect()->route('tickets.mine');
        }

        if ($user->role === 'TECHNICIAN') {
            return redirect()->route('tickets.index');
        }

        if ($user->role === 'ADMIN') {
            return redirect()->route('users.index');
        }

        abort(403);
    }
}
