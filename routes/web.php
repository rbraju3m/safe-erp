<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::get('/', function () {
//     return view('welcome');
// });

// Public sign-up is off: members are created by an Admin (Member > Add Member).
Auth::routes(['register' => false]);

Route::get('/admin-dashboard', 'HomeController@index')->name('admin-dashboard');
