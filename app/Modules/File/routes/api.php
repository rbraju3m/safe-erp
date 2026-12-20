<?php

Route::group(['module' => 'File', 'middleware' => ['api'], 'namespace' => 'App\Modules\File\Controllers'], function() {

    // No API routes. File routes live in web.php behind ['web','auth'].

});
