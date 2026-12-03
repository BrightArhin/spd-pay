@extends('layouts.app')

@section('content')
     <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('admin.receipts.index') }}">Receipt</a>
            </li>
            <li class="breadcrumb-item active">Detail</li>
     </ol>
     <div class="container-fluid">
          <div class="animated fadeIn">
                 @include('coreui-templates::common.errors')
                 <div class="row">
                     <div class="col-lg-12">
                         <div class="card">
                             <div class="card-header">
                                 <strong>Details</strong>
                                  <a href="{{ route('admin.receipts.index') }}" class="btn btn-light">Back</a>
                                  <a href="{{ route('admin.receipts.print', $receipt->id) }}" target="_blank" rel="noopener" class="btn btn-primary"><i class="fa fa-print"></i> Print receipt</a>
                                  @if((int) $receipt->print_count > 0)
                                      <small class="text-muted ml-2">Printed {{ $receipt->print_count }} {{ \Illuminate\Support\Str::plural('time', (int) $receipt->print_count) }}@if($receipt->last_printed_at), last on {{ \Illuminate\Support\Carbon::parse($receipt->last_printed_at)->format('j M Y, H:i') }}@endif</small>
                                  @endif
                             </div>
                             <div class="card-body">
                                 @include('admin.receipts.show_fields')
                             </div>
                         </div>
                     </div>
                 </div>
          </div>
    </div>
@endsection
