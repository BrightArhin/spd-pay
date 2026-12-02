{!! Form::open(['route' => ['admin.banks.destroy', $id], 'method' => 'delete']) !!}
<div class='btn-group'>
    <a href="{{ route('admin.banks.setup', $id) }}" class='btn btn-ghost-info' title="Branches, accounts and contacts">
       <i class="fa fa-sliders"></i>
    </a>
    {!! Form::button('<i class="fa fa-trash"></i>', [
        'type' => 'submit',
        'class' => 'btn btn-ghost-danger',
        'title' => 'Delete bank',
        'onclick' => "return confirm('Delete this bank? Banks with accounts or transactions can\\'t be deleted.')"
    ]) !!}
</div>
{!! Form::close() !!}
