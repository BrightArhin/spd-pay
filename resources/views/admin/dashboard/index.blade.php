@extends('layouts.app')

@section('content')

    <div class="section-features">
        @if(Auth::user())
        @if(Auth::user()->role->name == 'Chief Cashier' || Auth::user()->role->name == 'Admin' )
            <div class="gutter">

            <div class="col-1-of-3">
                <a href="{{route('admin.transactions.pending') }}" class="btn-card">
                    <div class="feature-box" id="f8">
                        <span class="material-icons">hourglass_bottom</span>
                        <div class="span_container"><span class="numbers">{{$cashier_pending_transaction}}</span>
                        </div>
                        <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">Pending Transactions</h3></div>

                    </div>
                </a>
            </div>

            <div class="col-1-of-3">
                <a href="{{ route('admin.approve.getCCPenApprovals') }}" class="btn-card">
                    <div class="feature-box" id="f9">
                        <span class="material-icons">edit</span>
                        <div class="span_container"><span class="numbers">{{$cc_approvals}}</span></div>
                        <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">Pending Approvals</h3></div>

                    </div>
                </a>
            </div>

            <div class="col-1-of-3">
                <a href="{{route('admin.approve.getCCApprovals') }}" class="btn-card">
                    <div class="feature-box" id="f10">
                        <span class="material-icons">quickreply</span>
                        <div class="span_container"><span class="numbers">{{$cc_alerts}}</span></div>
                        <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">Alerts</h3></div>

                    </div>
                </a>
            </div>


        </div>
        @endif
        @endif
        <div class="gutter">
	   @if(Auth::user())
           @if(Auth::user()->role->name == 'Accounts Manager' || Auth::user()->role->name == 'Admin')
            <div class="col-1-of-3">
                <a href="{{ route('admin.approve.getDDFApprovals') }}" class="btn-card">
                    <div class="feature-box" id="f9">
                        <span class="material-icons">edit</span>
                        <div class="span_container"><span class="numbers">{{$ddf_approvals}}</span></div>
                        <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">Pending Approvals</h3></div>

                    </div>
                </a>
            </div>
            @elseif(Auth::user()->role->name == 'Front Desk Cashier' || Auth::user()->role->name == 'Admin')
                <div class="col-1-of-3">
                        <a href="{{ route('admin.transactions.complete') }}" class="btn-card">
                            <div class="feature-box" id="f1">
                                <span class="material-icons">hourglass_bottom</span>
                                <div class="span_container"><span class="numbers">{{$fd_pending_transactions}}</span></div>
                                <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">Pending
                                        Transactions</h3></div>

                            </div>
                        </a>
                </div>
            
                <div class="col-1-of-3">
                    <a href="/admin/banks" class="btn-card">
                        <div class="feature-box" id="f5">
                            <i class="material-icons">apartment</i>
                            <div class="span_container"><span class="numbers">{{$total_banks}}</span></div>
                            <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">banks</h3>
                            </div>

                        </div>
                    </a>
                </div>
            @endif
           @endif
            <div class="col-1-of-3">
                <a href="/admin/chequeRecievals" class="btn-card">
                    <div class="feature-box" id="f3">
                        <i class="material-icons">receipt_long</i>
                        <div class="span_container"><span class="numbers">{{$total_cheques_disbursed}}</span></div>
                        <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">cheques disbursed</h3></div>
                    </div>
                </a>
            </div>

              <div class="col-1-of-3">
                  <a href="/admin/payees" class="btn-card">
                      <div class="feature-box" id="f4">
                          <i class="material-icons">request_quote</i>

                          <div class="span_container"><span class="numbers">{{$total_payees}}</span></div>

                          <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">payees</h3>
                          </div>
                      </div>
                  </a>
              </div>

        </div>

        <br>
        <div class="gutter">






            <div class="col-1-of-3">
                <a href="/admin/banks" class="btn-card">
                    <div class="feature-box" id="f6">
                        
                        
			<span class="material-icons">apartment</span>
                        <div class="banks">
                            <div class="span_container"><span class="numbers">{{$total_banks}}</span></div>
                            <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">Banks</h3></div>
                        </div>

			<div class="span_container"><span class="numbers">{{$total_accounts}}</span></div>
                        <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">Bank
                                Accounts</h3></div>

                    </div>
                </a>
            </div>
		@if(Auth::user())
		@if(\Illuminate\Support\Facades\Auth::user()->role->name == 'Admin')
        
            <div class="col-1-of-3">
                <a href="/admin/users" class="btn-card">
                    <div class="feature-box" id="f7">
                        <i class="material-icons">group</i>
                        <div class="span_container"><span class="numbers">{{$total_users}}</span></div>
                        <div class="heading_container"><h3 class="heading-tertiary u-margin-bottom-small">users</h3>
                        </div>

                    </div>
                </a>
            </div>
        
	@endif
	@endif
        </div>


    </div>

@endsection
