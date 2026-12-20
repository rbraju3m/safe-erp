<?php

Route::group(['module' => 'Guide', 'middleware' => ['api'], 'namespace' => 'App\Modules\Guide\Controllers'], function() {

    // No API routes. The guide lives in web.php behind ['web','auth'].

});
