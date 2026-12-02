<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Owner: who can open the admin panel. New in this version (the old app
 * needed the database editor for this). Same as: php artisan hennabox:admin
 */
class StaffController extends Controller
{
    public function index(): View
    {
        return view('admin.staff', [
            'admins' => Admin::query()->with(['user', 'store'])->get()->sortBy(fn (Admin $a) => [$a->store_id !== null, $a->user->email]),
            'stores' => Store::query()->where('archived', false)->orderBy('sort')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email'))), 'store' => $request->input('store') ?: null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'store' => ['nullable', Rule::exists('stores', 'id')->where('archived', false)],
        ], [
            'name.required' => 'Enter their name.',
            'email.*' => 'Enter a valid email address.',
            'password.min' => 'Password must be at least 8 characters.',
            'store.*' => 'Choose a store.',
        ]);

        $user = User::query()->firstWhere('email', $data['email']);
        if (! $user && empty($data['password'])) {
            return back()->withInput()->with('error', 'Set a password for this new login (at least 8 characters).');
        }

        DB::transaction(function () use (&$user, $data) {
            $user ??= new User(['email' => $data['email']]);
            $user->name = $data['name'];
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();
            Admin::query()->updateOrCreate(['user_id' => $user->id], ['store_id' => $data['store']]);
        });

        $where = $data['store'] ? Store::find($data['store'])->name : 'all stores (owner)';

        return redirect()->route('admin.staff')->with('status', "{$data['email']} can now use the admin panel for {$where}.");
    }

    public function destroy(Request $request, Admin $admin): RedirectResponse
    {
        if ($admin->user_id === $request->user()->id) {
            return back()->with('error', 'You cannot remove your own access.');
        }
        if ($admin->isOwner() && Admin::query()->whereNull('store_id')->count() <= 1) {
            return back()->with('error', 'There must be at least one owner.');
        }
        $email = $admin->user->email;
        $admin->delete();

        return redirect()->route('admin.staff')->with('status', "{$email} can no longer use the admin panel.");
    }

    /** Owner picks which store the admin pages show ("all" or a store). */
    public function pickStore(Request $request): RedirectResponse
    {
        $pick = (string) $request->input('store', 'all');
        if ($pick !== 'all' && ! Store::query()->whereKey($pick)->where('archived', false)->exists()) {
            $pick = 'all';
        }
        $request->session()->put(\App\Support\AdminScope::SESSION_KEY, $pick);

        return back();
    }
}
