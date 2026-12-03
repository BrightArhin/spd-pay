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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
