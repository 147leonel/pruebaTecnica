<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MfaController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\PasswordReset2FAController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::get('/oauth/google', [OAuthController::class, 'googleRedirect'])->name('oauth.google');
Route::get('/oauth/google/callback', [OAuthController::class, 'googleCallback'])->name('oauth.google.callback');

Route::get('/password/forgot', [PasswordReset2FAController::class, 'forgotForm'])->name('password.forgot');
Route::post('/password/forgot', [PasswordReset2FAController::class, 'forgotSubmit'])->name('password.forgot.post');

Route::get('/password/2fa', [PasswordReset2FAController::class, 'challengeForm'])->name('password.2fa');
Route::post('/password/2fa', [PasswordReset2FAController::class, 'challengeSubmit'])->name('password.2fa.post');

Route::get('/password/reset', [PasswordReset2FAController::class, 'resetForm'])->name('password.reset');
Route::post('/password/reset', [PasswordReset2FAController::class, 'resetSubmit'])->name('password.reset.post');
Route::get('/user/create', [UserController::class, 'showCreate'])->name('showCreate');
Route::post('/newUser', [UserController::class, 'create'])->name('newUser');
Route::middleware('jwt.web')->group(function () {
    Route::get('/', fn() => redirect('/home'));
    Route::get('/home', [HomeController::class, 'index'])->name('homeView');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/mfa/setup', [MfaController::class, 'setup'])->name('mfa.setup');
    Route::post('/mfa/verify-setup', [MfaController::class, 'verifySetup'])->name('mfa.verifySetup');
    Route::post('/mfa/disable', [MfaController::class, 'disable'])->name('mfa.disable');
    Route::get('/api/news', [NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{id}', [NewsController::class, 'show'])->name('news.show');
});
Route::get('/mfa/challenge', [MfaController::class, 'showChallenge'])->name('mfa.challenge');
Route::post('/mfa/challenge', [MfaController::class, 'challenge'])
    ->name('mfa.challenge.post')
    ->middleware('throttle:5,1');
