@include('layouts.details', ['items' => [
    'Format' => $pVNumbers->code,
    'Last number used' => (string) (int) $pVNumbers->increment,
    'Bank' => optional($pVNumbers->bank)->name,
    'Branch' => optional($pVNumbers->branch)->name,
    'Added on' => optional($pVNumbers->created_at)->format('j M Y, H:i'),
]])
