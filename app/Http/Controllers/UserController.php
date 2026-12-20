<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('name')->get();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => User::usernameRules(),
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'role' => ['required', 'in:USER,TECHNICIAN,ADMIN'],
        ]);

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        return redirect()->route('users.show', $user)
            ->with('status', 'Użytkownik został dodany.');
    }

    public function show(User $user)
    {
        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => User::usernameRules($user),
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
            'role' => ['required', 'in:USER,TECHNICIAN,ADMIN'],
        ]);

        if ($user->role === 'ADMIN' && $data['role'] !== 'ADMIN' && User::where('role', 'ADMIN')->count() <= 1) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Nie można zmienić roli ostatniego administratora.');
        }

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            if ($user->wasChanged('role') && $user->role !== 'TECHNICIAN') {
                Ticket::where('assigned_to', $user->id)->update(['assigned_to' => null]);
            }
        });

        if ($user->id === $request->user()->id) {
            return redirect()->route('dashboard')->with('status', 'Twoje konto zostało zaktualizowane.');
        }

        return redirect()->route('users.show', $user)
            ->with('status', 'Użytkownik został zaktualizowany.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Nie można usunąć własnego konta administratora.');
        }

        if ($user->role === 'ADMIN' && User::where('role', 'ADMIN')->count() <= 1) {
            return back()->with('error', 'Nie można usunąć ostatniego administratora.');
        }

        if ($user->tickets()->exists()) {
            return back()->with('error', 'Nie można usunąć użytkownika, który ma zgłoszenia.');
        }

        if ($user->comments()->exists()) {
            return back()->with('error', 'Nie można usunąć użytkownika, który ma komentarze.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('status', 'Użytkownik został usunięty.');
    }
}
