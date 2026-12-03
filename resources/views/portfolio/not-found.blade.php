@extends('layouts.app')

@section('content')
    <x-page-header
        eyebrow="404"
        :title="$seo['h1']"
        subtitle="The page you were looking for does not exist or has moved."
    />

    <section class="page-body">
        <div class="container">
            <div class="ui-card">
                <p>Try one of these pages instead:</p>
                <div class="about-actions" style="margin-top:1rem">
                    <x-button :href="route('home')" variant="primary">Home</x-button>
                    <x-button :href="route('projects')" variant="ghost">Projects</x-button>
                    <x-button :href="route('services')" variant="ghost">Services</x-button>
                    <x-button :href="route('contact')" variant="ghost">Contact</x-button>
                </div>
            </div>
        </div>
    </section>
@endsection
