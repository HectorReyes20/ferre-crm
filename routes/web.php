<?php

use App\Http\Controllers\InvoicePdfController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::view('/', 'welcome')->name('home');

Route::get('storage/logos/{filename}', function (string $filename) {
    $path = 'logos/'.basename($filename);
    abort_unless(Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path);
})->where('filename', '.*')->name('company.logo');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    Route::livewire('products', 'pages::products.index')->name('products.index');

    Route::livewire('clients', 'pages::clients.index')->name('clients.index');

    Route::livewire('invoices', 'pages::invoices.index')->name('invoices.index');
    Route::livewire('invoices/create', 'pages::invoices.create')->name('invoices.create');
    Route::get('invoices/{invoice}/pdf', InvoicePdfController::class)->name('invoices.pdf');
    Route::livewire('invoices/{invoice}/edit', 'pages::invoices.edit')->name('invoices.edit');
    Route::livewire('invoices/{invoice}', 'pages::invoices.show')->name('invoices.show');
});

require __DIR__.'/settings.php';
