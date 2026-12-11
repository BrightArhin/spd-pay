<?php

use App\Jobs\changeStatusToAdSent;
use App\Jobs\ChangeTransStatus;
use App\Mail\BankAdviceMail;
use App\Mail\DirectorApprovalMail;
use App\Models\Admin\Bank;
use App\Models\Admin\Branch;
use App\Models\Admin\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use App\Models\Admin\Advice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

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






Route::get('/', function () {
    return view('landing');
});

// No sign-up page: accounts are only created by an Admin under Access > Users. An open sign-up
// is how an outsider got in to COCOBODPAY on 28 November 2026.
Auth::routes(['register'=>false]);

// The current CSRF token, so long-open pages keep saving (public/js/spd-csrf.js).
Route::get('csrf-token', App\Http\Controllers\CsrfTokenController::class)->name('csrf.token')->middleware('auth');

/*
| Who may use what. Signing in is not enough on its own: every working page and every address
| that saves something also names the roles that do that job (Admin always passes). An account
| with the default "User" role can only look at the dashboard, advice register, reports and guide.
*/
$payments  = 'role:Chief Cashier,Front Desk Cashier,Cash Book Cashier';   // record and look up payments, payees
$cashiers  = 'role:Chief Cashier,Front Desk Cashier';                     // cheques, SMS alerts
$receipts  = 'role:Front Desk Cashier,Petty Cashier';                     // receipts and their setup
$frontDesk = 'role:Front Desk Cashier';
$finance   = 'role:Chief Cashier,Deputy Director Finance,Accounts Manager'; // the finance sign-off queue
$staff     = \App\Http\Middleware\HasRole::STAFF;                         // any working role

