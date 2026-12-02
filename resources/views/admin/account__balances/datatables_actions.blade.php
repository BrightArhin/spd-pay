{!! Form::open(['route' => ['admin.accountBalances.destroy', $id], 'method' => 'delete']) !!}
<div class='btn-group'>
    <a href="{{ route('admin.accountBalances.show', $id) }}" class='btn btn-ghost-success'>
       <i class="fa fa-eye"></i>
    </a>

    <a href="{{ route('admin.accountBalances.edit', $id) }}" data-spd-modal="Edit balance entry" class='btn btn-ghost-info'>
       <i class="fa fa-edit"></i>
    </a>
    @if(Auth::user()->role->name == 'Administrator')
    {!! Form::button('<i class="fa fa-trash"></i>', [
        'type' => 'submit',
        'class' => 'btn btn-ghost-danger',
        'onclick' => "return confirm('Are you sure?')"
    ]) !!}
        @endif
</div>
{!! Form::close() !!}
