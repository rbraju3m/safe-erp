<?php

Route::group(['module' => 'Account', 'middleware' => ['web','auth'], 'namespace' => 'App\Modules\Account\Controllers'], function() {

    include 'account.php';
    include 'transfer.php';
    include 'report.php';

});
