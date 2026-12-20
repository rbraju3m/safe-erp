<?php

Route::prefix('admin-bank')->name('admin.bank.')->group(function () {

    Route::get('index', 'BankController@index')->name('index');
    Route::get('inactive', 'BankController@inactivelist')->name('inactive');

    // Writes: Admin only. Status changes and deletes are POST so a link, prefetch or
    // crawler can't trigger them, and they carry the CSRF token.
    Route::middleware('admin')->group(function () {
        Route::get('create', 'BankController@create')->name('create');
        Route::post('store', 'BankController@store')->name('store');
        Route::get('bulk', 'BankController@bulkCreate')->name('bulk');
        Route::post('bulk', 'BankController@bulkStore')->name('bulk.store');
        Route::get('edit/{id}', 'BankController@edit')->name('edit');
        Route::patch('update/{id}', 'BankController@update')->name('update');

        Route::post('destroy/{id}', 'BankController@destroy')->name('destroy');
        Route::post('rollback/{id}', 'BankController@rollback')->name('rollback');
        Route::post('delete/{id}', 'BankController@delete')->name('delete');
    });

});
