<?php

use App\Http\Controllers\EvidenceFileController;
use App\Livewire\PublicQuestionnaire;
use Illuminate\Support\Facades\Route;

// The app lives in the panels; the bare address and the usual sign-in address lead there.
Route::redirect('/', '/app/login');
Route::redirect('/login', '/app/login')->name('login');

Route::view('/q/thank-you', 'questionnaire-thank-you')->name('questionnaire.thank-you');
Route::get('/q/{uniqueId}', PublicQuestionnaire::class)->name('questionnaire.public');

Route::middleware(['auth'])->group(function () {
    Route::get('/evidence/{path}', [EvidenceFileController::class, 'serve'])
        ->where('path', '.*')
        ->name('evidence.serve');
});
