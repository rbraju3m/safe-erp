<?php

Route::prefix('admin-gallery')->name('admin.gallery.')->group(function () {
    Route::get('folders', 'GalleryController@folderList')->name('folders');

    Route::get('create', 'GalleryController@create')->name('create');
    Route::post('store', 'GalleryController@store')->name('store');
    Route::get('index/{folder}', 'GalleryController@index')->name('index');

    Route::get('edit/{id}', 'GalleryController@edit')->name('edit');
    Route::patch('update/{id}', 'GalleryController@update')->name('update');

    // Changes to data are POST (with the CSRF token). Make inactive / restore: the person
    // who added the image or an Admin (checked in the controller). Permanent delete: Admin only.
    Route::post('destroy/{id}', 'GalleryController@destroy')->name('destroy');
    Route::get('inactive', 'GalleryController@inactivelist')->name('inactive');
    Route::post('rollback/{id}', 'GalleryController@rollback')->name('rollback');
    Route::post('delete/{id}', 'GalleryController@delete')->middleware('admin')->name('delete');

});
