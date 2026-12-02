{{--Bank Name--}}

<div class="form-group col-sm-6">
    {!! Form::label('bank_id', 'Bank:') !!}
    {!! Form::select('bank_id', $banks, null, ['class' => 'form-control']) !!}
</div>
<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name:') !!}
    {!! Form::text('name', null, ['class' => 'form-control']) !!}
</div>

@if(Request::is('admin/branches/*/edit'))
  
    <div class="form-group col-sm-6">
        {!! Form::label('contact', 'Email(s)') !!}
        {!! Form::textarea('contact', $the_contacts, ['class' => 'form-control','required','rows'=>8]) !!}
    </div>
    <em class="small-text" id="contact_hint">If more than one email address exist for the bank separate each email with a comma(,)</em>

    <!-- Account Numbers field -->
    <div class="form-group col-sm-6">
        {!! Form::label('account_number', 'Account Number(s):') !!}
        {!! Form::textarea('account_number', $the_accounts, ['class' => 'form-control','required', 'rows'=>8]) !!}
    </div>
    <em class="small-text" id="account_number_hint">If more than one account exist for the bank separate each account number with a comma(,)</em>

    <br>
    <!-- Bank Branches field -->
    <div class="form-group col-sm-6">
        {!! Form::label('reference', 'Reference Format(s):') !!}
        {!! Form::textarea('reference', $the_references, ['class' => 'form-control','rows'=>8 ]) !!}
    </div>
    <em class="small-text" id="reference_hint">If more than one reference exist for the bank separate each reference  with a comma(,)</em>
    <br>

    <!-- Bank Branches field -->
    <div class="form-group col-sm-6">
        {!! Form::label('pv', 'PV Format(s):') !!}
        {!! Form::text('pv', $the_pvs, ['class' => 'form-control','rows'=>8]) !!}
    </div>
    <em class="small-text" id="pv_hint">If more than one pv exits for the bank separate each pv  with a comma(,)</em>
    <br>
@else
    <div class="form-group col-sm-6">
        {!! Form::label('contact', 'Email(s):') !!}
        {!! Form::text('contact', null, ['class' => 'form-control','required','rows'=>8]) !!}
    </div>
    <em class="small-text" id="contact_hint">If more than one email address exits for the branch separate each email address with a comma(,)</em>


    <div class="form-group col-sm-6">
        {!! Form::label('account_number', 'Account Number(s):') !!}
        {!! Form::text('account_number', null, ['class' => 'form-control','required','rows'=>8]) !!}
    </div>
    <em class="small-text" id="account_hint">If more than one account exits for the bank separate each account number with a comma(,)</em>

    <div class="form-group col-sm-6">
        {!! Form::label('reference', 'Reference Format(s):') !!}
        {!! Form::text('reference', null, ['class' => 'form-control','required','rows'=>8]) !!}
    </div>
    <em class="small-text" id="reference_hint">If more than one reference exits for the branch separate each account number with a comma(,)</em>

    <div class="form-group col-sm-6">
        {!! Form::label('pv', 'PV Format(s):') !!}
        {!! Form::text('pv', null, ['class' => 'form-control','required','rows'=>8]) !!}
    </div>
    <em class="small-text" id="pv_hint">If more than one pv formats exits for the branch separate each pv format with a comma(,)</em>
@endif





<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary', 'id'=>'branch_submit']) !!}
    <a href="{{ route('admin.branches.index') }}" class="btn btn-secondary">Cancel</a>
</div>


@push('scripts')
    <script>
        $(document).ready(function () {

           // $('#branch_submit').click(function(){
             //   $(this).prop('disabled', true)
               // $('#branch_form').submit()
           // })

            $('#account_number').focus(function () {
                $('#account_hint').show()
            })
            $('#account_number').blur(function () {
                $('#account_hint').hide()
            })

            $('#contact').focus(function () {
                $('#contact_hint').show()
            })

            $('#contact').blur(function () {
                $('#contact_hint').hide()
            })

            $('#reference').focus(function () {
                $('#reference_hint').show()
            })

            $('#reference').blur(function () {
                $('#reference_hint').hide()
            })

            $('#pv').focus(function () {
                $('#pv_hint').show()
            })

            $('#pv').blur(function () {
                $('#pv_hint').hide()
            })
        })
    </script>
@endpush
