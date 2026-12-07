@include('layouts.details', ['items' => [
    'Name' => $branch->name,
    'Created on' => optional($branch->created_at)->format('j M Y, H:i'),
    'Last updated' => optional($branch->updated_at)->format('j M Y, H:i'),
]])
