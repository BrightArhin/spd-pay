@extends('layouts.app')

@section('content')
    <div class="spd-page guide" id="guide_top">
        <header class="spd-page__head">
            <div class="spd-page__titles">
                <h1>User guide</h1>
                <p>How to do everything in SPD PAY, step by step.</p>
            </div>
            <div class="guide-head-actions">
                <a href="{{ route('home', ['tour' => 1]) }}" class="btn btn-light guide-print">
                    <i class="material-icons" aria-hidden="true">explore</i> Take the tour
                </a>
                <button type="button" class="btn btn-light guide-print" data-guide-print>
                    <i class="material-icons" aria-hidden="true">print</i> Print guide
                </button>
            </div>
        </header>

        <section class="guide-welcome">
            <div class="guide-welcome__intro">
                <span class="guide-welcome__badge" aria-hidden="true"><i class="material-icons">menu_book</i></span>
                <div>
                    <h2>Hello {{ \Illuminate\Support\Str::before(Auth::user()->name . ' ', ' ') }}.</h2>
                    <p>
                        You're signed in as <b>{{ $role ?? 'a user' }}</b>.
                        Start with <a href="#payment-journey">The journey of a payment</a>: it shows how everything fits together.
                        Then use the list on the left, or the search box, to find what you need.
                    </p>
                </div>
            </div>
            @if($jobs)
                <div class="guide-jobs">
                    <h3>Your jobs</h3>
                    <ol>
                        @foreach($jobs as $id => $title)
                            <li><a href="#{{ $id }}">{{ $title }}</a></li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </section>

        <div class="guide-layout">
            <nav class="guide-toc" aria-label="Guide contents">
                <label class="guide-search">
                    <i class="material-icons" aria-hidden="true">search</i>
                    <input type="search" id="guide_search" placeholder="Search the guide…" aria-label="Search the guide" autocomplete="off">
                </label>
                <p class="guide-search__none" id="guide_none" hidden>Nothing matches. Try a simpler word, such as “cheque” or “receipt”.</p>
                @foreach($chapters as $chapterId => $chapter)
                    <div class="guide-toc__chapter" data-toc-chapter="{{ $chapterId }}">
                        <p class="guide-toc__title"><i class="material-icons" aria-hidden="true">{{ $chapter['icon'] }}</i>{{ $chapter['title'] }}</p>
                        <ul>
                            @foreach($chapter['topics'] as $id => [$title, $roles])
                                <li data-topic-link="{{ $id }}"><a href="#{{ $id }}">{{ $title }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="guide-content">
                @foreach($chapters as $chapterId => $chapter)
                    <section class="guide-chapter" data-chapter="{{ $chapterId }}" aria-labelledby="chapter_{{ $chapterId }}">
                        <h2 class="guide-chapter__title" id="chapter_{{ $chapterId }}">
                            <i class="material-icons" aria-hidden="true">{{ $chapter['icon'] }}</i>{{ $chapter['title'] }}
                        </h2>
                        @foreach($chapter['topics'] as $id => [$title, $roles])
                            <article class="guide-topic" id="{{ $id }}">
                                <header class="guide-topic__head">
                                    <h3>{{ $title }}</h3>
                                    <p class="guide-topic__who">
                                        <span class="guide-topic__who-label">Who does this:</span>
                                        @if($roles === null)
                                            <span class="guide-who">Everyone</span>
                                        @else
                                            @foreach($roles as $who)
                                                <span class="guide-who {{ $who === $role || ($who === \App\Support\Guide::FINANCE && $role === 'Accounts Manager') ? 'is-you' : '' }}">{{ $who }}</span>
                                            @endforeach
                                        @endif
                                    </p>
                                </header>
                                <div class="guide-topic__body">
                                    @include('guide.topics.' . $id)
                                </div>
                                <a href="#guide_top" class="guide-topic__top">Back to top</a>
                            </article>
                        @endforeach
                    </section>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var input = document.getElementById('guide_search');
            var none = document.getElementById('guide_none');
            var topics = Array.prototype.slice.call(document.querySelectorAll('.guide-topic'));
            topics.forEach(function (t) { t._text = t.textContent.replace(/\s+/g, ' ').toLowerCase(); });

            function filter() {
                var words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
                var shown = 0;
                topics.forEach(function (t) {
                    var match = words.every(function (w) { return t._text.indexOf(w) !== -1; });
                    t.hidden = !match;
                    document.querySelector('[data-topic-link="' + t.id + '"]').hidden = !match;
                    if (match) shown++;
                });
                document.querySelectorAll('.guide-chapter').forEach(function (c) {
                    var visible = !!c.querySelector('.guide-topic:not([hidden])');
                    c.hidden = !visible;
                    document.querySelector('[data-toc-chapter="' + c.getAttribute('data-chapter') + '"]').hidden = !visible;
                });
                none.hidden = shown > 0;
            }
            input.addEventListener('input', filter);
            input.addEventListener('keydown', function (e) { if (e.key === 'Escape') { input.value = ''; filter(); } });

            // Highlight the topic being read in the contents list.
            if ('IntersectionObserver' in window) {
                var links = {};
                document.querySelectorAll('[data-topic-link]').forEach(function (li) { links[li.getAttribute('data-topic-link')] = li; });
                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (e) {
                        if (!e.isIntersecting) return;
                        Object.keys(links).forEach(function (id) { links[id].classList.toggle('is-current', id === e.target.id); });
                    });
                }, { rootMargin: '-15% 0px -75% 0px' });
                topics.forEach(function (t) { observer.observe(t); });
            }

            document.querySelector('[data-guide-print]').addEventListener('click', function () {
                input.value = '';
                filter();
                window.print();
            });
        })();
    </script>
@endpush
