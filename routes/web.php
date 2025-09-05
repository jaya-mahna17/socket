<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\ChatController;
use App\Models\Chat;
use App\Models\Message;

Route::get('/', function () {
    return view('welcome');
});
Route::middleware('auth')->group(function() {
    Route::get('/chat', [ChatController::class, 'index']);
    Route::get('/chat/messages/{chatId}', [ChatController::class, 'getMessages']);
    Route::post('/chat/start', [ChatController::class, 'startChat']);
    Route::post('/chat/messages', [ChatController::class, 'storeMessage']);
});



Route::get('/register', function() {
    return view('auth.register');
})->name('register');

// Simple login route for testing
Route::get('/login', function() {
    return view('auth.login'); // create a login view
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->only('email', 'password');
    $user = User::where('email', $credentials['email'])->first();

    if ($user && Hash::check($credentials['password'], $user->password)) {
        auth()->login($user);
        return redirect('/chat');
    }

    return back()->withErrors(['email' => 'Invalid credentials']);
});



Route::post('/register', function(Request $request) {
    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password)
    ]);
    auth()->login($user);
    return redirect('/chat');
});





Route::post('/logout', function() {
    auth()->logout();
    return redirect('/login');
});