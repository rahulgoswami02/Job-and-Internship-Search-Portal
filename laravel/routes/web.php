<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [JobController::class, 'home'])->name('home');
Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
Route::get('/company-reviews', [ReviewController::class, 'index'])->name('reviews');
Route::get('/salary-guide', [JobController::class, 'salaryGuide'])->name('salary-guide');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'store'])->name('register.store');
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/edit', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/resume', [ProfileController::class, 'resume'])->name('resume');
    Route::get('/account/{slug}', [AccountController::class, 'show'])->name('account.show');
    Route::post('/account/{slug}', [AccountController::class, 'show'])->name('account.update');

    Route::post('/jobs/{job}/save', [JobController::class, 'toggleSaved'])->name('jobs.save');
    Route::post('/jobs/{job}/hide', [JobController::class, 'toggleHidden'])->name('jobs.hide');
    Route::get('/jobs/{job}/skills', [JobController::class, 'skillCheck'])->name('jobs.skills');
    Route::get('/jobs/{job}/apply', [JobController::class, 'apply'])->name('jobs.apply');
    Route::post('/jobs/{job}/apply', [JobController::class, 'apply'])->name('jobs.apply.store');
    Route::get('/saved-jobs', [JobController::class, 'saved'])->name('saved-jobs');
    Route::get('/hidden-jobs', [JobController::class, 'hidden'])->name('hidden-jobs');

    Route::get('/company/jobs/create', [JobController::class, 'create'])->name('company.jobs.create');
    Route::post('/company/jobs', [JobController::class, 'store'])->name('company.jobs.store');
    Route::get('/company/jobs/{job}/edit', [JobController::class, 'edit'])->name('company.jobs.edit');
    Route::put('/company/jobs/{job}', [JobController::class, 'update'])->name('company.jobs.update');
    Route::delete('/company/jobs/{job}', [JobController::class, 'destroy'])->name('company.jobs.destroy');
    Route::post('/company/applications/{application}/status', [JobController::class, 'updateApplication'])->name('company.applications.status');

    Route::get('/jobs/{job}/message', [CommunicationController::class, 'start'])->name('messages.start');
    Route::post('/jobs/{job}/message', [CommunicationController::class, 'start'])->name('messages.start.store');
    Route::get('/messages', [CommunicationController::class, 'inbox'])->name('messages.index');
    Route::get('/messages/{conversation}', [CommunicationController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}', [CommunicationController::class, 'send'])->name('messages.send');
    Route::get('/notifications', [CommunicationController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/{notification}/read', [CommunicationController::class, 'markRead'])->name('notifications.read');
    Route::post('/company-reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::post('/company-reviews/{review}/vote', [ReviewController::class, 'vote'])->name('reviews.vote');
    Route::post('/companies/{company}/questions', [ReviewController::class, 'askQuestion'])->name('reviews.questions.store');
    Route::post('/company-questions/{question}/answers', [ReviewController::class, 'answerQuestion'])->name('reviews.answers.store');

    Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::delete('/admin/jobs/{job}', [AdminController::class, 'destroyJob'])->name('admin.jobs.destroy');
    Route::post('/admin/applications/{application}/status', [AdminController::class, 'updateApplication'])->name('admin.applications.status');
});