Route::get('/home', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('home')->middleware('auth');
Route::get('/guide', [App\Http\Controllers\GuideController::class, 'index'])->name('guide')->middleware('auth');
Route::post('/tour/seen', [App\Http\Controllers\TourController::class, 'seen'])->name('tour.seen')->middleware('auth');

/*
Route::get('generator_builder', '\InfyOm\GeneratorBuilder\Controllers\GeneratorBuilderController@builder')->name('io_generator_builder');

Route::get('field_template', '\InfyOm\GeneratorBuilder\Controllers\GeneratorBuilderController@fieldTemplate')->name('io_field_template');

Route::get('relation_field_template', '\InfyOm\GeneratorBuilder\Controllers\GeneratorBuilderController@relationFieldTemplate')->name('io_relation_field_template');

Route::post('generator_builder/generate', '\InfyOm\GeneratorBuilder\Controllers\GeneratorBuilderController@generate')->name('io_generator_builder_generate');

Route::post('generator_builder/rollback', '\InfyOm\GeneratorBuilder\Controllers\GeneratorBuilderController@rollback')->name('io_generator_builder_rollback');

Route::post(
    'generator_builder/generate-from-file',
    '\InfyOm\GeneratorBuilder\Controllers\GeneratorBuilderController@generateFromFile'
)->name('io_generator_builder_generate_from_file');
*/

// Banks are kept by the Front Desk Cashier as well as the Admin. A bank in use can't be deleted.
Route::group(['prefix' => 'admin','middleware'=>['auth', $frontDesk] ], function () {
    Route::resource('banks', App\Http\Controllers\Admin\BankController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin', 'middleware'=>['auth', $payments] ], function () {
    Route::get('payees/similar', 'App\Http\Controllers\Admin\PayeeController@similar')->name('admin.payees.similar');
    Route::resource('payees', App\Http\Controllers\Admin\PayeeController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin','middleware'=>['auth', $payments]], function () {
    Route::resource('transactions', App\Http\Controllers\Admin\TransactionController::class, ["as" => 'admin']);
        Route::post('transactions/cancel', 'App\Http\Controllers\Admin\TransactionController@cancel')->middleware('isFDC');
});

Route::post('findPayee', 'App\Http\Controllers\Admin\TransactionController@findPayee')->name('findPayee')->middleware(['auth', $payments]);
Route::post('findRef', 'App\Http\Controllers\Admin\TransactionController@findRef')->name('findRef')->middleware(['auth', $payments]);
Route::post('storePayee','App\Http\Controllers\Admin\PayeeController@storePayee' )->name('storePayee')->middleware(['auth', $payments]);
Route::post('storeTransaction','\App\Http\Controllers\Admin\TransactionController@storeTransaction')->name('storeTransaction')->middleware(['auth', $payments]);
Route::post('getTransaction', '\App\Http\Controllers\Admin\ChequeRecievalController@getTransaction')->name('getTransaction')->middleware(['auth', $cashiers]);


Route::group(['prefix' => 'admin', 'middleware'=>['auth','isAdmin']], function () {
    Route::resource('bankBranches', App\Http\Controllers\Admin\BankBranchController::class, ["as" => 'admin']);
});
Route::group(['prefix' => 'admin', 'middleware'=>['auth','isAdmin']], function () {
    Route::resource('users', App\Http\Controllers\Admin\UserController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin','middleware'=>['auth','isAdmin']], function () {
    Route::resource('branches', App\Http\Controllers\Admin\BranchController::class, ["as" => 'admin']);
});






// Bank accounts are kept by the Front Desk Cashier as well as the Admin. An account in use can't be deleted.
Route::group(['prefix' => 'admin','middleware'=>['auth', $frontDesk]], function () {
    Route::resource('bankAccounts', App\Http\Controllers\Admin\BankAccountController::class, ["as" => 'admin']);

});


Route::post('getLatestChequeNo', 'App\Http\Controllers\Admin\BankAccountController@getLatestChequeNo')->middleware(['auth', $staff]);

Route::group(['prefix' => 'admin','middleware'=>['auth', $cashiers]], function () {
    Route::resource('chequeRecievals', App\Http\Controllers\Admin\ChequeRecievalController::class, ["as" => 'admin']);

});

Route::group(['prefix' => 'admin','middleware'=>['auth']], function () {
    Route::get('dashboard', 'App\Http\Controllers\Admin\DashboardController@index');
});



Route::group(['prefix' => 'admin', 'middleware'=>['auth','isCC']], function () {
    Route::get('pending_transactions','App\Http\Controllers\Admin\TransactionController@pendingTransaction')->name('admin.transactions.pending');
    Route::get('getTransactionDetails','App\Http\Controllers\Admin\TransactionController@getTransactionDetails')->name('admin.transactions.transDetails');
    Route::post('save_cashier_info','App\Http\Controllers\Admin\TransactionController@save_cashier_info')->name('admin.transactions.save_cashier_info');
        Route::post('/approve_all','App\Http\Controllers\Admin\TransactionController@approve_all' )->name('approve_all');
});

Route::group(['prefix' => 'admin', 'middleware'=>['auth','isCC']], function () {
});

Route::group(['prefix' => 'admin', 'middleware'=>['auth','isFDC']], function () {
    Route::get('genAdvice', 'App\Http\Controllers\Admin\DashboardController@genadvice')->name('admin.bank.index');
    Route::get('getComplete', 'App\Http\Controllers\Admin\TransactionController@getCompleteTrans')->name('admin.transactions.complete');
    Route::get('complete_transDetails','App\Http\Controllers\Admin\TransactionController@complete_transDetails')->name('admin.transactions.complete_transDetails');
    Route::post('save_f_complete','App\Http\Controllers\Admin\TransactionController@save_f_complete')->name('admin.transaction.save_f_complete');
    Route::post('getBankAdvice', 'App\Http\Controllers\Admin\DashboardController@getBankAdvice')->name('admin.bank.getBankAdvice');
    Route::post('okForCheques', 'App\Http\Controllers\Admin\TransactionController@okForCheques');
    Route::post('generatePV','App\Http\Controllers\Admin\TransactionController@generatePV' );
    Route::post('fd_edit_transaction', 'App\Http\Controllers\Admin\TransactionController@fd_edit_transaction');
});

Route::post('getAccountSub', 'App\Http\Controllers\Admin\TransactionController@getAccountSub')->name('admin.transaction.getAccountSub')->middleware(['auth', $payments]);

Route::group(['prefix' => 'admin', 'middleware'=>['auth', $staff]], function () {
    Route::post('getBankBranches', 'App\Http\Controllers\Admin\BankController@getBankBranches')->name('admin.bank.getBankBranches');
    Route::post('getBankAccounts', 'App\Http\Controllers\Admin\BankController@getBankAccounts')->name('admin.bank.getBankAccounts');
    Route::post('getReferenceCode','App\Http\Controllers\Admin\BankController@getReferenceCode')->name('admin.bank.getReferenceCode');
});

Route::group(['prefix' => 'admin', 'middleware'=>['auth','isDDF']], function () {
    Route::get('getDDFApprovals', 'App\Http\Controllers\Admin\AdviceAprrovalController@ddf_index')->name('admin.approve.getDDFApprovals');
    Route::get('genAdviceForApproval/{id}','App\Http\Controllers\Admin\AdviceAprrovalController@genDDFAdvice')->name('admin.genAdviceForApproval.show');
    Route::post('addDDFSign', 'App\Http\Controllers\Admin\AdviceAprrovalController@addDDFSign')->name('admin.addDDFSign');
    Route::post('storeDDFSign','App\Http\Controllers\Admin\AdviceAprrovalController@storeDDFSign')->name('admin.storeDDFSign');
    Route::get('getDDFSign','App\Http\Controllers\Admin\AdviceAprrovalController@getDDFSign')->name('admin.getDDFSign');

});


    // Chief Cashier also views the finance queue (read-only); signing stays behind isDDF above.
    Route::get('admin/getDDFApprovals', 'App\Http\Controllers\Admin\AdviceAprrovalController@ddf_index')->name('admin.approve.getDDFApprovals')->middleware(['auth', $finance]);
    Route::get('admin/genAdviceForApproval/{id}','App\Http\Controllers\Admin\AdviceAprrovalController@genDDFAdvice')->name('admin.genAdviceForApproval.show')->middleware(['auth', $finance]);



Route::group(['prefix' => 'admin', 'middleware'=>['auth','isCC', ]], function () {
    Route::get('getCCApprovals', 'App\Http\Controllers\Admin\AdviceAprrovalController@cc_index')->name('admin.approve.getCCApprovals');
    Route::get('getCCPenApprovals', 'App\Http\Controllers\Admin\AdviceAprrovalController@cc_pen_index')->name('admin.approve.getCCPenApprovals');
    Route::get('genCCAdviceForApproval/{id}','App\Http\Controllers\Admin\AdviceAprrovalController@genCCAdvice')->name('admin.genCCAdviceForApproval.show');
    Route::get('genPenCCAdviceForApproval/{id}','App\Http\Controllers\Admin\AdviceAprrovalController@genPenCCAdviceForApproval')->name('admin.genPenCCAdviceForApproval.show');
    Route::post('addCCSign', 'App\Http\Controllers\Admin\AdviceAprrovalController@addCCSign')->name('admin.addCCSign');
    Route::post('storeCCSign','App\Http\Controllers\Admin\AdviceAprrovalController@storeCCSign')->name('admin.storeCCSign');
    Route::patch('cc_edit_transaction', 'App\Http\Controllers\Admin\TransactionController@cc_edit_transaction')->name('admin.cc_edit_transaction');
});

Route::post('checkCCSign','App\Http\Controllers\Admin\AdviceAprrovalController@checkCCSign')->name('admin.checkCCSign')->middleware('auth');
Route::get('checkDDFSign','App\Http\Controllers\Admin\AdviceAprrovalController@checkDDFSign')->name('admin.checkDDFSign')->middleware('auth');

Route::post('getCashierSign','App\Http\Controllers\Admin\AdviceAprrovalController@getCashierSign')->name('admin.getCashierSign')->middleware(['auth', $staff]);

Route::post('getSMSAdvice','App\Http\Controllers\Admin\AdviceAprrovalController@getSMSAdvice')->name('admin.getSMSAdvice')->middleware(['auth', $cashiers]);

Route::group(['prefix' => 'admin', 'middleware'=>['auth', $cashiers]], function () {
    Route::post('genPayeeList', 'App\Http\Controllers\Admin\DashboardController@genPayeeList')->name('admin.sms.genPayeeList');
});
Route::group(['prefix' => 'admin', 'middleware'=>['auth', $cashiers]], function () {
    Route::get('getSMSForm', 'App\Http\Controllers\Admin\DashboardController@getSMSForm')->name('admin.sms.getSMSForm');
});

// Text messages go out on COCOBOD's own SMS account, so only the cashiers who alert payees may send.
Route::group(['prefix' => 'admin', 'middleware'=>['auth', $cashiers]], function () {
    Route::post('sendSMS', 'App\Http\Controllers\Admin\BulkSmsController@sendSMS')->name('admin.sms.sendSMS');
});

Route::group(['prefix' => 'admin', 'middleware'=>['auth']], function () {
    Route::get('reports', 'App\Http\Controllers\Admin\ReportController@index')->name('admin.reports.index');
    Route::get('reports/export', 'App\Http\Controllers\Admin\ReportController@export')->name('admin.reports.export');
    // Old report pages now open the matching report type.
    Route::get('getSummaryForm', 'App\Http\Controllers\Admin\ReportController@legacy')->defaults('type', 'payments')->name('admin.report.getSummary');
    Route::get('getReportSummaryForm', 'App\Http\Controllers\Admin\ReportController@legacy')->defaults('type', 'receipts')->name('admin.report.getReportSummary');
    Route::get('getAccSummaryForm', 'App\Http\Controllers\Admin\ReportController@legacy')->defaults('type', 'balances')->name('admin.report.getAccSummary');
});

// Bank advice PDF: always built on the server; sending needs the Chief Cashier's password.
Route::group(['prefix' => 'admin', 'middleware' => ['auth']], function () {
    Route::get('advice/{advice}/pdf', 'App\Http\Controllers\Admin\AdviceDispatchController@preview')->name('admin.advice.pdf');
    Route::get('advice/{advice}/sends/{send}', 'App\Http\Controllers\Admin\AdviceDispatchController@download')->name('admin.advice.sendCopy');
    Route::group(['middleware' => ['isCC']], function () {
        Route::get('advice/{advice}/recipients', 'App\Http\Controllers\Admin\AdviceDispatchController@recipients')->name('admin.advice.recipients');
        Route::post('advice/send', 'App\Http\Controllers\Admin\AdviceDispatchController@send')->name('admin.email.SendBankEmail');
    });
});

// Public: banks confirm an advice is genuine (no sign-in). Rate-limited to stop code guessing.
Route::group(['middleware' => ['throttle:30,1']], function () {
    Route::get('verify', 'App\Http\Controllers\AdviceVerificationController@index')->name('advice.verify');
    Route::get('verify/{code}', 'App\Http\Controllers\AdviceVerificationController@show')->name('advice.verify.show');
    Route::post('verify/{code}/file', 'App\Http\Controllers\AdviceVerificationController@checkFile')->name('advice.verify.file');
});



Route::get('landing', function(){
   return view('landing') ;
});


Route::group(['prefix' => 'admin','middleware'=>['auth']], function () {
    Route::resource('advice', App\Http\Controllers\Admin\AdviceController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin','middleware'=>['auth','isAdmin']], function () {
    Route::resource('signatures', App\Http\Controllers\Admin\SignaturesController::class, ["as" => 'admin'])->only(['index', 'create', 'store', 'destroy']);
});


Route::group(['prefix' => 'admin','middleware'=>['auth','isAdmin']], function () {
    Route::resource('roles', App\Http\Controllers\Admin\RoleController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin','middleware'=>['auth','isAdmin']], function () {
    Route::resource('accountTypes', App\Http\Controllers\Admin\AccountTypeController::class, ["as" => 'admin']);
});


// Bank email contacts (where bank advice is sent) are kept by the Front Desk Cashier as well as the Admin.
Route::group(['prefix' => 'admin','middleware'=>['auth', $frontDesk]], function () {
    Route::resource('contacts', App\Http\Controllers\Admin\ContactController::class, ["as" => 'admin']);
});




Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'isAdmin']], function () {
    Route::resource('financialYears', App\Http\Controllers\Admin\FinancialYearController::class, ["as" => 'admin']);
});




// Reference formats are kept by the Front Desk Cashier as well as the Admin.
Route::group(['prefix' => 'admin', 'middleware' => ['auth', $frontDesk]], function () {
    Route::resource('references', App\Http\Controllers\Admin\ReferencesController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin', 'middleware' => ['auth', $frontDesk]], function () {
    Route::resource('pVNumbers', App\Http\Controllers\Admin\PV_NumbersController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'isAdmin']], function () {
    Route::resource('accountSubs', App\Http\Controllers\Admin\AccountSubController::class, ["as" => 'admin']);
});


Route::get('audits', 'App\Http\Controllers\Admin\AuditController@index')->name('audits.index')->middleware(['auth','isAdmin']);


Route::group(['prefix' => 'admin', 'middleware' => ['auth', $payments]], function () {
    Route::resource('accountBalances', App\Http\Controllers\Admin\Account_BalanceController::class, ["as" => 'admin']);
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth', $receipts]], function () {
    Route::resource('receiptCodes', App\Http\Controllers\Admin\ReceiptCodesController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin', 'middleware' => ['auth', $receipts]], function () {
    Route::get('receipts/{receipt}/print', 'App\Http\Controllers\Admin\ReceiptController@printReceipt')->name('admin.receipts.print');
    Route::post('receipts/{receipt}/printed', 'App\Http\Controllers\Admin\ReceiptController@markPrinted')->name('admin.receipts.printed');
    Route::resource('receipts', App\Http\Controllers\Admin\ReceiptController::class, ["as" => 'admin']);
});

Route::post('findCode', 'App\Http\Controllers\Admin\ReceiptController@findCode')->name('findCode')->middleware(['auth', $receipts]);

Route::group(['prefix' => 'admin', 'middleware' => ['auth', $receipts]], function () {
    Route::resource('receiptIncrements', App\Http\Controllers\Admin\ReceiptIncrementController::class, ["as" => 'admin']);
});


// Estate payments and receipts. These used to answer anyone on the internet, signed in or not.
Route::get('eTransactions','App\Http\Controllers\Admin\TransactionController@getEstateTransactions')->middleware(['auth', $staff]);


Route::get('eReceipts','App\Http\Controllers\Admin\ReceiptController@getReceipts')->middleware(['auth', $staff]);



// A bank's page: its branches, accounts, contacts, reference formats and PV formats, kept by the
// Front Desk Cashier as well as the Admin.
Route::group(['prefix' => 'admin', 'middleware' => ['auth', $frontDesk]], function () {
    $setup = 'App\Http\Controllers\Admin\BankSetupController';
    $kinds = 'accounts|contacts|references|pvs';
    Route::get('banks/{bank}/setup', "$setup@show")->name('admin.banks.setup');
    Route::post('banks/{bank}/branches', "$setup@storeBranch")->name('admin.banks.branches.store');
    Route::put('banks/{bank}/branches/{branch}', "$setup@updateBranch")->name('admin.banks.branches.update');
    Route::delete('banks/{bank}/branches/{branch}', "$setup@destroyBranch")->name('admin.banks.branches.destroy');
    Route::post('banks/{bank}/branches/{branch}/{kind}', "$setup@storeItem")->where('kind', $kinds)->name('admin.banks.items.store');
    Route::put('banks/{bank}/branches/{branch}/{kind}/{id}', "$setup@updateItem")->where(['kind' => $kinds, 'id' => '[0-9]+'])->name('admin.banks.items.update');
    Route::delete('banks/{bank}/branches/{branch}/{kind}/{id}', "$setup@destroyItem")->where(['kind' => $kinds, 'id' => '[0-9]+'])->name('admin.banks.items.destroy');
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'isAdmin']], function () {
    Route::get('balanceSettings', 'App\Http\Controllers\Admin\BalanceSettingsController@edit')->name('admin.balanceSettings.edit');
    Route::put('balanceSettings', 'App\Http\Controllers\Admin\BalanceSettingsController@update')->name('admin.balanceSettings.update');
    Route::get('adviceSettings', 'App\Http\Controllers\Admin\AdviceSettingsController@edit')->name('admin.adviceSettings.edit');
    Route::put('adviceSettings', 'App\Http\Controllers\Admin\AdviceSettingsController@update')->name('admin.adviceSettings.update');
    Route::put('adviceSettings/pins/{user}', 'App\Http\Controllers\Admin\AdviceSettingsController@setPin')->name('admin.adviceSettings.setPin');
    Route::delete('adviceSettings/pins/{user}', 'App\Http\Controllers\Admin\AdviceSettingsController@removePin')->name('admin.adviceSettings.removePin');
});

Route::group(['middleware' => ['auth']], function () {
    Route::get('admin/user-signatures/{signature}/image', 'App\Http\Controllers\Admin\SignaturesController@image')->name('admin.userSignatures.image');
    Route::get('my-signature', 'App\Http\Controllers\Admin\SignaturesController@mine')->name('mySignature.show');
    // Uploaded files keep their old address but are no longer public: see App\Support\UploadedFiles.
    Route::get('storage/uploads/{file}', 'App\Http\Controllers\UploadedFileController@show')->name('uploads.show');
});