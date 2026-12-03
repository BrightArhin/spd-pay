@php
    $navUser = Auth::user();
    $navSections = \App\Support\Navigation::for($navUser);
    $navRole = optional(optional($navUser)->role)->name;
@endphp
<div class="sidebar spd-sidebar">
    <nav class="sidebar-nav" aria-label="Main">
        <ul class="nav">
            @foreach($navSections as $section)
                @if($section['title'])
                    <li class="nav-title">{{ $section['title'] }}</li>
                @endif
                @foreach($section['items'] as $item)
                    @if(!empty($item['children']))
                        <li class="nav-item nav-dropdown {{ $item['active'] ? 'open' : '' }}">
                            <a class="nav-link nav-dropdown-toggle" href="#" data-tour="{{ $item['label'] }}">
                                <i class="nav-icon material-icons" aria-hidden="true">{{ $item['icon'] }}</i>
                                <span class="spd-nav-text" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                            </a>
                            <ul class="nav-dropdown-items">
                                @foreach($item['children'] as $child)
                                    <li class="nav-item">
                                        <a class="nav-link {{ $child['active'] ? 'active' : '' }}" href="{{ $child['href'] }}"
                                           @if($child['active']) aria-current="page" @endif>
                                            <span class="spd-nav-text" title="{{ $child['label'] }}">{{ $child['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link {{ $item['active'] ? 'active' : '' }}" href="{{ $item['href'] }}"
                               @if($item['active']) aria-current="page" @endif>
                                <i class="nav-icon material-icons" aria-hidden="true">{{ $item['icon'] }}</i>
                                <span class="spd-nav-text" title="{{ $item['label'] }}">{{ $item['label'] }}</span>
                                @if($item['badge'])
                                    <span class="spd-nav-badge" aria-label="{{ $item['badge'] }} waiting">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endif
                @endforeach
            @endforeach
        </ul>
    </nav>

    @if($navUser)
        <div class="sidebar-footer spd-side-user">
            <span class="spd-side-user__role">
                <small>Signed in as</small>
                <strong title="{{ $navRole }}">{{ $navRole }}</strong>
            </span>
            <button type="submit" form="logout-form" class="spd-side-user__out" title="Sign out" aria-label="Sign out">
                <i class="material-icons" aria-hidden="true">logout</i>
            </button>
        </div>
    @endif

    <button class="sidebar-minimizer brand-minimizer" type="button" aria-label="Collapse sidebar"></button>
</div>
