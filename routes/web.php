<?php

use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Halaman Utama
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {
    return view('auth.login');
})->name('login');


Route::get('/register', function () {
    return view('auth.register');
})->name('register');


Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');


Route::get('/email-sent', function () {
    return view('auth.email-sent');
})->name('password.email-sent');


Route::get('/reset-password', function () {
    return view('auth.reset-password');
})->name('password.reset');


/*
|--------------------------------------------------------------------------
| Dashboard Inovator
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {
    return view('dashboard.index');
})->name('dashboard');


/*
|--------------------------------------------------------------------------
| Upload Dokumen
|--------------------------------------------------------------------------
*/

Route::get('/upload-dokumen', function () {
    return view('upload.index');
})->name('upload.dokumen');