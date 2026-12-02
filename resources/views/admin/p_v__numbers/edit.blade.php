@extends('layouts.app')

@section('content')
    <ol class="breadcrumb">
          <li class="breadcrumb-item">
             <a href="{!! route('admin.pVNumbers.index') !!}">P V  Numbers</a>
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
                              <strong>Edit P V  Numbers</strong>
                          </div>
                          <div class="card-body">
                              {!! Form::model($pVNumbers, ['route' => ['admin.pVNumbers.update', $pVNumbers->id], 'method' => 'patch']) !!}

                              @include('admin.p_v__numbers.fields')

                              {!! Form::close() !!}
                            </div>
                        </div>
                    </div>
                </div>
         </div>
    </div>
@endsection