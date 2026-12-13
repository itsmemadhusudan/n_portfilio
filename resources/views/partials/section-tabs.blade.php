@php
    $tabs = $portfolio['section_tabs'] ?? [];
    $activeKey = $pageKey ?? null;
    $show = collect($tabs)->contains(fn ($tab) => in_array($activeKey, $tab['keys'] ?? [], true));
@endphp
@if ($show && count($tabs))
    <nav class="section-tabs" aria-label="Site sections">
        <div class="container section-tabs__inner">
            @foreach ($tabs as $tab)
                @php $isActive = in_array($activeKey, $tab['keys'] ?? [], true); @endphp
                <a
                    href="{{ route($tab['route']) }}"
                    class="section-tabs__link{{ $isActive ? ' is-active' : '' }}"
                    @if ($isActive) aria-current="page" @endif
                >{{ $tab['label'] }}</a>
            @endforeach
        </div>
    </nav>
@endif
