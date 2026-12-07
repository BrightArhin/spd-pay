@include('layouts.details', ['items' => [
    'Name' => $receiptCodes->name,
    'Account code' => $receiptCodes->account_code,
    'Added on' => optional($receiptCodes->created_at)->format('j M Y, H:i'),
]])
