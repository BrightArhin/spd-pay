<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name:') !!}
    {!! Form::text('name', null, ['class' => 'form-control','id'=>'name']) !!}
</div>

<!-- Email -->
<div class="form-group col-sm-6">
    {!! Form::label('email', 'Email:') !!}
    {!! Form::text('email', null, ['class' => 'form-control','id'=>'email']) !!}
</div>

<div class="form-group col-sm-6">
    {!! Form::label('password', 'Password:') !!}
    {!! Form::password('password',  ['class' => 'form-control','id'=>'password']) !!}
</div>

@if(Request::is('admin/users/*/edit'))


    <div class="form-group col-sm-6" id="role_field">
        {!! Form::label('role_id', 'Role :') !!}
        <select name="role_id" id="role_id" class="form-control" required>
            @if($user->role()->exists())
            <option disabled = "true" class="form-control" value="{{$user->role->id}}" selected="true">{{$user->role->name}}</option>
            @endif
                @foreach($roles as $id => $name)

                <option value="{{$id}}" name="" >{{$name}}</option>

            @endforeach
        </select>
    </div>



    <div class="form-group col-sm-12">
        {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
    </div>
@else

    <div class="form-group col-sm-6" id="bank_field">
        {!! Form::label('role_id', 'Role :') !!}
        {!! Form::select('role_id', $roles, '',  ['class' => 'form-control', 'placeholder'=>'Please Select ...', 'required']) !!}
    </div>
{{--    <div class="form-group col-sm-6">--}}
{{--        {!! Form::label('isDDF', 'Is Dep. Director Finance :') !!}--}}
{{--        {!! Form::select('isDDF', [0 => 'No', 1 => 'Yes'], 0 , ['class' => 'form-control']) !!}--}}
{{--    </div>--}}

{{--    <div class="form-group col-sm-6">--}}
{{--        {!! Form::label('isAdmin', 'isAdmin:') !!}--}}
{{--        {!! Form::select('isAdmin', [0 => 'No', 1 => 'Yes'], 0 , ['class' => 'form-control']) !!}--}}
{{--    </div>--}}

{{--    <div class="form-group col-sm-6">--}}
{{--        {!! Form::label('isCC', 'Is Chief Cashier :') !!}--}}
{{--        {!! Form::select('isCC', [0 => 'No', 1 => 'Yes'], 0 , ['class' => 'form-control']) !!}--}}
{{--    </div>--}}
{{--@endif--}}
<!-- Password Field -->


<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary', 'id'=>'user_submit']) !!}
    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
</div>
@endif


@push('scripts')
    <script>
        $(document).ready(function(){
            $('#user_submit').click(function(){
                $(this).prop('disabled', true)
                $('#user_form').submit()
            })
        })
    </script>
@endpush
