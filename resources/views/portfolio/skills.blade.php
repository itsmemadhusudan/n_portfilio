@extends('layouts.app')

@php
    $shortLabels = [
        'frontend' => 'Frontend',
        'backend' => 'Backend',
        'database' => 'Database',
        'mobile' => 'Mobile',
        'desktop' => 'Desktop',
        'devops' => 'DevOps',
        'auth' => 'Auth',
        'api' => 'APIs',
        'orm' => 'ORM',
        'testing' => 'Testing',
        'vcs' => 'Version Control',
        'monitoring' => 'Monitoring',
        'queues' => 'Queues',
        'search' => 'Search',
        'design' => 'UI/UX',
    ];
@endphp

@section('content')
    <x-page-header
        eyebrow="Technology Stack"
        :title="$seo['h1']"
        :subtitle="$technologyStack['intro'] ?? 'Explore the technologies, frameworks, tools and platforms used to build modern digital products.'"
    />

    <section class="page-body">
        <div class="container">
            @foreach ($stackCategories as $cat)
                <section class="stack-category" id="stack-{{ $cat['id'] }}">
                    <div class="stack-category__head">
                        <h2 class="section-title" style="font-size:1.35rem">{{ $cat['label'] }}</h2>
                        <p class="muted">{{ $cat['summary'] }}</p>
                    </div>
                    <div class="stack-grid">
                        @foreach ($cat['items'] ?? [] as $item)
                            <article class="stack-card">
                                <div class="stack-card__top">
                                    <h3>{{ $item['name'] }}</h3>
                                    <span class="stack-card__tag">{{ $shortLabels[$cat['id']] ?? $cat['label'] }}</span>
                                </div>
                                <p class="stack-card__desc">{{ $item['description'] }}</p>
                                <dl class="stack-card__meta">
                                    <div>
                                        <dt>Purpose</dt>
                                        <dd>{{ $item['purpose'] }}</dd>
                                    </div>
                                    <div>
                                        <dt>Key advantage</dt>
                                        <dd>{{ $item['advantage'] }}</dd>
                                    </div>
                                </dl>
                                @if (! empty($item['slug']))
                                    <a class="stack-card__link" href="{{ route('stack.show', ['slug' => $item['slug']]) }}">View guide</a>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </section>
@endsection
