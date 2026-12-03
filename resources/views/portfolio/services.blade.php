@extends('layouts.app')

@section('content')
    <x-page-header
        eyebrow="Services"
        :title="$seo['h1']"
        subtitle="I am Madhusudan Timalsina, a PHP and backend developer in Nepal. I build custom PHP and Laravel web applications, REST APIs and well-designed databases for clients in Kathmandu, Lalitpur and remote teams."
    />

    <section class="page-body stack-guide">
        <div class="container">
            <h2 class="section-title" style="font-size:1.35rem">What I can build for you</h2>
            <p class="muted" style="margin:.5rem 0 1.25rem">Each service has its own page with deliverables, the stack I use and related projects.</p>

            <div class="card-grid card-grid--3">
                @foreach ($services as $service)
                    <article class="ui-card">
                        <h3><a href="{{ route('services.show', $service['slug']) }}">{{ $service['title'] }}</a></h3>
                        <p style="margin:.45rem 0 1rem">{{ $service['desc'] }}</p>
                        <a href="{{ route('services.show', $service['slug']) }}" class="btn btn--primary" style="min-height:40px;padding:.45rem 1rem;font-size:.88rem">Learn more</a>
                    </article>
                @endforeach
            </div>

            <h2 class="section-title" style="font-size:1.35rem;margin-top:2.5rem">How a project works</h2>
            <div class="card-grid card-grid--3" style="margin-top:1rem">
                @foreach ($portfolio['process'] as $step)
                    <div class="ui-card">
                        <p class="eyebrow">Step {{ $step['step'] }}</p>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['desc'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="about-actions" style="margin-top:2rem">
                <x-button :href="route('contact')" variant="primary">Hire a PHP developer</x-button>
                <x-button :href="route('projects')" variant="ghost">See my projects</x-button>
            </div>
        </div>
    </section>
@endsection
