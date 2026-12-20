<?php

Route::prefix('admin-account')->name('admin.account.')->group(function () {

    Route::get('index', 'AccountController@index')->name('index');
    Route::get('statement/{id}', 'AccountController@statement')->name('statement');

    // Writes: Admin only; status changes are POST (CSRF-protected). Accounts are never hard-deleted:
    // transactions point at them.
    Route::middleware('admin')->group(function () {
        Route::get('create', 'AccountController@create')->name('create');
        Route::post('store', 'AccountController@store')->name('store');
        Route::get('edit/{id}', 'AccountController@edit')->name('edit');
        Route::patch('update/{id}', 'AccountController@update')->name('update');
        Route::post('destroy/{id}', 'AccountController@destroy')->name('destroy');
        Route::post('rollback/{id}', 'AccountController@rollback')->name('rollback');
    });

});
