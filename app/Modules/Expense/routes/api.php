<?php

Route::group(['module' => 'Expense', 'middleware' => ['api'], 'namespace' => 'App\Modules\Expense\Controllers'], function() {

    // No API routes. Expense routes live in web.php behind ['web','auth'].

});
