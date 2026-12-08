<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ScanScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        return view('account', [
            'user' => $request->user(),
            'scanCount' => ScanScope::queryForActor($request)->count(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validateWithBag('login', [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $authenticated = Auth::attempt(
            ['email' => $validated['email'], 'password' => $validated['password']],
            $request->boolean('remember')
        );

        if (! $authenticated) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'], 'login')
                ->withInput($request->only('email', 'remember'));
        }

        $request->session()->regenerate();

        return redirect()
            ->route('account.index')
            ->with('status', 'Signed in as ' . $request->user()->name . '.');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', '')))]);

        $validated = $request->validateWithBag('register', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        if ($request->boolean('copy_guest_scans')) {
            ScanScope::claimGuestScansForUser($request, $user);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('account.index')
            ->with('status', 'Account created and signed in as ' . $user->name . '.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('account.index')
            ->with('status', 'Signed out. You are now browsing as Guest.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update([
            'name' => trim($validated['name']),
        ]);

        return redirect()
            ->route('account.index')
            ->with('status', 'Display name updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', [
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $imagePaths = $user->scans()->pluck('image_path')->all();

        Auth::logout();
        $user->delete();

        foreach ($imagePaths as $imagePath) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('account.index')
            ->with('status', 'Your account and stored scans have been deleted.');
    }
}
