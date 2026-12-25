<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\DiscordController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\TeamInvitationController;


Route::middleware('web')->prefix('auth')->group(function () {

    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');


    Route::get('discord', [DiscordController::class, 'redirectToDiscord']);
    Route::get('discord/callback', [DiscordController::class, 'handleDiscordCallback']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => UserResource::make($request->user()));

    Route::post('/teams', [TeamController::class, 'store']);
    Route::get('/teams/{team}', [TeamController::class, 'show']);
    Route::post('/teams/{team}/invitations', [TeamInvitationController::class, 'store']);
    
    Route::get('/invitations', [InvitationController::class, 'index']);
    Route::post('/invitations/{invitation}/accept', [InvitationController::class, 'accept']);
    Route::post('/invitations/{invitation}/decline', [InvitationController::class, 'decline']);
});