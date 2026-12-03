<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'home'])->name('home');
Route::get('/about', [PortfolioController::class, 'about'])->name('about');
Route::get('/skills', [PortfolioController::class, 'skills'])->name('skills');
Route::get('/services', [PortfolioController::class, 'services'])->name('services');
Route::get('/services/{slug}', [PortfolioController::class, 'serviceShow'])->name('services.show');
Route::get('/projects', [PortfolioController::class, 'projects'])->name('projects');
Route::get('/projects/{slug}', [PortfolioController::class, 'projectShow'])->name('projects.show');
Route::get('/blog', [PortfolioController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [PortfolioController::class, 'blogShow'])->name('blog.show');
Route::get('/stack/{slug}', [PortfolioController::class, 'stackShow'])->name('stack.show');
Route::get('/education', [PortfolioController::class, 'education'])->name('education');
Route::get('/contact', [PortfolioController::class, 'contact'])->name('contact');
Route::get('/sitemap.xml', [PortfolioController::class, 'sitemap'])->name('sitemap');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');
