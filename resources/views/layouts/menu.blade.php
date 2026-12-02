@if(\Illuminate\Support\Facades\Auth::user())
    @if(Auth::user()->role->name == 'Admin')
<li class="nav-item">

    <a class="dropdown-btn nav-link">
        <i class="nav-icon icon-settings placement"></i>
        <span>Setup</span>
        <i class="fa fa-caret-down"></i>
    </a>
    <div class="dropdown-container">
        <ul style="list-style: none; padding: 3px; margin: 0">
            <li class="nav-item {{ Request::is('admin/users*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.users.index') }}">
                    <i class="nav-icon icon-user"></i>
                    <span>Users</span>
                </a>
            </li>

            <li class="nav-item {{ Request::is('admin/payees*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.payees.index') }}">
                    <i class="nav-icon icon-people"></i>
                    <span>Payees</span>
                </a>
            </li>

            <li class="nav-item {{ Request::is('admin/banks*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.banks.index') }}">
                    <i class="nav-icon icon-home"></i>
                    <span>Banks</span>
                </a>
            </li>
            <li class="nav-item {{ Request::is('admin/bankBranches*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.bankBranches.index') }}">
                    <i class="nav-icon icon-organization"></i>
                    <span>Bank Branches</span>
                </a>
            </li>
            <li class="nav-item {{ Request::is('admin/branches*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.branches.index') }}">
                    <i class="nav-icon icon-wallet"></i>
                    <span>Branches</span>
                </a>
            </li>
            <li class="nav-item {{ Request::is('admin/bankAccounts*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.bankAccounts.index') }}">
                    <i class="nav-icon icon-notebook"></i>
                    <span>Bank Accounts</span>
                </a>
            </li>

            <li class="nav-item {{ Request::is('admin/references*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.references.index') }}">
                    <i class="nav-icon icon-direction"></i>
                    <span>References</span>
                </a>
            </li>
            <li class="nav-item {{ Request::is('admin/pVNumbers*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.pVNumbers.index') }}">
                    <i class="nav-icon icon-exclamation"></i>
                    <span>P V  Numbers</span>
                </a>
            </li>
            <li class="nav-item {{ Request::is('admin/contacts*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.contacts.index') }}">
                    <i class="nav-icon icon-bubbles"></i>
                    <span>Bank Contacts</span>
                </a>
            </li>
            @if(\Illuminate\Support\Facades\Auth::user())
            @if(Auth::user()->role->name == 'Admin')
            <li class="nav-item {{ Request::is('admin/signatures*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.signatures.index') }}">
                    <i class="nav-icon icon-pencil"></i>
                    <span>Signatures</span>
                </a>
            </li>
             @endif
	     @endif
            @if(\Illuminate\Support\Facades\Auth::user())
                @if(Auth::user()->role->name == 'Admin')
                    <li class="nav-item {{ Request::is('admin/roles*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.roles.index') }}">
                            <i class="nav-icon icon-options"></i>
                            <span>Roles</span>
                        </a>
                    </li>

                @endif
            @endif

            @if(\Illuminate\Support\Facades\Auth::user())
                @if(Auth::user()->role->name == 'Admin')


                    <li class="nav-item {{ Request::is('admin/accountSubs*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.accountSubs.index') }}">
                            <i class="nav-icon icon-layers"></i>
                            <span>Account Subs</span>
                        </a>
                    </li>

                    <li class="nav-item {{ Request::is('admin/financialYears*') ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.financialYears.index') }}">
                            <i class="nav-icon icon-event"></i>
                            <span>Financial Year</span>
                        </a>
                    </li>

                @endif
            @endif

        </ul>
    </div>
</li>
@endif
@endif



<li class="nav-item">
<a class="dropdown-btn nav-link">
    <i class="nav-icon icon-calculator placement"></i>
    <span>Transaction Info</span>
    <i class="fa fa-caret-down"></i>
</a>


