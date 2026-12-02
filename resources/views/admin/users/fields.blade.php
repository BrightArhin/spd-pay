<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name:') !!}
    {!! Form::text('name', null, ['class' => 'form-control', 'id' => 'name', 'required', 'maxlength' => 191]) !!}
</div>

<!-- Email -->
<div class="form-group col-sm-6">
    {!! Form::label('email', 'Email:') !!}
    {!! Form::email('email', null, ['class' => 'form-control', 'id' => 'email', 'required', 'maxlength' => 191]) !!}
</div>

<div class="form-group col-sm-6">
    {!! Form::label('password', 'Password:') !!}
    {!! Form::password('password', ['class' => 'form-control', 'id' => 'password', 'minlength' => 8, 'autocomplete' => 'new-password'] + (isset($user) ? ['placeholder' => 'Leave blank to keep the current password'] : ['required'])) !!}
</div>

<div class="form-group col-sm-6" id="role_field">
    {!! Form::label('role_id', 'Role:') !!}
    {!! Form::select('role_id', $roles, null, ['class' => 'form-control', 'id' => 'role_id', 'placeholder' => 'Select a role', 'required']) !!}
</div>

<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary', 'id' => 'user_submit']) !!}
    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
</div>
