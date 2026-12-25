<?php

use App\Http\Controllers\TrackerController as Tracker;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::redirect('/', '/login');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth', ['register' => false])->name('login');
    Route::view('/register', 'auth', ['register' => true])->name('register');

    Route::post('/register', function (Request $request) {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $data['password'] = Hash::make($data['password']);
        Auth::login(User::create($data));
        $request->session()->regenerate();

        return redirect('/dashboard');
    })->middleware('throttle:10,1');

    Route::post('/login', function (Request $request) {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email or password is incorrect.'])->onlyInput('email', 'remember');
        }
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    })->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('status', 'You have been logged out.');
    });
    Route::get('/dashboard', [Tracker::class, 'dashboard'])->name('dashboard');
    Route::post('/timer', [Tracker::class, 'start']);
    Route::post('/timer/{id}/{action}', [Tracker::class, 'timer'])
        ->whereNumber('id')->whereIn('action', ['break', 'pause', 'resume', 'save']);
    Route::view('/profile', 'profile');
    Route::patch('/profile', function (Request $request) {
        $user = $request->user();
        $user->update($request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'contact' => 'nullable|string|max:30',
            'gender' => 'nullable|in:Female,Male,Non-binary,Other',
        ]));

        return redirect('/profile')->with('status', 'Profile saved.');
    });
    Route::patch('/profile/password', function (Request $request) {
        $data = $request->validate([
            'current_password' => 'required|string|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $request->user()->update(['password' => Hash::make($data['password'])]);
        $request->session()->regenerate();

        return redirect('/profile')->with('status', 'Password updated.');
    })->middleware('throttle:10,1');
    Route::post('/entries', [Tracker::class, 'manual']);
    Route::get('/entries/{id}/edit', [Tracker::class, 'edit'])->whereNumber('id');
    Route::patch('/entries/{id}', [Tracker::class, 'update'])->whereNumber('id');
    Route::delete('/entries/{id}', [Tracker::class, 'delete']);
    Route::get('/reports', [Tracker::class, 'reports']);
});
