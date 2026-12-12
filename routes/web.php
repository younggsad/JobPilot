<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')
        ->name('dashboard');

    Route::livewire('companies', 'pages::companies.index')
        ->name('companies.index');

    Route::livewire('companies/create', 'pages::companies.create')
        ->name('companies.create');

    Route::livewire('companies/{company}', 'pages::companies.show')
        ->name('companies.show');

    Route::livewire('companies/{company}/edit', 'pages::companies.edit')
        ->name('companies.edit');
});

require __DIR__.'/settings.php';
