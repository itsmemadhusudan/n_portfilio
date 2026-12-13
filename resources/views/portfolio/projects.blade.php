@extends('layouts.app')

@section('content')
    <x-page-header
        eyebrow="Case studies"
        :title="$seo['h1']"
        subtitle="Selected product work across APIs, databases, Laravel apps, React interfaces and mobile-first builds."
    />

    <section class="page-body">
        <div class="container">
            <div class="card-grid card-grid--3 project-index">
                @foreach ($projects as $project)
                    @include('portfolio.partials.project-card', ['project' => $project, 'skillMap' => $skillMap])
                @endforeach
            </div>
        </div>
    </section>
@endsection
