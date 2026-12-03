{!! Form::open(['route' => ['admin.receipts.destroy', $id], 'method' => 'delete']) !!}
<div class='btn-group'>
    <a href="{{ route('admin.receipts.show', $id) }}" class='btn btn-ghost-success'>
       <i class="fa fa-eye"></i>
    </a>
    <a href="{{ route('admin.receipts.edit', $id) }}" data-spd-modal="Edit receipt" class='btn btn-ghost-info'>
       <i class="fa fa-edit"></i>
    </a>
    @csrf
    @if(Auth::user()->role->name == 'Admin')
        {!! Form::button('<i class="fa fa-trash"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-ghost-danger',
            'onclick' => "return confirm('Are you sure?')"
        ]) !!}
    @endif
    <a href="{{ route('admin.receipts.print', $id) }}" target="_blank" rel="noopener" class='btn btn-ghost-warning' title="Print receipt" aria-label="Print receipt">
        <i class="fa fa-print"></i>
    </a>
</div>
{!! Form::close() !!}
