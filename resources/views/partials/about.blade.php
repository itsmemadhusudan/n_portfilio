<section id="about" class="section section--white" aria-labelledby="about-title">
    <div class="container about-grid">
        <div class="reveal" style="--reveal-delay: 80ms">
            <p class="eyebrow">My Biography</p>
            <h2 id="about-title" class="section-title">{{ $portfolio['about_heading'] }}</h2>
            @foreach ((array) $portfolio['about_intro'] as $paragraph)
                <p class="muted">{{ $paragraph }}</p>
            @endforeach
        </div>
        <div class="about-photo reveal">
            <img
                src="{{ asset(ltrim($portfolio['home_about_photo'] ?? $portfolio['about_photo'] ?? '/images/madhusudan2.webp', '/')) }}"
                alt="Portrait of {{ $portfolio['full_name'] }}, PHP and backend developer in Lalitpur, Nepal"
                width="420"
                height="560"
                loading="lazy"
                decoding="async"
            >
        </div>
    </div>
</section>
