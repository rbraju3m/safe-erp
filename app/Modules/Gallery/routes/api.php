<?php

Route::group(['module' => 'Gallery', 'middleware' => ['api'], 'namespace' => 'App\Modules\Gallery\Controllers'], function() {

    // No API routes. Gallery routes live in web.php behind ['web','auth'].

});
