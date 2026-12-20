<?php

Route::prefix('admin-account')->name('admin.account.')->group(function () {

    Route::get('index', 'AccountController@index')->name('index');
    Route::get('statement/{id}', 'AccountController@statement')->name('statement');
    Route::get('reconcile/{id}', 'ReconcileController@show')->name('reconcile');

    // Writes: Admin only; status changes are POST (CSRF-protected). Accounts are never hard-deleted:
    // transactions point at them.
    Route::middleware('admin')->group(function () {
        Route::get('create', 'AccountController@create')->name('create');
        Route::post('store', 'AccountController@store')->name('store');
        Route::get('edit/{id}', 'AccountController@edit')->name('edit');
        Route::patch('update/{id}', 'AccountController@update')->name('update');
        Route::post('destroy/{id}', 'AccountController@destroy')->name('destroy');
        Route::post('rollback/{id}', 'AccountController@rollback')->name('rollback');

        // Reconciliation: statement balances and linking old records to an account.
        Route::post('reconcile/{id}', 'ReconcileController@store')->name('reconcile.store');
        Route::post('reconcile/{id}/delete/{checkId}', 'ReconcileController@destroy')->name('reconcile.destroy');
        Route::post('reconcile/{id}/link', 'ReconcileController@link')->name('reconcile.link');
    });

});
