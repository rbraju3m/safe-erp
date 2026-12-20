<?php

Route::prefix('admin-member')->name('admin.member.')->group(function () {

    Route::get('index', 'UserController@index')->name('index');
    Route::get('inactive', 'UserController@inactivelist')->name('inactive');
    Route::get('exits', 'UserController@exits')->name('exits');
    Route::get('show/{id}', 'UserController@show')->name('show');
    Route::get('show-deposit', 'UserController@showDeposit')->name('show_deposit');
    Route::get('deposit-details/{id}', 'UserController@depositDetails')->name('deposit_details');
    Route::get('specificData', 'UserController@specificData')->name('specificData');

    // A member may edit their own profile; the controller allows Admin or the member themself.
    Route::get('edit/{id}', 'UserController@edit')->name('edit');
    Route::patch('update/{id}', 'UserController@update')->name('update');

    Route::get('password-change-form', 'UserController@ChangeForm')->name('password.change.form');
    Route::post('password-change', 'UserController@change')->name('password.change');

    // Admin only. Status changes and deletes are POST (CSRF-protected).
    Route::middleware('admin')->group(function () {
        Route::get('create', 'UserController@create')->name('create');
        Route::post('store', 'UserController@store')->name('store');

        Route::post('destroy/{id}', 'UserController@destroy')->name('destroy');
        Route::post('rollback/{id}', 'UserController@rollback')->name('rollback');
        // GET shows the settlement and the confirm button; nothing is written.
        Route::get('delete/{id}', 'UserController@delete')->name('delete');
        Route::post('permanent-delete/{id}', 'UserController@permanentDelete')->name('permanentDelete');
    });

});
