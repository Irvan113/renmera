<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserController extends Controller
{
    public function index(): Response
    {
        $admins = User::latest()->get();

        return Inertia::render('Admin/Admins/Index', [
            'admins' => $admins,
            'max_admins' => AdminRequest::MAX_ADMINS,
        ]);
    }

    /**
     * SRS 6.1-c-3: akun yang dibuat Superadmin selalu berrole admin.
     */
    public function store(AdminRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
        ]);

        return back()->with('success', "Akun admin '{$validated['username']}' berhasil dibuat.");
    }

    public function update(AdminRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        // Role akun tidak dapat diubah menjadi superadmin melalui fitur ini.
        $user->update($updateData);

        return back()->with('success', "Akun admin '{$user->username}' berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        // SRS 6.1-c-4: akun Superadmin tidak dapat dihapus melalui fitur ini.
        if ($user->role === 'superadmin') {
            return back()->with('error', 'Akun Superadmin tidak dapat dihapus melalui fitur kelola admin.');
        }

        $username = $user->username;
        $user->delete();

        return back()->with('success', "Akun admin '{$username}' berhasil dihapus.");
    }
}
