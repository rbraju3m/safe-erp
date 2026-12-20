<?php

Route::group(['prefix' => 'admin/deposit', 'as' => 'admin.deposit.'], function () {

    Route::get('index', 'DepositController@index')->name('index');
    Route::get('inactive', 'DepositController@inactivelist')->name('inactive');
    Route::get('in-total/{year}', 'DepositController@intotal')->name('intotal');

    // Writes: Admin only. Status changes and deletes are POST (CSRF-protected).
    Route::middleware('admin')->group(function () {
        Route::get('create', 'DepositController@create')->name('create');
        Route::post('store', 'DepositController@store')->name('store');
        Route::get('edit/{id}', 'DepositController@edit')->name('edit');
        Route::patch('update/{id}', 'DepositController@update')->name('update');

        Route::post('destroy/{id}', 'DepositController@destroy')->name('destroy');
        Route::post('rollback/{id}', 'DepositController@rollback')->name('rollback');
        Route::post('delete/{id}', 'DepositController@delete')->name('delete');
    });
});