<div class="dropdown-container">
    <ul style="list-style: none; padding: 3px; margin: 0">
	@if(Auth::user())
        @if(Auth::user()->role_name == 'Admin'|| Auth::user()->role_name == 'Cash Book Cashier' || Auth::user()->role->name == 'Front Desk Cashier' ||  Auth::user()->role->name == 'Chief Cashier')
        <li class="nav-item ">
            <a class="nav-link" href="{{ route('admin.transactions.index') }}">
                <i class="nav-icon icon-calculator"></i>
                <span>Transactions</span>
            </a>
        </li>
        @endif
        @endif
        @if(\Illuminate\Support\Facades\Auth::user())
            @if(Auth::user()->role->name == 'Chief Cashier' || Auth::user()->role->name == 'Admin')
                <li class="nav-item ">
                    <a class="nav-link" href="{{ route('admin.transactions.pending') }}">
                        <i class="nav-icon icon-hourglass"></i>
                        <span>Pending Trans</span>
                    </a>
                </li>
            @endif
        @endif
        @if(\Illuminate\Support\Facades\Auth::user())
            @if(Auth::user()->role->name == 'Front Desk Cashier' || Auth::user()->role->name == 'Admin')
                <li class="nav-item ">
                    <a class="nav-link" href="{{ route('admin.transactions.complete') }}">
                        <i class="nav-icon icon-speedometer"></i>
                        <span>Pending Trans</span>
                    </a>
                </li>
            @endif
        @endif
    </ul>
</div>
</li>

@if(Auth::user())
@if(Auth::user()->role->name == "Admin" || Auth::user()->role->name == "Front Desk Cashier")
 <li class="nav-item {{ Request::is('admin/payees*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.payees.index') }}">
                    <i class="nav-icon icon-people"></i>
                    <span>Payees</span>
                </a>
 </li>
  <li class="nav-item {{ Request::is('admin/pVNumbers*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('admin.pVNumbers.index') }}">
                    <i class="nav-icon icon-exclamation"></i>
                    <span>P V  Numbers</span>
               </a>
  </li>

 <li class="nav-item {{ Request::is('admin/accountTypes*') ? 'active' : '' }}">
     <a class="nav-link" href="{{ route('admin.accountTypes.index') }}">
         <i class="nav-icon icon-pin"></i>
         <span>Account Types</span>
     </a>
 </li>
@endif
@endif

@if(\Illuminate\Support\Facades\Auth::user())
@if(Auth::user()->role->name == 'Front Desk Cashier' || Auth::user()->role->name == 'Admin')
<li class="nav-item {{ Request::is('genBankAdvice') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.bank.index') }}">
        <i class="nav-icon icon-compass"></i>
        <span>Gen Bank Advice</span>
    </a>
</li>
@endif
@endif

@if(\Illuminate\Support\Facades\Auth::user())
@if(Auth::user()->role->name == 'Chief Cashier' || Auth::user()->role->name == 'Admin' || Auth::user()->role->name =='Front Desk Cashier')
<li class="nav-item {{ Request::is('admin/chequeRecievals*') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.chequeRecievals.index') }}">
        <i class="nav-icon icon-check"></i>
        <span>Cheque Receivables</span>
    </a>
</li>
@endif
@endif



<li class="nav-item {{ Request::is('getSummary') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.report.getSummary') }}">
        <i class="nav-icon icon-support"></i>
        <span>Summary report</span>
    </a>
</li>

@push('scripts')
    <script>
        /* Loop through all dropdown buttons to toggle between hiding and showing its dropdown content - This allows the user to have multiple dropdowns without any conflict */
        var dropdown = document.getElementsByClassName("dropdown-btn");
        var i;

        for (i = 0; i < dropdown.length; i++) {
            dropdown[i].addEventListener("click", function() {
                this.classList.toggle("active");
                var dropdownContent = this.nextElementSibling;
                if (dropdownContent.style.display === "block") {
                    dropdownContent.style.display = "none";
                } else {
                    dropdownContent.style.display = "block";
                }
            });
        }
    </script>
