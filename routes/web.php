<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/home', function () {
        return view('home');
    })->name('home');
});

Route::get('set-locale', function(Request $request) {
    $locale = $request->input('locale');
    if (!in_array($locale, config('app.locales'))) {
        abort(400, __('Invalid language selection.'));
    }    
    session(['locale' => $locale]);

    return redirect()->back();
})->name('set-locale'); 





