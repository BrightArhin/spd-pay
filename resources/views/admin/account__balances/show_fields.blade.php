@include('layouts.details', ['items' => [
    'Type' => ucwords(strtolower(str_replace('_', ' ', $accountBalance->trans_type))),
    'Amount' => 'GH¢ ' . number_format((float) $accountBalance->amount, 2),
    'Balance before' => 'GH¢ ' . number_format((float) $accountBalance->prev_balance, 2),
    'Balance after' => 'GH¢ ' . number_format((float) $accountBalance->current_balance, 2),
    'Description' => $accountBalance->description,
    'Bank' => optional($accountBalance->banking)->name,
    'Branch' => optional($accountBalance->branch()->first())->name,
    'Account number' => optional($accountBalance->bank_account()->first())->account_number,
    'Financial year' => $accountBalance->financial_year,
    'Recorded on' => optional($accountBalance->created_at)->format('j M Y, H:i'),
]])
