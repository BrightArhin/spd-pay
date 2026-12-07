@include('layouts.details', ['items' => [
    'Collected by' => $chequeRecieval->recipient_name,
    'Phone number' => $chequeRecieval->phone_number,
    'Receipt number' => $chequeRecieval->receipt_number,
    'Transaction' => $chequeRecieval->transcode,
    'Date collected' => $chequeRecieval->date_received ? \Illuminate\Support\Carbon::parse($chequeRecieval->date_received)->format('j M Y') : null,
    'Recorded on' => optional($chequeRecieval->created_at)->format('j M Y, H:i'),
]])
