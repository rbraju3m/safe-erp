<?php

Route::group(['module' => 'Bank', 'middleware' => ['api'], 'namespace' => 'App\Modules\Bank\Controllers'], function() {

    // No API routes. Bank routes live in web.php behind ['web','auth'].

});
