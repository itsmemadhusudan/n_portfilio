@extends('layouts.app')

@section('content')
    <x-page-header
        eyebrow="Blog"
        :title="$seo['h1']"
        :subtitle="$post['description']"
    />

    <section class="page-body stack-guide">
        <div class="container">
            <p class="muted" style="margin-bottom:1rem">
                By {{ $portfolio['full_name'] }} ·
                <time datetime="{{ $post['date'] }}">{{ \Illuminate\Support\Carbon::parse($post['date'])->format('F j, Y') }}</time>
                @if (! empty($post['read_time'])) · {{ $post['read_time'] }} @endif
            </p>

            <article class="ui-card prose-block" style="margin-bottom:1.5rem">
                @foreach ($post['intro'] ?? [] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach

                @foreach ($post['sections'] as $section)
                    <section>
                        <h2>{{ $section['heading'] }}</h2>
                        @foreach ($section['paragraphs'] ?? [] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                        @if (! empty($section['bullets']))
                            <ul>
                                @foreach ($section['bullets'] as $bullet)
                                    <li>{{ $bullet }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if (! empty($section['code']))
                            <pre style="overflow-x:auto;padding:1rem;border-radius:var(--radius);background:var(--bg-light);border:1px solid var(--border);font-size:.85rem;line-height:1.5"><code>{{ $section['code'] }}</code></pre>
                        @endif
                        @foreach ($section['after'] ?? [] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </section>
                @endforeach
            </article>

            @if (! empty($post['related_stack']))
                <h2 class="section-title" style="font-size:1.2rem">Related stack</h2>
                <div class="chip-row" style="margin:.75rem 0 1.5rem">
                    @foreach ($post['related_stack'] as $slug)
                        @php $skill = $skillMap[$slug] ?? null; @endphp
                        @if ($skill)
                            <x-skill-badge
                                :name="$skill['name']"
                                :slug="$skill['slug']"
                                :proficiency="$skill['proficiency'] ?? 'proficient'"
                            />
                        @endif
                    @endforeach
                </div>
            @endif

            @if (count($morePosts))
                <h2 class="section-title" style="font-size:1.2rem">More articles</h2>
                <div class="chip-row" style="margin:.75rem 0 1.5rem">
                    @foreach ($morePosts as $other)
                        <a class="chip" href="{{ route('blog.show', $other['slug']) }}">{{ $other['title'] }}</a>
                    @endforeach
                </div>
            @endif

            <div class="about-actions">
                <x-button :href="route('services.show', 'database-design-and-development')" variant="primary">Database design services</x-button>
                <x-button :href="route('blog')" variant="ghost">All articles</x-button>
                <x-button :href="route('contact')" variant="ghost">Hire a PHP developer</x-button>
            </div>
        </div>
    </section>
@endsection
