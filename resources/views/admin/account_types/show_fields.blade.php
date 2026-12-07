@include('layouts.details', ['items' => [
    'Name' => $accountType->name,
    'Created on' => optional($accountType->created_at)->format('j M Y, H:i'),
    'Last updated' => optional($accountType->updated_at)->format('j M Y, H:i'),
]])
