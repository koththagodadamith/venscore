<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AuthController,WorkspaceController};
Route::middleware('guest')->group(function(){Route::get('/login',[AuthController::class,'create'])->name('login');Route::post('/login',[AuthController::class,'store'])->middleware('throttle:5,1')->name('login.store');});
Route::post('/logout',[AuthController::class,'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth','active'])->group(function(){
Route::get('/',[WorkspaceController::class,'dashboard'])->name('dashboard');
Route::get('/suppliers',[WorkspaceController::class,'suppliers'])->name('suppliers.index');Route::get('/suppliers/create',[WorkspaceController::class,'supplierCreate'])->name('suppliers.create');Route::post('/suppliers',[WorkspaceController::class,'supplierStore'])->name('suppliers.store');Route::get('/suppliers/{supplier}/edit',[WorkspaceController::class,'supplierEdit'])->name('suppliers.edit');Route::put('/suppliers/{supplier}',[WorkspaceController::class,'supplierUpdate'])->name('suppliers.update');
Route::get('/rounds',[WorkspaceController::class,'rounds'])->name('rounds.index');Route::get('/rounds/create',[WorkspaceController::class,'roundCreate'])->name('rounds.create');Route::post('/rounds',[WorkspaceController::class,'roundStore'])->name('rounds.store');Route::get('/rounds/{round}',[WorkspaceController::class,'roundShow'])->name('rounds.show');
Route::get('/rounds/{round}/offers/create',[WorkspaceController::class,'offerCreate'])->name('offers.create');Route::post('/rounds/{round}/offers',[WorkspaceController::class,'offerStore'])->name('offers.store');Route::get('/evidence/{evidence}',[WorkspaceController::class,'evidence'])->name('evidence.download');
Route::get('/rounds/{round}/profile',[WorkspaceController::class,'profile'])->name('profiles.show');Route::post('/rounds/{round}/profile',[WorkspaceController::class,'profileStore'])->name('profiles.store');Route::post('/profiles/{profile}/approve',[WorkspaceController::class,'profileApprove'])->name('profiles.approve');Route::post('/profiles/{profile}/return',[WorkspaceController::class,'profileReturn'])->name('profiles.return');
Route::post('/rounds/{round}/evaluate',[WorkspaceController::class,'evaluate'])->name('evaluations.store');Route::get('/evaluations/{evaluation}',[WorkspaceController::class,'evaluation'])->name('evaluations.show');Route::post('/evaluations/{evaluation}/decision',[WorkspaceController::class,'decision'])->name('decisions.store');Route::get('/evaluations/{evaluation}/report',[WorkspaceController::class,'report'])->name('reports.show');
Route::get('/admin/users',[WorkspaceController::class,'users'])->name('admin.users');Route::put('/admin/users/{user}',[WorkspaceController::class,'userUpdate'])->name('admin.users.update');
});
Route::get('/health',fn()=>response()->json(['status'=>'ok','app'=>'Venscora LK']))->name('health');
