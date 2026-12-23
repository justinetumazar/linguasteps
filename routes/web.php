<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/lessons/{key}', LessonController::class)->name('lesson');
Route::get('/lessons/{key}/quiz', QuizController::class)->name('quiz');
Route::get('/review', ReviewController::class)->name('review');
