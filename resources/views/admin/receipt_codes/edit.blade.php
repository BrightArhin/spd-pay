@extends('layouts.app')

@section('content')
    <ol class="breadcrumb">
          <li class="breadcrumb-item">
             <a href="{!! route('admin.receiptCodes.index') !!}">Receipt Codes</a>
          </li>
          <li class="breadcrumb-item active">Edit</li>
        </ol>
    <div class="container-fluid">
         <div class="animated fadeIn">
             @include('coreui-templates::common.errors')
             <div class="row">
                 <div class="col-lg-12">
                      <div class="card">
                          <div class="card-header">
                              <i class="fa fa-edit fa-lg"></i>
                              <strong>Edit Receipt Codes</strong>
                          </div>
                          <div class="card-body">
                              {!! Form::model($receiptCodes, ['route' => ['admin.receiptCodes.update', $receiptCodes->id], 'method' => 'patch']) !!}

                              @include('admin.receipt_codes.fields')

                              {!! Form::close() !!}
                            </div>
                        </div>
                    </div>
                </div>
         </div>
    </div>
@endsection