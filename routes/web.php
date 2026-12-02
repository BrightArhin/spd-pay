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

use OwenIt\Auditing\Models\Audit;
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
    Route::resource('payees', App\Http\Controllers\Admin\PayeeController::class, ["as" => 'admin']);
});

Route::post('r_generic', 'App\Http\Controllers\Admin\ReportController@r_generic')->name('r_generic');

Route::group(['prefix' => 'admin','middleware'=>['auth']], function () {
    Route::resource('transactions', App\Http\Controllers\Admin\TransactionController::class, ["as" => 'admin']);
        Route::post('transactions/cancel', 'App\Http\Controllers\Admin\TransactionController@cancel')->middleware('isFDC');
});

Route::post('findPayee', 'App\Http\Controllers\Admin\TransactionController@findPayee')->name('findPayee');
Route::post('findRef', 'App\Http\Controllers\Admin\TransactionController@findRef')->name('findRef');
Route::post('storePayee','App\Http\Controllers\Admin\PayeeController@storePayee' )->name('storePayee');
Route::post('storeTransaction','\App\Http\Controllers\Admin\TransactionController@storeTransaction')->name('storeTransaction');
Route::post('getTransaction', '\App\Http\Controllers\Admin\ChequeRecievalController@getTransaction')->name('getTransaction');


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

Route::post('getAccountSub', 'App\Http\Controllers\Admin\TransactionController@getAccountSub')->name('admin.transaction.getAccountSub');
Route::post('generic', 'App\Http\Controllers\Admin\ReportController@generic');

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


    Route::get('admin/getDDFApprovals', 'App\Http\Controllers\Admin\AdviceAprrovalController@ddf_index')->name('admin.approve.getDDFApprovals');
    Route::get('admin/genAdviceForApproval/{id}','App\Http\Controllers\Admin\AdviceAprrovalController@genDDFAdvice')->name('admin.genAdviceForApproval.show');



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

Route::post('getSMSAdvice','App\Http\Controllers\Admin\AdviceAprrovalController@getSMSAdvice')->name('admin.getSMSAdvice');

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
    Route::get('getSummaryForm', 'App\Http\Controllers\Admin\ReportController@index')->name('admin.report.getSummary');
    Route::get('getReportSummaryForm', 'App\Http\Controllers\Admin\ReportController@report_form')->name('admin.report.getReportSummary');
    Route::post('getBankReport', 'App\Http\Controllers\Admin\ReportController@bankReport')->name('admin.report.bankReport');
    Route::post('getAll', 'App\Http\Controllers\Admin\ReportController@sumAmounts')->name('admin.report.getAll');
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
})->name('admin.email.SendBankEmail');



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


Route::group(['prefix' => 'admin'], function () {
    Route::resource('bankContacts', App\Http\Controllers\Admin\BankContactController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin'], function () {
    Route::resource('financialYears', App\Http\Controllers\Admin\FinancialYearController::class, ["as" => 'admin']);
});




Route::group(['prefix' => 'admin'], function () {
    Route::resource('references', App\Http\Controllers\Admin\ReferencesController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin'], function () {
    Route::resource('pVNumbers', App\Http\Controllers\Admin\PV_NumbersController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin'], function () {
    Route::resource('accountSubs', App\Http\Controllers\Admin\AccountSubController::class, ["as" => 'admin']);
});


Route::get('audits', function(){
	$audits = Audit::with('user')
            ->orderBy('created_at', 'desc')->get();
        return view('admin.audit', ['audits' => $audits]);
})->middleware(['auth','isAdmin']);


Route::group(['prefix' => 'admin'], function () {
    Route::resource('accountBalances', App\Http\Controllers\Admin\Account_BalanceController::class, ["as" => 'admin'])->middleware(['auth']);
    Route::get('getAccSummaryForm', 'App\Http\Controllers\Admin\Account_BalanceController@getReportForm')->name('admin.report.getAccSummary');
    Route::post('acc_summary','App\Http\Controllers\Admin\Account_BalanceController@all')->name('acc_summary');
});

Route::group(['prefix' => 'admin'], function () {
    Route::resource('receiptCodes', App\Http\Controllers\Admin\ReceiptCodesController::class, ["as" => 'admin']);
});


Route::group(['prefix' => 'admin'], function () {
    Route::resource('receipts', App\Http\Controllers\Admin\ReceiptController::class, ["as" => 'admin']);
});

Route::post('findCode', 'App\Http\Controllers\Admin\ReceiptController@findCode')->name('findCode');

Route::group(['prefix' => 'admin'], function () {
    Route::resource('receiptIncrements', App\Http\Controllers\Admin\ReceiptIncrementController::class, ["as" => 'admin']);
});


Route::post('reprint_receipt', 'App\Http\Controllers\Admin\ReceiptController@reprint_receipt')->name('admin.reprint_receipt');


Route::get('eTransactions','App\Http\Controllers\Admin\TransactionController@getEstateTransactions');


Route::get('eReceipts','App\Http\Controllers\Admin\ReceiptController@getReceipts');



Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'isAdmin']], function () {
    Route::get('balanceSettings', 'App\Http\Controllers\Admin\BalanceSettingsController@edit')->name('admin.balanceSettings.edit');
    Route::put('balanceSettings', 'App\Http\Controllers\Admin\BalanceSettingsController@update')->name('admin.balanceSettings.update');
});

Route::group(['middleware' => ['auth']], function () {
    Route::get('admin/user-signatures/{signature}/image', 'App\Http\Controllers\Admin\SignaturesController@image')->name('admin.userSignatures.image');
    Route::get('my-signature', 'App\Http\Controllers\Admin\SignaturesController@mine')->name('mySignature.edit');
    Route::post('my-signature', 'App\Http\Controllers\Admin\SignaturesController@storeMine')->name('mySignature.store');
});