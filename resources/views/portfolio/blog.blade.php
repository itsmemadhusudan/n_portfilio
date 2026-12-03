@extends('layouts.app')

@section('content')
    <x-page-header
        eyebrow="Blog"
        :title="$seo['h1']"
        subtitle="Practical notes on PHP, Laravel, MySQL and REST API development from Madhusudan Timalsina, a PHP and backend developer in Nepal."
    />

    <section class="page-body stack-guide">
        <div class="container">
            @if (count($posts))
                <div class="card-grid">
                    @foreach ($posts as $post)
                        <article class="ui-card">
                            <p class="eyebrow" style="margin-bottom:.35rem">
                                <time datetime="{{ $post['date'] }}">{{ \Illuminate\Support\Carbon::parse($post['date'])->format('M j, Y') }}</time>
                                @if (! empty($post['read_time'])) · {{ $post['read_time'] }} @endif
                            </p>
                            <h2 style="margin:.25rem 0 .5rem;font-size:1.2rem"><a href="{{ route('blog.show', $post['slug']) }}">{{ $post['title'] }}</a></h2>
                            <p style="margin:0 0 1rem">{{ $post['description'] }}</p>
                            <a href="{{ route('blog.show', $post['slug']) }}" class="btn btn--primary" style="min-height:40px;padding:.45rem 1rem;font-size:.88rem">Read article</a>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="ui-card"><p>The first articles are on the way.</p></div>
            @endif

            @if (count($drafts))
                <h2 class="section-title" style="font-size:1.2rem;margin-top:2.5rem">Coming next</h2>
                <ul style="margin:.75rem 0 0;padding-left:1.2rem;color:var(--text-muted)">
                    @foreach ($drafts as $draft)
                        <li>{{ $draft['title'] }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="about-actions" style="margin-top:2rem">
                <x-button :href="route('services')" variant="primary">PHP &amp; backend services</x-button>
                <x-button :href="route('contact')" variant="ghost">Get in touch</x-button>
            </div>
        </div>
    </section>
@endsection
