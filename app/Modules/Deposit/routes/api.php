<?php

Route::group(['module' => 'Deposit', 'middleware' => ['api'], 'namespace' => 'App\Modules\Deposit\Controllers'], function() {

    // No API routes. Deposit routes live in deposit.php behind ['web','auth'].

});
