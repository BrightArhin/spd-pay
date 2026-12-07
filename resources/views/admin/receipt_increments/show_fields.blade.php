@include('layouts.details', ['items' => [
    'Last receipt number' => 'CB ' . sprintf('%06d', (int) $receiptIncrement->last_increment),
    'Next receipt number' => 'CB ' . sprintf('%06d', (int) $receiptIncrement->last_increment + 1),
    'Last updated' => optional($receiptIncrement->updated_at)->format('j M Y, H:i'),
]])
