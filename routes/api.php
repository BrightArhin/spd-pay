<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//Route::middleware('auth:api')->get('/user', function (Request $request) {
//    return $request->user();
//});
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('banks', App\Http\Controllers\API\Admin\BankAPIController::class);
//});
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('payees', App\Http\Controllers\API\Admin\PayeeAPIController::class);
//});
//
//
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('transactions', App\Http\Controllers\API\Admin\TransactionAPIController::class);
//});



//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('bank_branches', App\Http\Controllers\API\Admin\BankBranchAPIController::class);
//});
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('branches', App\Http\Controllers\API\Admin\BranchAPIController::class);
//});
//
//
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('bank_accounts', App\Http\Controllers\API\Admin\BankAccountAPIController::class);
//});
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('cheque_recievals', App\Http\Controllers\API\Admin\ChequeRecievalAPIController::class);
//});


//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('advice', App\Http\Controllers\API\Admin\Admin\AdviceAPIController::class);
//});
//
//
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('signatures', App\Http\Controllers\API\Admin\Admin\SignaturesAPIController::class);
//});

//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('roles', App\Http\Controllers\API\Admin\Admin\RoleAPIController::class);
//});


//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('account_types', App\Http\Controllers\API\Admin\AccountTypeAPIController::class);
//});


//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('contacts', App\Http\Controllers\API\Admin\Admin\ContactAPIController::class);
//});
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('bank_contacts', App\Http\Controllers\API\Admin\Admin\BankContactAPIController::class);
//});


//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('financial_years', App\Http\Controllers\API\Admin\Admin\FinancialYearAPIController::class);
//});



//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('references', App\Http\Controllers\API\Admin\Admin\ReferencesAPIController::class);
//});
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('p_v__numbers', App\Http\Controllers\API\Admin\Admin\PV_NumbersAPIController::class);
//});


//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('account_subs', App\Http\Controllers\API\Admin\Admin\AccountSubAPIController::class);
//});


//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('account__balances', App\Http\Controllers\API\Admin\Admin\Account_BalanceAPIController::class);
//});


//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('receipt_codes', App\Http\Controllers\API\Admin\Admin\ReceiptCodesAPIController::class);
//});
//
//
//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('receipts', App\Http\Controllers\API\Admin\Admin\ReceiptAPIController::class);
//});


//Route::group(['prefix' => 'admin'], function () {
//    Route::resource('receipt_increments', App\Http\Controllers\API\Admin\Admin\ReceiptIncrementAPIController::class);
//});


// There is deliberately no sign-up here: accounts are only created by an Admin under Access > Users.
// (An open /api/register let outsiders create their own accounts on COCOBODPAY on 28 November 2026.)
Route::group(['middleware' => ['cors', 'json.response']], function () {
    // Five tries a minute, so passwords can't be guessed by a script.
    Route::post('/login', 'App\Http\Controllers\Auth\ApiAuthController@login')->name('login.api')->middleware('throttle:5,1');
    Route::post('/logout', 'App\Http\Controllers\Auth\ApiAuthController@logout')->name('logout.api')->middleware('auth:api');

});


Route::group(['middleware' => ['cors', 'json.response', 'auth:api']], function () {
    Route::get('eTransactions','App\Http\Controllers\Admin\TransactionController@getEstateTransactions');
});




