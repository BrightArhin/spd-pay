@include('layouts.details', ['items' => [
    'Email' => $contact->email,
    'Bank' => optional($contact->bank)->name,
    'Branch' => optional($contact->branch)->name,
    'Added on' => optional($contact->created_at)->format('j M Y, H:i'),
]])
