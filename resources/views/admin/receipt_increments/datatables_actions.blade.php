{!! Form::open(['route' => ['admin.receiptIncrements.destroy', $id], 'method' => 'delete']) !!}
<div class='btn-group'>
    <a href="{{ route('admin.receiptIncrements.show', $id) }}" class='btn btn-ghost-success'>
       <i class="fa fa-eye"></i>
    </a>
    <a href="{{ route('admin.receiptIncrements.edit', $id) }}" data-spd-modal="Edit receipt numbering" class='btn btn-ghost-info'>
       <i class="fa fa-edit"></i>
    </a>
@if(Auth::user())
@if(Auth::user()->role->name == 'Admin')
    {!! Form::button('<i class="fa fa-trash"></i>', [
        'type' => 'submit',
        'class' => 'btn btn-ghost-danger',
        'onclick' => "return confirm('Are you sure?')"
    ]) !!}
@endif
@endif
</div>

{!! Form::close() !!}
