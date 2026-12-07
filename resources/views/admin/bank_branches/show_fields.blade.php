@include('layouts.details', ['items' => [
    'Bank' => optional($bankBranch->bank)->name,
    'Branch' => optional(\App\Models\Admin\Branch::find($bankBranch->branch_id))->name,
    'Added on' => optional($bankBranch->created_at)->format('j M Y, H:i'),
]])
