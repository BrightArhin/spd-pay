<!-- Name Field -->
<div class="form-group col-sm-6">
    {!! Form::label('name', 'Name:') !!}
    {!! Form::text('name', null, ['class' => 'form-control']) !!}
</div>



@if(Request::is('admin/accountTypes/*/edit'))
    <div class="form-group col-sm-6" style="height: 300px; border: 1px solid rgba(0,0,0,0.3); overflow: scroll; margin-left: 16px; border-radius: 5px; max-width: 48% ">
{{--        {!! Form::label('subs', 'Sub Categories(s)') !!}--}}
{{--        {!! Form::textarea('subs', $the_subs, ['class' => 'form-control','required', 'rows'=>8]) !!}--}}
        <ul style="list-style: none">

        @foreach($subs as $sub)
          <li >{{$sub->name}}</li>
        @endforeach
        </ul>
    </div>
{{--    <em class="small-text" id="sub_hint">If more than one subcategory type exist for the bank separate each email with a comma(,)</em>--}}
    <div class="form-group col-sm-6">
        {!! Form::label('subcategories', 'Add New Sub Category:') !!}
        {!! Form::textarea('subcategories', null, ['class' => 'form-control', 'rows'=>8]) !!}
    </div>
    <em class="small-text" id="sub_edit_hint">If more than one subcategory exist for the account type, separate each category with a comma(,)</em>

@else
    <div class="form-group col-sm-6">
        {!! Form::label('subs', 'Sub Categories:') !!}
        {!! Form::textarea('subs', null, ['class' => 'form-control', 'rows'=>8]) !!}
    </div>
    <em class="small-text" id="sub_hint">If more than one subcategory exist for the account type, separate each email with a comma(,)</em>

@endif
<!-- Submit Field -->
<div class="form-group col-sm-12">
    {!! Form::submit('Save', ['class' => 'btn btn-primary','id'=>'at_submit']) !!}
    <a href="{{ route('admin.accountTypes.index') }}" class="btn btn-secondary">Cancel</a>
</div>


@push('scripts')
    <script>
        $(document).ready(function () {

            $('#subs').focus(function () {
                $('#sub_hint').show()
            })
            $('#subs').blur(function () {
                $('#sub_hint').hide()
            })
            $('#subcategories').focus(function () {
                $('#sub_edit_hint').show()
            })
            $('#subcategories').blur(function () {
                $('#sub_edit_hint').hide()
            })
            // $('#at_submit').click(function(){
            //     $(this).prop('disabled', true)
            //     $('#at_form').submit()
            // })


        })
    </script>
@endpush
