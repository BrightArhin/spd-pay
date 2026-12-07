@include('layouts.details', ['items' => [
    'Name' => $payee->name,
    'Type' => $payee->type ? ucfirst(strtolower($payee->type)) : null,
    'Phone number' => $payee->phone_number ? \App\Support\PayeeMatcher::formatPhone($payee->phone_number) : null,
    'Second phone' => $payee->phone_number_2 ? \App\Support\PayeeMatcher::formatPhone($payee->phone_number_2) : null,
    'Third phone' => $payee->phone_number_3 ? \App\Support\PayeeMatcher::formatPhone($payee->phone_number_3) : null,
    'Added on' => optional($payee->created_at)->format('j M Y, H:i'),
]])
