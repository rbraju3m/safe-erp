<?php

Route::group(['module' => 'Account', 'middleware' => ['api'], 'namespace' => 'App\Modules\Account\Controllers'], function() {

    // No API routes. Account routes live in web.php behind ['web','auth'].

});
