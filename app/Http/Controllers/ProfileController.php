<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'profile' => $user->customer ?? $user->technician,
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            $user->fill($request->only('name', 'email'));
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->save();

            if ($user->customer) {
                $user->customer->update(array_filter([
                    'name' => $request->name,
                    'phone' => $request->phone,
                    'email' => $request->email,
                ]) + ['address' => $request->address]);
            } elseif ($user->technician && $request->filled('phone')) {
                $user->technician->update(['phone' => $request->phone]);
            }
        });

        return back()->with('status', 'Profil berhasil diperbarui.');
    }
}
