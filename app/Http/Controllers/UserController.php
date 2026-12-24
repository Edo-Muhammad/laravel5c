<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->q, fn ($query, $q) => $query->whereAny(['name', 'email'], 'like', "%$q%"))
            ->when($request->role, fn ($query, $role) => $query->where('role', $role))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        User::create($this->validated($request));

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        if ($user->is($request->user()) && $data['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak bisa mencabut peran admin dari akun sendiri.');
        }
        if ($data['role'] !== $user->role && ($user->venues()->exists() || $user->bookings()->exists())) {
            return back()->with('error', 'Peran tidak bisa diubah karena pengguna ini punya venue atau booking.');
        }
        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }
        if ($user->venues()->exists() || $user->bookings()->exists()) {
            return back()->with('error', 'Pengguna ini punya venue atau booking, jadi tidak bisa dihapus.');
        }
        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'regex:/^[0-9+]{9,20}$/'],
            'role' => ['required', Rule::in(['customer', 'owner', 'admin'])],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ]);

        // Password kosong saat mengubah data berarti tetap memakai yang lama.
        return array_filter($data, fn ($value, $key) => $key !== 'password' || $value !== null, ARRAY_FILTER_USE_BOTH);
    }
}
