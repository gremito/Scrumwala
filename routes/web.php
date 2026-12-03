<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\IssuesController;
use App\Http\Controllers\IssueStatusesController;
use App\Http\Controllers\ProjectsController;
use App\Http\Controllers\SprintsController;
use Illuminate\Support\Facades\Route;

// URLs and methods are the Laravel 5.1 contract: specs/001-platform-upgrade/contracts/http-routes.md

Route::get('/', function () {
	return redirect('auth/login');
});

Route::middleware('auth')->group(function () {
	/* Projects */
	Route::get('projects/{project}/plan', [ProjectsController::class, 'plan']);
	Route::resource('projects', ProjectsController::class);

	/* Issues */
	Route::get('issues/search', [IssuesController::class, 'search']);
	Route::post('issues/statuschange', [IssuesController::class, 'statuschange']);
	Route::post('issues/sprintchange', [IssuesController::class, 'sprintchange']);
	Route::post('issues/quickAdd', [IssuesController::class, 'quickAdd']);
	Route::post('issues/sortorder', [IssuesController::class, 'sortorder']);
	Route::resource('issues', IssuesController::class);
	Route::resource('issuestatuses', IssueStatusesController::class);

	/* Sprints */
	Route::post('sprints/add', [SprintsController::class, 'add']);
	Route::patch('sprints/activate', [SprintsController::class, 'activate']);
	Route::post('sprints/complete', [SprintsController::class, 'complete']);
	Route::resource('sprints', SprintsController::class);
});

/* Auth (formerly Route::controllers implicit routes) */
Route::middleware('guest')->group(function () {
	Route::get('auth/login', [AuthController::class, 'showLoginForm'])->name('login');
	Route::post('auth/login', [AuthController::class, 'login']);
	Route::get('auth/register', [AuthController::class, 'showRegistrationForm'])->name('register');
	Route::post('auth/register', [AuthController::class, 'register']);

	Route::get('password/email', [PasswordController::class, 'showLinkRequestForm'])->name('password.request');
	Route::post('password/email', [PasswordController::class, 'sendResetLinkEmail'])->name('password.email');
	Route::get('password/reset/{token}', [PasswordController::class, 'showResetForm'])->name('password.reset');
	Route::post('password/reset', [PasswordController::class, 'reset'])->name('password.update');
});
Route::get('auth/logout', [AuthController::class, 'logout'])->name('logout');
