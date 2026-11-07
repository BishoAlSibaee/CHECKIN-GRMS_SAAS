<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Users;


Route::post('/login',[Users::class,'login'])->middleware('throttle:20,1');
Route::post('/logout',[Users::class,'logout'])->middleware('token:staff');
Route::post('/logoutAll',[Users::class,'logoutAll'])->middleware('token:staff');

Route::post('/loginProject',[Users::class,'loginProject'])->middleware('throttle:20,1');

Route::post('/addUser',[Users::class,'addUser'])->middleware('token:staff,Admin,Reception');

Route::post('/checkUser',[Users::class,'checkUser'])->middleware('token:staff');

Route::post('/modifyUser',[Users::class,'modifyUser'])->middleware('token:staff,Admin,Reception');

Route::post('/modifyUserFirebaseToken',[Users::class,'modifyUserFirebaseToken'])->middleware('token:staff');

Route::post('/modifyUserControl',[Users::class,'modifyUserControl'])->middleware('token:staff');

Route::post('/deleteUser',[Users::class,'deleteUser'])->middleware('token:staff,Admin,Reception');

Route::post('/updatePassword',[Users::class,'updatePassword'])->middleware('token:staff');

Route::get('/getAllUsers' ,[Users::class,'getAllUsers'])->middleware('token:staff,Admin,Reception');

Route::post('getUserById',[Users::class,'getUserById'])->middleware('token:staff');

Route::post('/getUserRooms',[Users::class,'getUserRooms'])->middleware('token:staff');


Route::post('/firebaseToken',[Users::class,'firebaseToken'])->middleware('token:staff');
