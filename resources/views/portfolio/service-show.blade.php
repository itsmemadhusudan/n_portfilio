@extends('layouts.app')

@section('content')
    <x-page-header
        eyebrow="Service"
        :title="$seo['h1']"
        :subtitle="$service['intro']"
    />

    <section class="page-body stack-guide">
        <div class="container">
            <article class="ui-card" style="margin-bottom:1.5rem">
                <h2>What you get</h2>
                <ul>
                    @foreach ($service['deliverables'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>

                <h2>Who I work with</h2>
                <p>I am Madhusudan Timalsina, a developer at Smart Sarks in Lalitpur. I take selective freelance and remote work for businesses, schools and startups in Kathmandu, across Nepal and abroad. Share your scope on the contact page and I will reply within 24-48 hours.</p>
            </article>

            @if (count($stackSkills))
                <h2 class="section-title" style="font-size:1.2rem">Stack I use for this</h2>
                <div class="chip-row" style="margin:.75rem 0 1.5rem">
                    @foreach ($stackSkills as $skill)
                        <x-skill-badge
                            :name="$skill['name']"
                            :slug="$skill['slug']"
                            :proficiency="$skill['proficiency'] ?? 'proficient'"
                        />
                    @endforeach
                </div>
            @endif

            @if (count($serviceProjects))
                <h2 class="section-title" style="font-size:1.2rem">Related projects</h2>
                <div class="card-grid card-grid--3" style="margin:1rem 0 1.5rem">
                    @foreach ($serviceProjects as $project)
                        @include('portfolio.partials.project-card', ['project' => $project, 'skillMap' => \App\Support\Portfolio::skillMap()])
                    @endforeach
                </div>
            @endif

            @if (! empty($service['faqs']))
                <h2 class="section-title" style="font-size:1.2rem">Frequently asked questions</h2>
                <div class="card-grid" style="margin:1rem 0 1.5rem">
                    @foreach ($service['faqs'] as $faq)
                        <details class="ui-card">
                            <summary style="cursor:pointer;font-weight:700">{{ $faq['question'] }}</summary>
                            <p style="margin-top:.75rem">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            @endif

            <h2 class="section-title" style="font-size:1.2rem">Other services</h2>
            <div class="chip-row" style="margin:.75rem 0 1.5rem">
                @foreach ($otherServices as $other)
                    <a class="chip" href="{{ route('services.show', $other['slug']) }}">{{ $other['title'] }}</a>
                @endforeach
            </div>

            <div class="about-actions">
                <x-button :href="route('contact')" variant="primary">Hire a developer</x-button>
                <x-button :href="route('services')" variant="ghost">All services</x-button>
            </div>
        </div>
    </section>
@endsection
