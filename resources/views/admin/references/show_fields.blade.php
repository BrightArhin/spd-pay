@include('layouts.details', ['items' => [
    'Format' => $references->code,
    'Last number used' => (string) (int) $references->increment,
    'Bank' => optional($references->bank)->name,
    'Branch' => optional($references->branch)->name,
    'Added on' => optional($references->created_at)->format('j M Y, H:i'),
]])
