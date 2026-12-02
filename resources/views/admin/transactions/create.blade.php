@extends('layouts.app')

@section('content')
    <ol class="breadcrumb">
        <li class="breadcrumb-item">
            <a href="{!! route('admin.transactions.index') !!}">Transaction</a>
        </li>
        <li class="breadcrumb-item active">Create</li>
    </ol>

    <div class="alert  alert-dismissible fade show" role="alert" id="message" style="display: none">
        <span id="message-body"><strong>Holy guacamole!</strong> You should check in on some of those fields below.</span>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <div class="container-fluid">
        <div class="animated fadeIn">
            @include('coreui-templates::common.errors')
            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <i class="fa fa-plus-square-o fa-lg"></i>
                            <strong>Create Transaction</strong>
                        </div>
                        <div class="card-body">
                            {!! Form::open(['route' => 'storeTransaction', 'id'=>'transaction_form']) !!}

                            @include('admin.transactions.fields')


                            {!! Form::close() !!}
                            <div class="form-group col-sm-12" id="create-payee" style="display: none">
                                <button class="btn btn-success" id="create-p-btn">Create Payee</button>
                                <a href="{{ route('admin.transactions.index') }}" class="btn btn-danger">Cancel</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <div class="container-fluid" id="payee_container" style="display: none">
        <div class="">
            @include('coreui-templates::common.errors')
            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <i class="fa fa-plus-square-o fa-lg"></i>
                            <strong>Create A New Payee Before Proceeding</strong>
                        </div>
                        <div class="card-body">
                            {!! Form::open(['route' => 'admin.payees.store' , 'id'=>'payee-form']) !!}

                            <div class="form-group col-sm-6">
                                {!! Form::label('name', 'Name:') !!}
                                {!! Form::text('name', null, ['class' => 'form-control']) !!}
                            </div>

                            <!-- Type Field -->
                            <div class="form-group col-sm-6">
                                {!! Form::label('type', 'Type:') !!}
                                {!! Form::select('type', ['STAFF' => 'Staff', 'COMPANY' => 'Company','INDIVIDUAL'=>'Individual','ORGANIZATION'=>'Organization'], null, ['class' => 'form-control']) !!}
                            </div>

                            <!-- Phone Number Field -->
                            <div class="form-group col-sm-6">
                                {!! Form::label('p_phone_number', 'Phone Number:') !!}
                                {!! Form::number('p_phone_number', null, ['class' => 'form-control']) !!}
                            </div>

                            <div class="form-group col-sm-6">
                                {!! Form::label('p_phone_number_2', 'Phone Number 2[Optional]:') !!}
                                {!! Form::number('p_phone_number_2', null, ['class' => 'form-control']) !!}
                            </div>

                            <div class="form-group col-sm-6">
                                {!! Form::label('p_phone_number_3', 'Phone Number 3[Optional]:') !!}
                                {!! Form::number('p_phone_number_3', null, ['class' => 'form-control']) !!}
                            </div>

                            <!-- Submit Field -->
                            <div class="form-group col-sm-12" id="create-p-btn">
                                {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
                                <a href="{{ route('admin.transactions.index') }}" class="btn btn-secondary" id="cancel-btn">Cancel</a>
                            </div>


                            {!! Form::close() !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
