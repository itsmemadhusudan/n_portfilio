@extends('layouts.app')

@section('content')
    <x-page-header
        eyebrow="Case study"
        :title="$project['name']"
        :subtitle="$project['summary'] ?? $project['desc']"
    />

    <section class="page-body case-study">
        <div class="container case-study__layout">
            <aside class="case-study__aside">
                <dl class="case-study__meta">
                    @if (! empty($project['role']))
                        <div>
                            <dt>Role</dt>
                            <dd>{{ $project['role'] }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>Type</dt>
                        <dd>{{ ucfirst($project['type'] ?? 'project') }}</dd>
                    </div>
                    @if (! empty($project['period']))
                        <div>
                            <dt>Timeline</dt>
                            <dd>{{ $project['period'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($project['tag']))
                        <div>
                            <dt>Focus</dt>
                            <dd>{{ $project['tag'] }}</dd>
                        </div>
                    @endif
                </dl>

                @if (! empty($project['stack']))
                    <div class="case-study__aside-block">
                        <p class="eyebrow">Stack</p>
                        <div class="chip-row">
                            @foreach ($project['stack'] as $item)
                                <span class="chip">{{ $item }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="case-study__aside-actions">
                    <a href="{{ route('projects') }}" class="btn btn--ghost" style="width:100%">All case studies</a>
                    @if (! empty($project['live_url']))
                        <a href="{{ $project['live_url'] }}" class="btn btn--primary" style="width:100%" target="_blank" rel="noopener noreferrer">Live site</a>
                    @endif
                    @if (! empty($project['repo_url']))
                        <a href="{{ $project['repo_url'] }}" class="btn btn--ghost" style="width:100%" target="_blank" rel="noopener noreferrer">Source</a>
                    @endif
                    <a href="{{ route('contact') }}" class="btn btn--primary" style="width:100%">Discuss a project</a>
                </div>
            </aside>

            <div class="case-study__main">
                @if (! empty($project['context']))
                    <section class="case-study__section">
                        <h2 class="section-title" style="font-size:1.35rem">Context</h2>
                        <p class="muted">{{ $project['context'] }}</p>
                    </section>
                @endif

                <section class="case-study__section">
                    <div class="card-grid card-grid--3">
                        <div class="ui-card">
                            <p class="eyebrow">Problem</p>
                            <p>{{ $project['problem'] ?? '—' }}</p>
                        </div>
                        <div class="ui-card">
                            <p class="eyebrow">Solution</p>
                            <p>{{ $project['solution'] ?? '—' }}</p>
                        </div>
                        <div class="ui-card">
                            <p class="eyebrow">Result</p>
                            <p>{{ $project['result'] ?? '—' }}</p>
                        </div>
                    </div>
                </section>

                @if (! empty($project['outcomes']))
                    <section class="case-study__section">
                        <h2 class="section-title" style="font-size:1.35rem">Outcomes</h2>
                        <div class="case-study__outcomes">
                            @foreach ($project['outcomes'] as $outcome)
                                <div class="case-study__outcome">
                                    <p class="case-study__outcome-value">{{ $outcome['value'] }}</p>
                                    <p class="case-study__outcome-label">{{ $outcome['label'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (! empty($project['challenges']))
                    <section class="case-study__section">
                        <h2 class="section-title" style="font-size:1.35rem">Challenges</h2>
                        <ul class="case-study__list">
                            @foreach ($project['challenges'] as $challenge)
                                <li>{{ $challenge }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (! empty($project['approach']))
                    <section class="case-study__section">
                        <h2 class="section-title" style="font-size:1.35rem">Approach</h2>
                        <ol class="case-study__steps">
                            @foreach ($project['approach'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if (! empty($project['database']))
                    <section class="case-study__section">
                        <h2 class="section-title" style="font-size:1.35rem">Database design</h2>
                        <p class="muted">{{ $project['database'] }}</p>
                    </section>
                @endif

                <section class="case-study__section prose-block">
                    <h2 class="section-title" style="font-size:1.35rem">Overview</h2>
                    <p>{{ $project['long_desc'] ?? $project['desc'] }}</p>
                    @if (! empty($project['highlights']))
                        <ul>
                            @foreach ($project['highlights'] as $highlight)
                                <li>{{ $highlight }}</li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="case-study__section">
                    <h2 class="section-title" style="font-size:1.35rem">Tech stack</h2>
                    <div class="chip-row" style="margin-top:.85rem">
                        @foreach ($project['tech'] ?? [] as $slug)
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
                </section>

                @if (! empty($relatedServices))
                    <section class="case-study__section">
                        <h2 class="section-title" style="font-size:1.35rem">Related services</h2>
                        <div class="chip-row" style="margin-top:.85rem">
                            @foreach ($relatedServices as $related)
                                <a class="chip" href="{{ route('services.show', $related['slug']) }}">{{ $related['title'] }}</a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (! empty($project['faqs']))
                    <section class="case-study__section">
                        <h2 class="section-title" style="font-size:1.35rem">FAQs</h2>
                        <div class="card-grid" style="margin-top:1rem">
                            @foreach ($project['faqs'] as $faq)
                                <details class="ui-card">
                                    <summary style="cursor:pointer;font-weight:700">{{ $faq['question'] }}</summary>
                                    <p style="margin-top:.75rem">{{ $faq['answer'] }}</p>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (! empty($relatedProjects))
                    <section class="case-study__section">
                        <h2 class="section-title" style="font-size:1.35rem">More case studies</h2>
                        <div class="card-grid card-grid--3" style="margin-top:1rem">
                            @foreach ($relatedProjects as $relatedProject)
                                @include('portfolio.partials.project-card', ['project' => $relatedProject, 'skillMap' => $skillMap])
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </section>
@endsection
