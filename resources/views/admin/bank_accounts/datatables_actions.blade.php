{!! Form::open(['route' => ['admin.bankAccounts.destroy', $id], 'method' => 'delete']) !!}
<div class='btn-group'>
    <a href="{{ route('admin.bankAccounts.show', $id) }}" class='btn btn-ghost-success'>
       <i class="fa fa-eye"></i>
    </a>
    <a href="{{ route('admin.bankAccounts.edit', $id) }}" class='btn btn-ghost-info'>
       <i class="fa fa-edit"></i>
    </a>
    @if(\Illuminate\Support\Facades\Auth::user())
    @if(\App\Support\Navigation::keepsBanks(optional(\Illuminate\Support\Facades\Auth::user()->role)->name))
    {!! Form::button('<i class="fa fa-trash"></i>', [
        'type' => 'submit',
        'class' => 'btn btn-ghost-danger',
        'onclick' => "return confirm('Are you sure?')"
    ]) !!}
    @endif
    @endif
</div>
{!! Form::close() !!}
