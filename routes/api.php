<?php

use App\Domains\Contact\ManageContact\Api\Controllers\ContactController;
use App\Domains\Contact\ManageContact\Api\Controllers\ContactFavoriteController;
use App\Domains\Contact\ManageContact\Api\Controllers\ContactNoteController;
use App\Domains\Settings\ManageUsers\Api\Controllers\UserController;
use App\Domains\Vault\ManageVault\Api\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the bootstrap/app.php file and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    // users
    Route::get('user', [UserController::class, 'user']);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // vaults
    Route::apiResource('vaults', VaultController::class);

    // contacts
    Route::middleware('can:vault-viewer,vault')->group(function () {
        // contact statistics
        Route::get('vaults/{vault}/contacts/stats', [ContactController::class, 'stats'])
            ->name('vaults.contacts.stats');

        // favorite contacts list
        Route::get('vaults/{vault}/contacts/favorites', [ContactController::class, 'favorites'])
            ->name('vaults.contacts.favorites');

        // contacts list and detail
        Route::apiResource('vaults.contacts', ContactController::class)
            ->only('index', 'show')
            ->middlewareFor('show', 'can:contact-owner,vault,contact');

        Route::middleware('can:contact-owner,vault,contact')->group(function () {

            // favorite contacts management
            Route::apiSingleton('vaults.contacts.favorite', ContactFavoriteController::class)
                ->only('store', 'update', 'destroy')
                ->creatable()
                ->destroyable();

            // contact notes management
            Route::apiSingleton('vaults.contacts.note', ContactNoteController::class)
                ->only('update');
        });
    });
});
