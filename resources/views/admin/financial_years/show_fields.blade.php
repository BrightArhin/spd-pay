@include('layouts.details', ['items' => [
    'Starts' => $financialYear->start,
    'Ends' => $financialYear->end,
    'Added on' => optional($financialYear->created_at)->format('j M Y, H:i'),
]])
