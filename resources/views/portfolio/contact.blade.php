@extends('layouts.app')

@php
    $formStatic = ! empty($portfolio['contact']['form_static']);
    $formAction = $portfolio['contact']['form_action'] ?? null;
    $formAction = $formAction ?: route('contact.store');
    $role = $portfolio['contact']['current_role'] ?? [];
@endphp

@section('content')
    <x-page-header eyebrow="Contact" :title="$seo['h1']" :subtitle="$portfolio['contact']['blurb']" />

    <section class="page-body contact-page">
        <div class="container contact-page__layout">
            <aside class="contact-page__aside">
                <div class="contact-page__panel">
                    <h2 class="contact-page__heading">Reach me directly</h2>
                    <ul class="contact-page__channels">
                        <li>
                            <span class="contact-page__label">Email</span>
                            <a href="{{ $portfolio['email_href'] }}">{{ $portfolio['email'] }}</a>
                        </li>
                        @if (! empty($portfolio['phone_href']))
                            <li>
                                <span class="contact-page__label">WhatsApp</span>
                                <a href="{{ $portfolio['phone_href'] }}" target="_blank" rel="noopener noreferrer">{{ $portfolio['phone_display'] ?? 'Chat on WhatsApp' }}</a>
                            </li>
                        @endif
                        @if (! empty($portfolio['social']['linkedin']))
                            <li>
                                <span class="contact-page__label">LinkedIn</span>
                                <a href="{{ $portfolio['social']['linkedin'] }}" target="_blank" rel="noopener noreferrer">Connect on LinkedIn</a>
                            </li>
                        @endif
                        @if (! empty($portfolio['social']['github']))
                            <li>
                                <span class="contact-page__label">GitHub</span>
                                <a href="{{ $portfolio['social']['github'] }}" target="_blank" rel="noopener noreferrer">View GitHub</a>
                            </li>
                        @endif
                        <li>
                            <span class="contact-page__label">Based in</span>
                            <span>{{ $portfolio['location'] }}</span>
                        </li>
                    </ul>
                </div>

                @if (! empty($role))
                    <div class="contact-page__panel">
                        <p class="eyebrow">{{ $role['title'] ?? 'Currently working' }}</p>
                        <h3 class="contact-page__role">{{ $role['role'] ?? 'Developer' }}</h3>
                        <p class="contact-page__company">{{ $role['company'] ?? '' }} · {{ $role['duration'] ?? '' }}</p>
                        <p class="muted">{{ $portfolio['contact']['availability'] }}</p>
                    </div>
                @endif

                @if (! empty($portfolio['contact']['topics']))
                    <div class="contact-page__panel">
                        <h2 class="contact-page__heading">Good fits</h2>
                        <ul class="contact-page__topics">
                            @foreach ($portfolio['contact']['topics'] as $topic)
                                <li>{{ $topic }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>

            <div class="contact-page__main">
                @if (! empty($portfolio['contact']['form_enabled']))
                    <div class="contact-page__form-shell">
                        <h2 class="section-title" style="font-size:1.35rem">{{ $portfolio['contact']['form_title'] }}</h2>
                        <p class="muted" style="margin:0.5rem 0 1.35rem">{{ $portfolio['contact']['form_intro'] }}</p>

                        @if (session('contact_success') || request()->boolean('sent'))
                            <p class="contact-alert contact-alert--success" role="status">{{ $portfolio['contact']['form_success'] }}</p>
                        @else
                            @if (session('contact_error'))
                                <p class="contact-alert contact-alert--error" role="alert">{{ session('contact_error') }}</p>
                            @endif

                            <form
                                id="contact-form"
                                action="{{ $formAction }}"
                                method="POST"
                                class="contact-form"
                                novalidate
                                x-data="contactForm(@js([
                                    'static' => $formStatic,
                                    'endpoint' => $formAction,
                                    'csrf' => $formStatic ? '' : csrf_token(),
                                    'success' => $portfolio['contact']['form_success'],
                                    'autoresponse' => $portfolio['contact']['form_autoresponse'] ?? '',
                                    'next' => $formStatic ? url('/contact').'?sent=1' : '',
                                ]))"
                                @submit.prevent="submit"
                            >
                                @unless ($formStatic)
                                    @csrf
                                @endunless

                                <div class="contact-form__honeypot" aria-hidden="true">
                                    <label for="website">Website</label>
                                    <input type="text" id="website" name="{{ $formStatic ? '_gotcha' : 'website' }}" tabindex="-1" autocomplete="off" value="">
                                </div>

                                <div class="contact-form__row">
                                    <label>
                                        Name
                                        <input type="text" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" placeholder="Your name" x-model="name">
                                        @error('name')<span class="contact-form__error">{{ $message }}</span>@enderror
                                    </label>

                                    <label>
                                        Email
                                        <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="you@example.com" x-model="email">
                                        @error('email')<span class="contact-form__error">{{ $message }}</span>@enderror
                                    </label>
                                </div>

                                <label>
                                    Subject <span class="muted">(optional)</span>
                                    <input type="text" name="subject" value="{{ old('subject') }}" maxlength="160" placeholder="What's your subject?" x-model="subject">
                                </label>

                                <label>
                                    Message
                                    <textarea name="message" rows="6" required maxlength="5000" placeholder="What are you building and how can I help?" x-model="message">{{ old('message') }}</textarea>
                                    @error('message')<span class="contact-form__error">{{ $message }}</span>@enderror
                                </label>

                                <div>
                                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="auto" data-size="flexible" data-callback="onTurnstileSuccess"></div>
                                    @error('cf-turnstile-response')<span class="contact-form__error">{{ $message }}</span>@enderror
                                    <p class="contact-form__error" x-show="captchaError" x-cloak x-text="captchaError"></p>
                                </div>

                                <p class="contact-alert contact-alert--success" x-show="done" x-cloak x-text="successMessage"></p>
                                <p class="contact-alert contact-alert--error" x-show="error" x-cloak x-text="error"></p>

                                <div x-show="!done">
                                    <button type="submit" class="btn btn--primary" :disabled="sending" :aria-busy="sending">
                                        <span x-show="!sending">Send message</span>
                                        <span x-cloak x-show="sending">Sending…</span>
                                    </button>
                                    <p class="muted contact-form__note">Thank-you email goes to your inbox · reply within 24-48 hours</p>
                                </div>
                            </form>
                        @endif
                    </div>
                @endif

                @if (! empty($seo['faqs']))
                    <div class="contact-page__faqs">
                        <h2 class="section-title" style="font-size:1.35rem;margin-bottom:1rem">Frequently asked questions</h2>
                        <div class="contact-page__faq-list">
                            @foreach ($seo['faqs'] as $faq)
                                <details class="contact-page__faq">
                                    <summary>{{ $faq['question'] }}</summary>
                                    <p>{{ $faq['answer'] }}</p>
                                </details>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<script>
