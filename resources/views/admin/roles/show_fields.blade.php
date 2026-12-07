@include('layouts.details', ['items' => [
    'Name' => $role->name,
    'People with this role' => (string) \App\Models\User::where('role_id', $role->id)->count(),
    'Created on' => optional($role->created_at)->format('j M Y, H:i'),
]])
