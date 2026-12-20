<?php

use Illuminate\Support\Facades\Route;

Route::prefix('admin-expense')->name('admin.expense.')->group(function () {

    Route::get('index', 'ExpenseController@index')->name('index');
    Route::get('inactive', 'ExpenseController@inactivelist')->name('inactive');

    // Writes: Admin only. Status changes and deletes are POST (CSRF-protected).
    Route::middleware('admin')->group(function () {
        Route::get('create', 'ExpenseController@create')->name('create');
        Route::post('store', 'ExpenseController@store')->name('store');
        Route::get('edit/{id}', 'ExpenseController@edit')->name('edit');
        Route::patch('update/{id}', 'ExpenseController@update')->name('update');

        Route::post('destroy/{id}', 'ExpenseController@destroy')->name('destroy');
        Route::post('rollback/{id}', 'ExpenseController@rollback')->name('rollback');
        Route::post('delete/{id}', 'ExpenseController@delete')->name('delete');
    });

});
