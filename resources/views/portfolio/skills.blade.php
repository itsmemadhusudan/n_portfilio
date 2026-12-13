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

    <section class="page-body stack-directory">
        <div class="container stack-directory__layout">
            <nav class="stack-toc" aria-label="Technology categories">
                <p class="stack-toc__label">Jump to</p>
                <ul class="stack-toc__list">
                    @foreach ($stackCategories as $cat)
                        <li>
                            <a href="#stack-{{ $cat['id'] }}">{{ $shortLabels[$cat['id']] ?? $cat['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="stack-directory__main">
                @foreach ($stackCategories as $cat)
                    <section class="stack-category" id="stack-{{ $cat['id'] }}">
                        <div class="stack-category__head">
                            <h2 class="section-title" style="font-size:1.35rem">{{ $cat['label'] }}</h2>
                            <p class="muted">{{ $cat['summary'] }}</p>
                        </div>
                        <div class="stack-grid stack-grid--compact">
                            @foreach ($cat['items'] ?? [] as $item)
                                <article class="stack-card stack-card--compact">
                                    <div class="stack-card__top">
                                        <h3>{{ $item['name'] }}</h3>
                                        <span class="stack-card__tag">{{ $shortLabels[$cat['id']] ?? $cat['label'] }}</span>
                                    </div>
                                    <p class="stack-card__desc">{{ $item['description'] }}</p>
                                    @if (! empty($item['slug']))
                                        <a class="stack-card__link" href="{{ route('stack.show', ['slug' => $item['slug']]) }}">View guide</a>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </section>
@endsection
