@include('layouts.details', ['items' => [
    'Name' => $accountSub->name,
    'Account type' => optional($accountSub->account_type)->name,
    'Created on' => optional($accountSub->created_at)->format('j M Y, H:i'),
    'Last updated' => optional($accountSub->updated_at)->format('j M Y, H:i'),
]])
