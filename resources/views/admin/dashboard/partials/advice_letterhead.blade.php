{{-- Bank advice letterhead: left block left-aligned, centre block centred, right block left-aligned against the right margin.
     Optional: $reference (advice reference), $date (formatted advice date; defaults to today). --}}
<header class="spd-letterhead">
    <div class="spd-letterhead__left">
        <img class="spd-letterhead__logo" src="{{ asset('img/spd.png') }}" alt="Seed Production Division">
        <p class="spd-letterhead__label">IN YOUR REPLY</p>
        <p class="spd-letterhead__label">PLEASE QUOTE: <span class="spd-letterhead__value" id="refcode">{{ $reference ?? '' }}</span></p>
    </div>

    <div class="spd-letterhead__center">
        <h3 class="spd-letterhead__org">SEED PRODUCTION DIVISION</h3>
        <p class="spd-letterhead__parent">(COCOBOD)</p>
    </div>

    <div class="spd-letterhead__right">
        <p>P.O.Box 3197</p>
        <p>Accra - Ghana</p>
        <p>Tel: 233-302-661236</p>
        <p>Fax: 233-32-668698</p>
        <p>Email: info.spd@cocobod.gh</p>
        <p class="spd-letterhead__date"><span class="spd-letterhead__label">DATE</span> <span class="spd-letterhead__value" id="advice_date">{{ $date ?? \Illuminate\Support\Carbon::now()->isoFormat('DD-MMMM-YYYY') }}</span></p>
    </div>
</header>
