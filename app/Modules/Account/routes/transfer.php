<?php

Route::prefix('admin-transfer')->name('admin.transfer.')->group(function () {

    Route::get('index', 'TransferController@index')->name('index');
    Route::get('inactive', 'TransferController@inactivelist')->name('inactive');

    // Writes: Admin only; status changes and deletes are POST (CSRF-protected).
    Route::middleware('admin')->group(function () {
        Route::get('create', 'TransferController@create')->name('create');
        Route::post('store', 'TransferController@store')->name('store');
        Route::get('edit/{id}', 'TransferController@edit')->name('edit');
        Route::patch('update/{id}', 'TransferController@update')->name('update');
        Route::post('destroy/{id}', 'TransferController@destroy')->name('destroy');
        Route::post('rollback/{id}', 'TransferController@rollback')->name('rollback');
        Route::post('delete/{id}', 'TransferController@delete')->name('delete');
    });

});
