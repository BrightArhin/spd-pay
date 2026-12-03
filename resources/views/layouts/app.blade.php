<!DOCTYPE html>
<html>
<head>
{{--    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">--}}
    <meta charset="UTF-8">
    <title>{{config('app.name')}}</title>
    <meta content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no' name='viewport'>   
 <!-- Bootstrap 4.1.1 -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.2.1/css/bootstrap.min.css" integrity="sha384-GJzZqFGwb1QTTN6wy59ffF1BuGJpLSa9DkKMp0DgiMDm4iYMj70gZWKYbI706tWS" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datetimepicker/4.17.47/css/bootstrap-datetimepicker.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@coreui/coreui@2.1.16/dist/css/coreui.min.css">
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@icon/coreui-icons-free@1.0.1-alpha.1/coreui-icons-free.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/css/alertify.min.css"/>
    <!-- Default theme -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/css/themes/default.min.css"/>
    <!-- Semantic UI theme -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/css/themes/semantic.min.css"/>
    <!-- Bootstrap theme -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/css/themes/bootstrap.min.css"/>

    <link rel="stylesheet" href="{{asset('css/html5-simple-date-input-polyfill.css')}}" />

     <!-- PRO version // if you have PRO version licence than remove comment and use it. -->
    {{--<link rel="stylesheet" href="https://unpkg.com/@coreui/icons@1.0.0/css/brand.min.css">--}}
    {{--<link rel="stylesheet" href="https://unpkg.com/@coreui/icons@1.0.0/css/flag.min.css">--}}
     <!-- PRO version -->
    <link rel="stylesheet" href="{{asset('css/styles.css')}}">
    <link rel="stylesheet" href="{{asset('css/styling.css')}}">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Fahkwang:ital,wght@1,300&display=swap" rel="stylesheet">
    <link href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/simple-line-icons/2.4.1/css/simple-line-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flag-icon-css/3.3.0/css/flag-icon.min.css">
    <link rel="icon" href="{{asset('img/spd-pay-logo.png')}}" type="image/png"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    @yield('css')
    <link rel="stylesheet" href="{{asset('css/spd-tokens.css')}}">
    <link rel="stylesheet" href="{{ asset('css/spd-app.css') }}?v={{ @filemtime(public_path('css/spd-app.css')) }}">



</head>
@php $spdEmbed = request()->boolean('modal') || request()->header('Sec-Fetch-Dest') === 'iframe'; @endphp
<body class="app {{ $spdEmbed ? 'spd-embed' : 'header-fixed sidebar-fixed aside-menu-fixed sidebar-lg-show' }}">

<div class="modal fade" id="PV_Modal" tabindex="-1" role="dialog" aria-labelledby="PV_ModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="PV_ModalLabel">PV Code Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div id="modalBody" class="modal-body">
                <p id="code"></p>
                <p id="cheq_no"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" onclick="functionPrint()" class="btn btn-primary">Print</button>
            </div>
        </div>
    </div>
</div>

@unless($spdEmbed)
<header class="app-header navbar">
    <button class="navbar-toggler sidebar-toggler d-lg-none mr-auto" type="button" data-toggle="sidebar-show">
        <span class="navbar-toggler-icon"></span>
    </button>
    <a class="navbar-brand" href="{{route('home')}}" aria-label="SPD PAY dashboard">
        <span class="navbar-brand-full spd-brand">
            <img src="{{asset('img/spd-pay-logo.png')}}" width="34" height="34" alt="">
            <span class="spd-brand__name">SPD <b>PAY</b></span>
        </span>
        <img class="navbar-brand-minimized" src="{{asset('img/spd-pay-logo.png')}}" width="32"
             height="32" alt="SPD PAY">
    </a>
    <button class="navbar-toggler sidebar-toggler d-md-down-none" type="button" data-toggle="sidebar-lg-show">
        <span class="navbar-toggler-icon"></span>
    </button>

    <ul class="nav navbar-nav ml-auto">
        @if(Auth::user())
        @php
            $spdUser = Auth::user();
            $spdInitials = collect(preg_split('/\s+/', trim($spdUser->name)))
                ->filter()->take(2)
                ->map(function ($part) { return mb_strtoupper(mb_substr($part, 0, 1)); })
                ->implode('');
        @endphp
        <li class="nav-item dropdown">
            <a class="nav-link spd-user" data-toggle="dropdown" href="#" role="button"
               aria-haspopup="true" aria-expanded="false">
                <span class="spd-user__avatar" aria-hidden="true">{{ $spdInitials }}</span>
                <span class="spd-user__text d-none d-sm-block">
                    <strong>{{ $spdUser->name }}</strong>
                    <small>{{ optional($spdUser->role)->name }}</small>
                </span>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                <div class="dropdown-header">Signed in as<br><strong>{{ $spdUser->email }}</strong></div>
                <a href="{{ route('guide') }}" class="dropdown-item">
                    <i class="fa fa-book"></i> User guide
                </a>
                <a href="{{ route('home', ['tour' => 1]) }}" class="dropdown-item">
                    <i class="fa fa-compass"></i> Take the tour
                </a>
                @if(\App\Http\Controllers\Admin\SignaturesController::isSigner($spdUser))
                    <a href="{{ route('mySignature.show') }}" class="dropdown-item">
                        <i class="fa fa-pencil"></i> My signature
                    </a>
                @endif
                <a href="{{ url('/logout') }}" class="dropdown-item"
                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fa fa-sign-out"></i> Sign out
                </a>
                <form id="logout-form" action="{{ url('/logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            </div>
        </li>
        @endif
    </ul>
</header>
@endunless

<div class="app-body">
    @unless($spdEmbed) @include('layouts.sidebar') @endunless
    <main class="main">
        @yield('content')
    </main>
</div>
@unless($spdEmbed)
<footer class="app-footer">
    <div>
        <strong>SPD PAY</strong>
        <span>&middot; Seed Production Division</span>
    </div>
    <div class="ml-auto">
        <span>&copy; {{ date('Y') }} Information Systems Unit</span>
    </div>
</footer>
@endunless
<div class="overlay">

</div>

<script>
    let all_trans ={}
    function receipt(){

        var blur = document.getElementById('blur');
        blur.classList.toggle('active');
        var popup = document.getElementById('popup');
        popup.classList.toggle('active');
        var control_btn = document.getElementById('control_btn');
        control_btn.classList.toggle('active');

        $('#r_num').text($('#receipt_number').val())
        $('#r_name').text($('#payee').val())
        $('.r_amount_in_words').text($('#amount_in_words').val())
        $('.r_description').text($('#remark').val())
        if($('#payment_mode').val() === 'CHEQUE'){
            $('.r_cheque_num').text($('#cheque_no').val())
        }else{
            $('.r_cheque_num').text('CASH')
        }
        $('#r_date').val($('#receipt_date').val())
        $('#r_amount_figures').text(new Intl.NumberFormat('en-GH',{maximumFractionDigits:    2}).format( parseFloat($('#amount').val()).toFixed(2)))
       $('.receipt_body').show()
    }

    function logValue(element){
        if (element.checked) {
            all_trans[element.id] = element.id
        } else {
            delete all_trans[element.id]
        }
    }
    function return_all_trans() {
         return all_trans
    }


</script>

</body>
<!-- jQuery 3.1.1 -->
<script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
<script src="{{asset('js/jQuery.print.js')}}"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.22/pdfmake.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.5.3/jspdf.min.js"></script>
{{--<script type="text/javascript" src="https://unpkg.com/html2canvas@1.0.0-rc.7/dist/html2canvas.js"></script>--}}
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/0.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.9/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.2.1/js/bootstrap.min.js" integrity="sha384-B0UglyR+jN6CkvvICOB2joaf5I4l3gm9GU6Hc1og6Ls7i6U/mkkaduKaBhlAXv9k" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.20.1/moment.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datetimepicker/4.17.37/js/bootstrap-datetimepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@coreui/coreui@2.1.16/dist/js/coreui.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/alertify.min.js"></script>
<script src="{{asset('js/html5-simple-date-input-polyfill.min.js')}}"></script>
<script>
    alertify.defaults.glossary.title="Message"
</script>
<script src="{{asset('js/xlsx.core.min.js')}}"></script>
<script src="{{asset('js/FileSaver.js')}}"></script>
<script src="{{asset('js/tableexport.js')}}"></script>

<script src="{{asset('js/printThis.js')}}"></script>
<script src="{{ asset('js/spd-table-search.js') }}?v={{ @filemtime(public_path('js/spd-table-search.js')) }}"></script>
<script src="{{ asset('js/spd-list.js') }}?v={{ @filemtime(public_path('js/spd-list.js')) }}"></script>
@php $spdModalJs = $spdEmbed ? 'js/spd-modal-frame.js' : 'js/spd-modal.js'; @endphp
<script src="{{ asset($spdModalJs) }}?v={{ @filemtime(public_path($spdModalJs)) }}"></script>
{{-- Welcome tour: on the dashboard the first time someone signs in, or when they ask for it (?tour=1). --}}
@if(!$spdEmbed && Auth::check() && request()->routeIs('home') && (is_null(Auth::user()->tour_seen_at) || request()->boolean('tour')))
    @php
        $spdTour = [
            'steps' => \App\Support\Tour::stepsFor(Auth::user()),
            'seenUrl' => route('tour.seen'),
            'guideUrl' => route('guide'),
            'token' => csrf_token(),
        ];
    @endphp
    <script>window.SPD_TOUR = {!! json_encode($spdTour, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};</script>
    <script src="{{ asset('js/spd-tour.js') }}?v={{ @filemtime(public_path('js/spd-tour.js')) }}"></script>
@endif
<script>

$(document).ready(function(){

if ($.fn.dataTable) {
    $.fn.dataTable.ext.errMode = 'none';
}

})

</script>

@stack('scripts')

</html>
