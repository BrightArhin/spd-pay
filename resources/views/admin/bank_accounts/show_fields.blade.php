@include('layouts.details', ['items' => [
    'Account number' => $bankAccount->account_number,
    'Bank' => optional($bankAccount->bank)->name,
    'Branch' => optional($bankAccount->branch)->name,
    'Last cheque used' => $bankAccount->current_cheque_no,
    'Cheque before that' => $bankAccount->prev_cheque_no,
    'Added on' => optional($bankAccount->created_at)->format('j M Y, H:i'),
]])