window.onTurnstileSuccess = function (token) {
    window.__turnstileToken = token;
    document.dispatchEvent(new CustomEvent('turnstile-success', { detail: token }));
};

document.addEventListener('alpine:init', () => {
    Alpine.data('contactForm', (config) => ({
        static: !!config.static,
        endpoint: config.endpoint,
        csrf: config.csrf || '',
        successMessage: config.success,
        autoresponse: config.autoresponse || '',
        nextUrl: config.next || '',
        name: '',
        email: '',
        subject: '',
        message: '',
        sending: false,
        done: false,
        error: '',
        captchaError: '',
        turnstileToken: '',
        init() {
            document.addEventListener('turnstile-success', (e) => {
                this.turnstileToken = e.detail || window.__turnstileToken || '';
                this.captchaError = '';
            });
        },
        async submit() {
            this.error = '';
            this.captchaError = '';
            this.turnstileToken = this.turnstileToken || window.__turnstileToken || '';
            if (!this.turnstileToken) {
                this.captchaError = 'Please complete the captcha verification.';
                return;
            }
            if (this.message.trim().length < 10) {
                this.error = 'Please write at least a short message (10+ characters).';
                return;
            }

            const snapshot = {
                name: this.name,
                email: this.email,
                subject: this.subject,
                message: this.message,
            };

            const fail = () => {
                this.done = false;
                this.sending = false;
                this.name = snapshot.name;
                this.email = snapshot.email;
                this.subject = snapshot.subject;
                this.message = snapshot.message;
                this.error = 'Sorry. The message could not be sent right now. Please email me directly or try again later.';
            };

            if (this.static) {
                // Normal FormSubmit POST (not AJAX, not _cc).
                // _autoresponse sends only the thank-you text to the visitor's email.
                this.sending = true;
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = this.endpoint;
                form.style.display = 'none';

                const fields = {
                    name: snapshot.name,
                    email: snapshot.email,
                    subject: snapshot.subject || 'Portfolio contact',
                    message: snapshot.message,
                    _subject: 'New portfolio contact from ' + snapshot.name,
                    _template: 'table',
                    _replyto: snapshot.email,
                    _autoresponse: this.autoresponse,
                    _next: this.nextUrl,
                    _honey: '',
                };

                Object.entries(fields).forEach(([key, value]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = value;
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                form.submit();
                return;
            }

            this.done = true;
            this.sending = false;
            this.name = '';
            this.email = '';
            this.subject = '';
            this.message = '';

            fetch(this.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    _token: this.csrf,
                    name: snapshot.name,
                    email: snapshot.email,
                    subject: snapshot.subject,
                    message: snapshot.message,
                    website: '',
                    'cf-turnstile-response': this.turnstileToken,
                }),
            }).then((response) => {
                if (!response.ok) fail();
            }).catch(fail);
        },
    }));
});
</script>
@endpush
