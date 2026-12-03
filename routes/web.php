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

Auth::routes();

Route::get('/home', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('home');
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

Route::group(['prefix' => 'admin','middleware'=>['auth','isAdmin'] ], function () {
    Route::resource('banks', App\Http\Controllers\Admin\BankController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin', 'middleware'=>['auth'] ], function () {
    Route::get('payees/similar', 'App\Http\Controllers\Admin\PayeeController@similar')->name('admin.payees.similar');
    Route::resource('payees', App\Http\Controllers\Admin\PayeeController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin','middleware'=>['auth']], function () {
    Route::resource('transactions', App\Http\Controllers\Admin\TransactionController::class, ["as" => 'admin']);
        Route::post('transactions/cancel', 'App\Http\Controllers\Admin\TransactionController@cancel')->middleware('isFDC');
});

Route::post('findPayee', 'App\Http\Controllers\Admin\TransactionController@findPayee')->name('findPayee')->middleware('auth');
Route::post('findRef', 'App\Http\Controllers\Admin\TransactionController@findRef')->name('findRef')->middleware('auth');
Route::post('storePayee','App\Http\Controllers\Admin\PayeeController@storePayee' )->name('storePayee')->middleware('auth');
Route::post('storeTransaction','\App\Http\Controllers\Admin\TransactionController@storeTransaction')->name('storeTransaction')->middleware('auth');
Route::post('getTransaction', '\App\Http\Controllers\Admin\ChequeRecievalController@getTransaction')->name('getTransaction')->middleware('auth');


Route::group(['prefix' => 'admin', 'middleware'=>['auth','isAdmin']], function () {
    Route::resource('bankBranches', App\Http\Controllers\Admin\BankBranchController::class, ["as" => 'admin']);
});
Route::group(['prefix' => 'admin', 'middleware'=>['auth','isAdmin']], function () {
    Route::resource('users', App\Http\Controllers\Admin\UserController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin','middleware'=>['auth','isAdmin']], function () {
    Route::resource('branches', App\Http\Controllers\Admin\BranchController::class, ["as" => 'admin']);
});






Route::group(['prefix' => 'admin','middleware'=>['auth','isAdmin']], function () {
    Route::resource('bankAccounts', App\Http\Controllers\Admin\BankAccountController::class, ["as" => 'admin']);

});


Route::post('getLatestChequeNo', 'App\Http\Controllers\Admin\BankAccountController@getLatestChequeNo')->middleware(['auth']);

Route::group(['prefix' => 'admin','middleware'=>['auth']], function () {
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

Route::post('getAccountSub', 'App\Http\Controllers\Admin\TransactionController@getAccountSub')->name('admin.transaction.getAccountSub')->middleware('auth');

Route::group(['prefix' => 'admin', 'middleware'=>['auth']], function () {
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
    Route::get('admin/getDDFApprovals', 'App\Http\Controllers\Admin\AdviceAprrovalController@ddf_index')->name('admin.approve.getDDFApprovals')->middleware('auth');
    Route::get('admin/genAdviceForApproval/{id}','App\Http\Controllers\Admin\AdviceAprrovalController@genDDFAdvice')->name('admin.genAdviceForApproval.show')->middleware('auth');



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

Route::post('getCashierSign','App\Http\Controllers\Admin\AdviceAprrovalController@getCashierSign')->name('admin.getCashierSign')->middleware('auth');

Route::post('getSMSAdvice','App\Http\Controllers\Admin\AdviceAprrovalController@getSMSAdvice')->name('admin.getSMSAdvice')->middleware('auth');

Route::group(['prefix' => 'admin', 'middleware'=>['auth']], function () {
    Route::post('genPayeeList', 'App\Http\Controllers\Admin\DashboardController@genPayeeList')->name('admin.sms.genPayeeList');
});
Route::group(['prefix' => 'admin', 'middleware'=>['auth']], function () {
    Route::get('getSMSForm', 'App\Http\Controllers\Admin\DashboardController@getSMSForm')->name('admin.sms.getSMSForm');
});

Route::group(['prefix' => 'admin', 'middleware'=>['auth']], function () {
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

Route::post('sendBankEmail', function(Request $request){
        $advice = Advice::find($request->advice_id);
        $transactions = Transaction::where('advice_created_at', $advice->created_at)
            ->where('status','ADVICE_GENERATED')
            ->where('ad_ref',$advice->reference)
            ->get();

    $data["email"] = "";
    $data["cc"] =['kwekuoduguan.williams@cocobod.gh','abena.kuranchie@cocobod.gh'];
    $data["title"] = "Seed Production Division Bank Advice";
    $data["body"] = "";

       $branch = Branch::findOrFail($advice->branch_id);
       $contacts = $branch->contacts()->get();
       $emails = array();
       foreach ($contacts as $contact){
           array_push($emails, trim($contact->email));
       }
       $data["email"]= $emails;


        try{
            $time = Carbon::now()->format('Y-m-d H:i:s');
            $decodedData = base64_decode($request->data);
            $filename = '/var/www/advice.net/html/pv/Bank_Advice'.$time.'.pdf';

// write the data out to the file
            $fp = fopen($filename, 'wb');
            fwrite($fp, $decodedData);
            fclose($fp);
            Mail::send('emails.advice_mail', $data, function($message)use($filename, $data) {
                $message->to($data["email"])
                     ->cc($data["cc"])
                    ->from('abena.kuranchie@cocobod.gh')
                    ->subject($data["title"]);
                $message->attach($filename);
            });
            unlink($filename);
              foreach($transactions as $transaction){
                $transaction->status = 'ADVICE_SENT';
		        $transaction->save();
              }
          //  ChangeStatusToAdSent::dispatchAfterResponse($transactions);
            return response()->json(['success'=>'Email sent successfully']);
        }catch (\Exception $exception){
            return response()->json(['error'=>$exception->getMessage()]);
        }
})->name('admin.email.SendBankEmail')->middleware('auth');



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


Route::group(['prefix' => 'admin','middleware'=>['auth','isAdmin']], function () {
    Route::resource('contacts', App\Http\Controllers\Admin\ContactController::class, ["as" => 'admin']);
});




Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'isAdmin']], function () {
    Route::resource('financialYears', App\Http\Controllers\Admin\FinancialYearController::class, ["as" => 'admin']);
});




Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'isAdmin']], function () {
    Route::resource('references', App\Http\Controllers\Admin\ReferencesController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin', 'middleware' => ['auth']], function () {
    Route::resource('pVNumbers', App\Http\Controllers\Admin\PV_NumbersController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'isAdmin']], function () {
    Route::resource('accountSubs', App\Http\Controllers\Admin\AccountSubController::class, ["as" => 'admin']);
});


Route::get('audits', 'App\Http\Controllers\Admin\AuditController@index')->name('audits.index')->middleware(['auth','isAdmin']);


Route::group(['prefix' => 'admin'], function () {
    Route::resource('accountBalances', App\Http\Controllers\Admin\Account_BalanceController::class, ["as" => 'admin'])->middleware(['auth']);
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth']], function () {
    Route::resource('receiptCodes', App\Http\Controllers\Admin\ReceiptCodesController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin', 'middleware' => ['auth']], function () {
    Route::resource('receipts', App\Http\Controllers\Admin\ReceiptController::class, ["as" => 'admin']);
});

Route::post('findCode', 'App\Http\Controllers\Admin\ReceiptController@findCode')->name('findCode')->middleware('auth');

Route::group(['prefix' => 'admin', 'middleware' => ['auth']], function () {
    Route::resource('receiptIncrements', App\Http\Controllers\Admin\ReceiptIncrementController::class, ["as" => 'admin']);
});


Route::post('reprint_receipt', 'App\Http\Controllers\Admin\ReceiptController@reprint_receipt')->name('admin.reprint_receipt')->middleware('auth');


Route::get('eTransactions','App\Http\Controllers\Admin\TransactionController@getEstateTransactions');


Route::get('eReceipts','App\Http\Controllers\Admin\ReceiptController@getReceipts');



Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'isAdmin']], function () {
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
});

Route::group(['middleware' => ['auth']], function () {
    Route::get('admin/user-signatures/{signature}/image', 'App\Http\Controllers\Admin\SignaturesController@image')->name('admin.userSignatures.image');
    Route::get('my-signature', 'App\Http\Controllers\Admin\SignaturesController@mine')->name('mySignature.show');
});