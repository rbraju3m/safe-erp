<?php

use Illuminate\Support\Facades\Route;

Route::prefix('admin-investment')->name('admin.investment.')->group(function () {

    Route::get('index', 'InvestmentController@index')->name('index');
    Route::get('inactive', 'InvestmentController@inactivelist')->name('inactive');

    // Writes: Admin only. Status changes and deletes are POST (CSRF-protected).
    Route::middleware('admin')->group(function () {
        Route::get('create', 'InvestmentController@create')->name('create');
        Route::post('store', 'InvestmentController@store')->name('store');
        Route::get('edit/{id}', 'InvestmentController@edit')->name('edit');
        Route::patch('update/{id}', 'InvestmentController@update')->name('update');

        Route::post('destroy/{id}', 'InvestmentController@destroy')->name('destroy');
        Route::post('rollback/{id}', 'InvestmentController@rollback')->name('rollback');
        Route::post('delete/{id}', 'InvestmentController@delete')->name('delete');
    });

});
