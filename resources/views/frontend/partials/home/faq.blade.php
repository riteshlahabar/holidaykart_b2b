@php $faqs = \App\Support\PageSettings::faqs(); @endphp
@if(count($faqs) > 0)
<div class="home1-faq-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_faq_title', 'Questions & Answer') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_faq_subtitle', 'Answers to common questions about booking with us.') }}</p>
                </div>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-10">
                <div class="faq-wrap">
                    <div class="accordion accordion-flush" id="accordionFlushExample">
                        @foreach($faqs as $i => $faq)
                        <div class="accordion-item wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                            <h5 class="accordion-header" id="flush-heading{{ $i }}">
                                <button class="accordion-button {{ $i > 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapse{{ $i }}" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}">
                                    {{ $faq['question'] ?? '' }}
                                </button>
                            </h5>
                            <div id="flush-collapse{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#accordionFlushExample">
                                <div class="accordion-body">{!! $faq['answer'] ?? '' !!}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
