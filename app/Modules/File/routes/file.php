<?php

	Route::get('admin-file-create', [
	    'as' => 'admin.file.create',
	    'uses' => 'FileController@create'
	]);

	Route::post('admin-file-store',[
		'as' => 'admin.file.store',
		'uses' => 'FileController@store'
	]);

	Route::get('admin-file-index',[
		'as' => 'admin.file.index',
		'uses' => 'FileController@index'
	]);

	Route::get('admin-file-edit/{id}',[
		'as' => 'admin.file.edit',
		'uses' => 'FileController@edit'
	]);

	Route::PATCH('admin-file-update/{id}',[
		'as' => 'admin.file.update',
		'uses' => 'FileController@update'
	]);

	Route::post('admin-file-destroy/{id}',[
		'as' => 'admin.file.destroy',
		'uses' => 'FileController@destroy'
	]);

	Route::get('admin-file-inactive',[
		'as' => 'admin.file.inactive',
		'uses' => 'FileController@inactivelist'
	]);

	Route::post('admin-file-rollback/{id}',[
		'as' => 'admin.file.rollback',
		'uses' => 'FileController@rollback'
	]);

	// Make inactive / restore change data, so they are POST (with the CSRF token); the
	// controller lets only the person who added the file, or an Admin, do them.
	// Permanent delete is Admin only.
	Route::post('admin-file-delete/{id}',[
		'as' => 'admin.file.delete',
		'uses' => 'FileController@delete'
	])->middleware('admin');
