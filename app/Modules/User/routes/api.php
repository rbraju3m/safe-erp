<?php

Route::group(['module' => 'User', 'middleware' => ['api'], 'namespace' => 'App\Modules\User\Controllers'], function() {

    // No API routes. User routes live in web.php behind ['web','auth'].

});
