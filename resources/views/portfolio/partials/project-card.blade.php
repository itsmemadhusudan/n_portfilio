@php
    $skillMap = $skillMap ?? [];
    $tech = $project['tech'] ?? [];
@endphp
<article class="ui-card project-card">
    <div class="project-card__top">
        <p class="eyebrow" style="margin-bottom:.35rem">{{ $project['tag'] ?? strtoupper($project['type'] ?? 'PROJECT') }}</p>
        @if (! empty($project['period']))
            <span class="project-card__period">{{ $project['period'] }}</span>
        @endif
    </div>
    <h3>
        <a href="{{ route('projects.show', $project['slug']) }}">{{ $project['name'] }}</a>
    </h3>
    <p style="margin:.45rem 0 .9rem">{{ $project['summary'] ?? $project['desc'] }}</p>
    @if (! empty($project['role']))
        <p class="project-card__role">{{ $project['role'] }}</p>
    @endif
    <div class="chip-row" style="margin: .75rem 0 1rem">
        @foreach (array_slice($tech, 0, 4) as $slug)
            @php $skill = $skillMap[$slug] ?? null; @endphp
            @if ($skill)
                <a href="{{ route('projects', ['tech' => $slug]) }}" class="chip">{{ $skill['name'] }}</a>
            @else
                <span class="chip">{{ $slug }}</span>
            @endif
        @endforeach
    </div>
    <a href="{{ route('projects.show', $project['slug']) }}" class="btn btn--primary" style="min-height:40px;padding:.45rem 1rem;font-size:.88rem">View case study</a>
</article>
