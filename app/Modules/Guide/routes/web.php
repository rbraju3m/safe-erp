<?php

Route::group(['module' => 'Guide', 'middleware' => ['web', 'auth', 'admin'], 'namespace' => 'App\Modules\Guide\Controllers'], function() {

    // Admin user guide (read-only page).
    Route::get('admin-guide', 'GuideController@index')->name('admin.guide.index');

});
