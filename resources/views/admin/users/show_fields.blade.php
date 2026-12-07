@include('layouts.details', ['items' => [
    'Name' => $user->name,
    'Email' => $user->email,
    'Role' => optional($user->role)->name,
    'Joined on' => optional($user->created_at)->format('j M Y, H:i'),
    'Last updated' => optional($user->updated_at)->format('j M Y, H:i'),
]])
