<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Tenant\TenantFinanceController;
use App\Http\Controllers\Admin\TenantBankReviewController;
Route::middleware(['auth','verified','role:tenant'])->prefix('tenant')->name('tenant.finance.')->controller(TenantFinanceController::class)->group(function(){
 Route::get('/transactions','transactions')->name('transactions');
 Route::get('/revenue','revenue')->name('revenue');
 Route::get('/revenue/export/{format}','export')->whereIn('format',['xlsx','pdf'])->name('export');
 Route::get('/wallet','wallet')->name('wallet');
 Route::post('/wallet/bank','bank')->middleware('throttle:5,1')->name('bank');
 Route::post('/wallet/withdraw','withdraw')->middleware('throttle:5,1')->name('withdraw');
});
Route::middleware(['auth','verified','role:admin'])->prefix('admin/tenant-banks')->name('admin.tenant-banks.')->controller(TenantBankReviewController::class)->group(function(){
 Route::get('/','index')->name('index');
 Route::get('/{id}','show')->whereNumber('id')->name('show');
 Route::post('/{id}','review')->whereNumber('id')->name('review');
});
