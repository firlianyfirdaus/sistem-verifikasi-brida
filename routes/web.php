<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});


// LOGIN
Route::get('/login', function () {
    return view('auth.login');
})->name('login');


// REGISTER
Route::get('/register', function () {
    return view('auth.register');
})->name('register');


// FORGOT PASSWORD
Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

// EMAIL SENT
Route::get('/email-sent', function () {
    return view('auth.email-sent');
})->name('password.email-sent');

// RESET PASSWORD 
Route::get('/reset-password', function () {
    return view('auth.reset-password');
})->name('password.reset');

// DASHBOARD
Route::get('/dashboard', function () {
    return view('dashboard.index');
})->name('dashboard');