@endpush
<li class="nav-item {{ Request::is('admin/advice*') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.advice.index') }}">
        <i class="nav-icon icon-check"></i>
        <span>Advice</span>
    </a>
</li>


@if(\Illuminate\Support\Facades\Auth::user())

{{--Chief Cashier Approval--}}
@if(\Illuminate\Support\Facades\Auth::user()->role->name == 'Chief Cashier' || \Illuminate\Support\Facades\Auth::user()->role->name == 'Admin'  )
<li class="nav-item {{ Request::is('admin/getCCApprovals') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.approve.getCCApprovals') }}">
        <i class="nav-icon icon-envelope"></i>
        <span>Alerts</span>
    </a>
</li>

<li class="nav-item {{ Request::is('admin/getCCPenApprovals') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.approve.getCCPenApprovals') }}">
        <i class="nav-icon icon-note"></i>
        <span>Approvals</span>
    </a>
</li>


<li class="nav-item {{ Request::is('admin/getDDFApprovals') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.approve.getDDFApprovals') }}">
        <i class="nav-icon icon-note"></i>
        <span>Awaiting Approvals</span>
    </a>
</li>

@endif
@endif

@if(\Illuminate\Support\Facades\Auth::user())
@if(\Illuminate\Support\Facades\Auth::user()->role->name == 'Deputy Director Finance' || \Illuminate\Support\Facades\Auth::user()->role->name == 'Admin'  )
{{--Dep. Director Finance Approval--}}
<li class="nav-item {{ Request::is('admin/getDDFApprovals') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.approve.getDDFApprovals') }}">
        <i class="nav-icon icon-note"></i>
        <span>Approvals</span>
    </a>
</li>
@endif
@endif




@if(Auth::user())
@if(Auth::user()->role->name == 'Admin' || Auth::user()->role->name =='Chief Cashier' || Auth::user()->role->name =='Front Desk Cashier' || Auth::user()->role->name == 'Cash Book Cashier')
<li class="nav-item {{ Request::is('admin/accountBalances*') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.accountBalances.index') }}">
        <i class="nav-icon icon-cursor"></i>
        <span>Account  Balances</span>
    </a>
</li>
@endif
@endif
@if(Auth::user())
@if(Auth::user()->role->name == 'Admin' || Auth::user()->role->name =='Chief Cashier' || Auth::user()->role->name =='Front Desk Cashier' )
<li class="nav-item {{ Request::is('getAccSummary') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.report.getAccSummary') }}">
        <i class="nav-icon icon-energy"></i>
        <span>Acc. Balances report</span>
    </a>
</li>
@endif
@endif

@if(Auth::user())
@if(Auth::user()->role->name == 'Admin' || Auth::user()->role->name == 'Petty Cashier' || Auth::user()->role->name == 'Front Desk Cashier' )
<li class="nav-item {{ Request::is('admin/receiptCodes*') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.receiptCodes.index') }}">
        <i class="nav-icon icon-book-open"></i>
        <span>Receipt Codes</span>
    </a>
</li>
<li class="nav-item {{ Request::is('admin/receipts*') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.receipts.index') }}">
        <i class="nav-icon icon-film"></i>
        <span>Receipts</span>
    </a>
</li>

<li class="nav-item {{ Request::is('admin/receiptIncrements*') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.receiptIncrements.index') }}">
        <i class="nav-icon icon-cursor"></i>
        <span>Receipt Increments</span>
    </a>
</li>
<li class="nav-item {{ Request::is('getReportSummary') ? 'active' : '' }}">
    <a class="nav-link" href="{{ route('admin.report.getReportSummary') }}">
        <i class="nav-icon icon-support"></i>
        <span>Receipt report</span>
    </a>
</li>
@endif
@endif
