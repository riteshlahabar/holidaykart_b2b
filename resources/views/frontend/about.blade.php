@extends('layouts.frontend')

@section('title', 'About Us | ' . \App\Models\Setting::get('site_name', 'HolidayKart') . ' - Your Journey, Our Passion')
@section('meta_description', 'From hidden gems to world-famous landmarks, HolidayKart curates experiences that transform simple trips into lifelong memories.')

@section('body_class', 'hk-about-page')

@section('styles')
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
    tailwind.config = {
        darkMode: "class",
        corePlugins: {
            preflight: false,
        },
        theme: {
            extend: {
                colors: {
                    "background": "#f7fafd",
                    "on-secondary-fixed-variant": "#6e3900",
                    "on-tertiary-fixed": "#001e2d",
                    "surface-container-highest": "#e0e3e6",
                    "surface-variant": "#e0e3e6",
                    "outline": "#737780",
                    "primary-fixed": "#d5e3ff",
                    "primary-container": "#003366",
                    "surface-container-high": "#e5e8eb",
                    "primary": "#001e40",
                    "error-container": "#ffdad6",
                    "on-surface": "#181c1e",
                    "on-background": "#181c1e",
                    "tertiary-fixed-dim": "#83cfff",
                    "on-surface-variant": "#43474f",
                    "secondary": "#904d00",
                    "surface": "#f7fafd",
                    "error": "#ba1a1a",
                    "on-error-container": "#93000a",
                    "on-primary-container": "#799dd6",
                    "secondary-fixed-dim": "#ffb77d",
                    "on-primary-fixed": "#001b3c",
                    "on-secondary": "#ffffff",
                    "on-secondary-container": "#603100",
                    "inverse-primary": "#a7c8ff",
                    "outline-variant": "#c3c6d1",
                    "surface-container-lowest": "#ffffff",
                    "secondary-container": "#fd8b00",
                    "surface-tint": "#3a5f94",
                    "inverse-on-surface": "#eef1f4",
                    "surface-container": "#ebeef1",
                    "tertiary-container": "#00374f",
                    "surface-dim": "#d7dadd",
                    "secondary-fixed": "#ffdcc3",
                    "on-tertiary-fixed-variant": "#004c6b",
                    "tertiary": "#002131",
                    "on-secondary-fixed": "#2f1500",
                    "surface-container-low": "#f1f4f7",
                    "primary-fixed-dim": "#a7c8ff",
                    "tertiary-fixed": "#c6e7ff",
                    "on-primary": "#ffffff",
                    "inverse-surface": "#2d3133",
                    "on-tertiary-container": "#00a6e5",
                    "on-tertiary": "#ffffff",
                    "on-error": "#ffffff",
                    "on-primary-fixed-variant": "#1f477b",
                    "surface-bright": "#f7fafd"
                },
                borderRadius: {
                    "DEFAULT": "0.25rem",
                    "lg": "0.5rem",
                    "xl": "1rem",
                    "full": "9999px"
                },
                spacing: {
                    "md": "20px",
                    "lg": "32px",
                    "base": "4px",
                    "gutter": "24px",
                    "xl": "80px",
                    "2xl": "120px",
                    "container-max": "1280px",
                    "sm": "12px",
                    "xs": "4px"
                },
                fontFamily: {
                    "body-lg": ["Manrope"],
                    "headline-lg-mobile": ["Plus Jakarta Sans"],
                    "headline-md": ["Plus Jakarta Sans"],
                    "label-md": ["Manrope"],
                    "headline-lg": ["Plus Jakarta Sans"],
                    "body-md": ["Manrope"],
                    "display-lg": ["Plus Jakarta Sans"]
                },
                fontSize: {
                    "body-lg": ["18px", {"lineHeight": "32px", "fontWeight": "400", "letterSpacing": "0.01em"}],
                    "headline-lg-mobile": ["32px", {"lineHeight": "44px", "fontWeight": "700"}],
                    "headline-md": ["24px", {"lineHeight": "36px", "fontWeight": "600", "letterSpacing": "0.02em"}],
                    "label-md": ["14px", {"lineHeight": "24px", "letterSpacing": "0.05em", "fontWeight": "600"}],
                    "headline-lg": ["40px", {"lineHeight": "52px", "fontWeight": "700", "letterSpacing": "-0.01em"}],
                    "body-md": ["16px", {"lineHeight": "28px", "fontWeight": "400", "letterSpacing": "0.01em"}],
                    "display-lg": ["64px", {"lineHeight": "76px", "letterSpacing": "-0.03em", "fontWeight": "700"}]
                }
            },
        },
    }
</script>
<link rel="stylesheet" href="{{ asset('assets/css/hk-about.css') }}?v=3">
@endsection

@section('content')
@php
    $siteName = \App\Models\Setting::get('site_name', 'HolidayKart');
@endphp

<main class="hk-about bg-background text-on-surface font-body-md overflow-x-hidden selection:bg-primary/10 selection:text-primary">
    {{-- Hero Section --}}
    <section class="relative h-[70vh] min-h-[480px] md:h-[85vh] flex items-center justify-center overflow-hidden">
        <div class="absolute inset-0 z-0 scale-105" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuBItH0G3TvMTJddch9dvbSjVeW034x5fjcUW3MVUEgJz2uKEnLJtueg3CdrOo_jLSSbp9I64fm8Hle3gOVeeCmWFwcRgTRjB4bLiKfU7kemn2p5wFx3i1cwnhQSY-xe2kSijhLAlWATQ_CNWHlFl-5zzJYg5zdbt_lW22RTMvz-Dh1bw8vJ9Fazg0lJMlu9L7IyPdnAf1Rv7gfm5pKQ4khYR82SakBcwauaqr-7sJiBPpXlp0se6ii8EYzNsE2BtAtk6vNpNRivFA'); background-size: cover; background-position: center;" role="img" aria-label="Aerial view of a tropical turquoise lagoon"></div>
        <div class="absolute inset-0 bg-primary/30 z-10 hk-about-hero-gradient"></div>
        <div class="relative z-20 text-center max-w-5xl px-gutter">
            <span class="text-white/80 font-label-md text-label-md uppercase tracking-[0.4em] mb-lg block">Curated Excellence</span>
            <h1 class="text-headline-lg-mobile md:text-display-lg font-display-lg text-white mb-lg drop-shadow-2xl">Discover Our Story</h1>
            <p class="text-body-lg font-body-lg text-white/90 mb-xl max-w-2xl mx-auto drop-shadow-md leading-relaxed">
                From hidden gems to world-famous landmarks, we curate experiences that transform simple trips into lifelong memories. Your dream holiday starts here.
            </p>
            <div class="flex flex-col sm:flex-row gap-lg justify-center items-center">
                <a href="{{ route('packages') }}" class="px-xl py-md bg-secondary-container text-on-secondary font-label-md text-label-md uppercase tracking-[0.2em] rounded-lg shadow-xl hover:bg-secondary transition-all hover:-translate-y-1 no-underline">Start Your Journey</a>
                <a href="{{ route('contact') }}" class="px-xl py-md border border-white/40 text-white font-label-md text-label-md uppercase tracking-[0.2em] rounded-lg hover:bg-white/10 transition-all flex items-center gap-sm backdrop-blur-sm no-underline">
                    <span class="material-symbols-outlined">support_agent</span>
                    Talk to Us
                </a>
            </div>
        </div>
        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 z-20 animate-bounce">
            <span class="material-symbols-outlined text-white text-3xl">expand_more</span>
        </div>
    </section>

    {{-- Founder Spotlight: Ms. Anuja Saxena --}}
    <section class="hk-founder py-2xl relative overflow-hidden" id="founder">
        <div class="hk-founder__wash" aria-hidden="true"></div>
        <div class="max-w-container-max mx-auto px-gutter relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-xl lg:gap-2xl items-start">
                {{-- Portrait column --}}
                <aside class="lg:col-span-5 lg:sticky lg:top-28">
                    <div class="hk-founder__frame">
                        <div class="hk-founder__frame-accent" aria-hidden="true"></div>
                        <figure class="hk-founder__portrait hk-about-elevation">
                            <img
                                src="{{ asset('assets/img/about/anuja-saxena.jpg') }}"
                                alt="Ms. Anuja Saxena, Founder of {{ $siteName }}"
                                class="w-full h-full object-cover object-top"
                                width="800"
                                height="1000"
                                loading="eager"
                                fetchpriority="high"
                            />
                        </figure>
                        <div class="hk-founder__nameplate">
                            <p class="hk-founder__name">Ms. Anuja Saxena</p>
                            <p class="hk-founder__role">Founder · {{ $siteName }}</p>
                        </div>
                    </div>
                    <blockquote class="hk-founder__quote mt-lg">
                        <span class="hk-founder__quote-mark" aria-hidden="true">“</span>
                        <p>Travel is not just about reaching a destination—it's about creating memories that stay with you forever. <cite>— Ms. Anuja Saxena</cite></p>
                    </blockquote>
                    <div class="hk-founder__stats mt-lg grid grid-cols-2 gap-md">
                        <div class="hk-founder__stat">
                            <span class="hk-founder__stat-num">25+</span>
                            <span class="hk-founder__stat-label">Years in Travel</span>
                        </div>
                        <div class="hk-founder__stat">
                            <span class="hk-founder__stat-num">8</span>
                            <span class="hk-founder__stat-label">Years · Thailand Expert</span>
                        </div>
                    </div>
                </aside>

                {{-- Story column --}}
                <div class="lg:col-span-7">
                    <span class="text-secondary-container font-bold text-label-md uppercase tracking-[0.4em] mb-sm block">Meet the Founder</span>
                    <h2 class="text-headline-lg-mobile md:text-headline-lg font-headline-lg text-primary mb-lg">About Ms. Anuja Saxena</h2>

                    <div class="hk-founder__body space-y-lg text-on-surface-variant font-body-md text-body-md hk-about-editorial">
                        <p>
                            With over <strong class="text-primary font-semibold">25 years of experience</strong> in the travel and tourism industry,
                            <strong class="text-primary font-semibold">Ms. Anuja Saxena</strong> has dedicated her career to creating exceptional travel experiences built on trust, knowledge, and personalized service.
                        </p>
                        <p>
                            Throughout her professional journey, she has worked with leading travel organizations, gaining extensive expertise in holiday planning, destination management, customer relations, and travel operations. Her commitment to excellence and attention to detail have helped countless travelers enjoy seamless and memorable holidays.
                        </p>
                        <p>
                            A key highlight of her career is her <strong class="text-primary font-semibold">8 years of specialized experience in the Thailand destination</strong>. Through hands-on destination knowledge and close collaboration with local tourism partners, hotels, and service providers, she has developed a deep understanding of Thailand's culture, attractions, and unique travel experiences. This expertise enables her to curate well-planned itineraries that combine comfort, authenticity, and outstanding value.
                        </p>
                        <p>
                            Driven by a passion for travel and a vision to deliver personalized holiday experiences, Ms. Anuja founded <strong class="text-primary font-semibold">{{ $siteName }}</strong>. The company was established with a simple philosophy: every traveler deserves honest guidance, reliable service, and carefully crafted holidays tailored to their interests and budget.
                        </p>
                        <p>
                            At {{ $siteName }}, every itinerary is thoughtfully designed with meticulous attention to detail, ensuring a smooth and enjoyable journey from the moment a trip is planned until the traveler returns home. Whether it's a family vacation, honeymoon, group tour, luxury holiday, or a customized itinerary, Ms. Anuja and her team are committed to delivering experiences that create lasting memories.
                        </p>
                        <p>
                            With decades of industry expertise and an unwavering focus on customer satisfaction, Ms. Anuja continues to lead {{ $siteName }} with the belief that every journey should inspire, enrich, and leave travelers with memories to cherish for a lifetime.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>



    {{-- Values Section --}}
    <section class="py-2xl bg-background">
        <div class="max-w-container-max mx-auto px-gutter text-center mb-xl">
            <span class="text-secondary-container font-bold text-label-md uppercase tracking-[0.4em] mb-sm block">Our Core Values</span>
            <h2 class="text-headline-lg-mobile md:text-headline-lg font-headline-lg text-primary">Why Travelers Choose {{ $siteName }}</h2>
        </div>
        <div class="max-w-container-max mx-auto px-gutter grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-lg">
            <div class="bg-surface-container-lowest p-xl rounded-xl hk-about-elevation border border-transparent hover:border-secondary-container/30 transition-all group hover:-translate-y-2">
                <div class="w-14 h-14 bg-primary text-white rounded-full flex items-center justify-center mb-lg group-hover:bg-secondary-container transition-colors shadow-lg">
                    <span class="material-symbols-outlined" style="font-size: 28px;">sell</span>
                </div>
                <h3 class="text-headline-md font-headline-md text-primary mb-md text-[20px]">Best Price Guarantee</h3>
                <p class="text-on-surface-variant/80 font-body-md text-body-md leading-relaxed">Direct negotiations with local vendors ensure maximum value for your budget.</p>
            </div>
            <div class="bg-surface-container-lowest p-xl rounded-xl hk-about-elevation border border-transparent hover:border-secondary-container/30 transition-all group hover:-translate-y-2">
                <div class="w-14 h-14 bg-primary text-white rounded-full flex items-center justify-center mb-lg group-hover:bg-secondary-container transition-colors shadow-lg">
                    <span class="material-symbols-outlined" style="font-size: 28px;">support_agent</span>
                </div>
                <h3 class="text-headline-md font-headline-md text-primary mb-md text-[20px]">24/7 Concierge Support</h3>
                <p class="text-on-surface-variant/80 font-body-md text-body-md leading-relaxed">Regardless of the time zone, our global support team is just a tap away.</p>
            </div>
            <div class="bg-surface-container-lowest p-xl rounded-xl hk-about-elevation border border-transparent hover:border-secondary-container/30 transition-all group hover:-translate-y-2">
                <div class="w-14 h-14 bg-primary text-white rounded-full flex items-center justify-center mb-lg group-hover:bg-secondary-container transition-colors shadow-lg">
                    <span class="material-symbols-outlined" style="font-size: 28px;">map</span>
                </div>
                <h3 class="text-headline-md font-headline-md text-primary mb-md text-[20px]">Expert Local Guides</h3>
                <p class="text-on-surface-variant/80 font-body-md text-body-md leading-relaxed">Vetted guides who bring history and culture to life with authentic storytelling.</p>
            </div>
            <div class="bg-surface-container-lowest p-xl rounded-xl hk-about-elevation border border-transparent hover:border-secondary-container/30 transition-all group hover:-translate-y-2">
                <div class="w-14 h-14 bg-primary text-white rounded-full flex items-center justify-center mb-lg group-hover:bg-secondary-container transition-colors shadow-lg">
                    <span class="material-symbols-outlined" style="font-size: 28px;">auto_fix_high</span>
                </div>
                <h3 class="text-headline-md font-headline-md text-primary mb-md text-[20px]">Customizable Packages</h3>
                <p class="text-on-surface-variant/80 font-body-md text-body-md leading-relaxed">Flexibility built into every design to suit your unique and evolving travel style.</p>
            </div>
        </div>
    </section>

    {{-- CTA Section --}}
    <section class="py-2xl bg-primary text-on-primary overflow-hidden relative">
        <div class="absolute inset-0 opacity-10 pointer-events-none">
            <svg height="100%" preserveAspectRatio="none" viewBox="0 0 100 100" width="100%">
                <path d="M0,100 C20,80 40,120 60,100 C80,80 100,120 120,100" fill="transparent" stroke="white" stroke-width="0.1"></path>
                <path d="M0,50 C20,30 40,70 60,50 C80,30 100,70 120,50" fill="transparent" stroke="white" stroke-width="0.1"></path>
            </svg>
        </div>
        <div class="max-w-container-max mx-auto px-gutter relative z-10 text-center">
            <span class="text-secondary-container font-bold text-label-md uppercase tracking-[0.5em] mb-lg block">Begin Your Story</span>
            <h2 class="text-headline-lg-mobile md:text-display-lg font-display-lg mb-lg">Ready to Write Your Next Chapter?</h2>
            <p class="text-body-lg font-body-lg mb-xl max-w-2xl mx-auto text-on-primary/70 leading-relaxed">
                Join thousands of happy travelers who trust {{ $siteName }} for their most important journeys. Let's start planning your masterpiece today.
            </p>
            <div class="flex flex-col sm:flex-row gap-lg justify-center">
                <a href="{{ route('packages') }}" class="px-xl py-md bg-secondary-container text-on-secondary font-label-md text-label-md uppercase tracking-[0.2em] rounded-lg shadow-2xl hover:bg-secondary transition-all hover:scale-105 active:scale-95 no-underline">Explore Packages</a>
                <a href="{{ route('contact') }}" class="px-xl py-md border border-white/30 text-white font-label-md text-label-md uppercase tracking-[0.2em] rounded-lg hover:bg-white/10 transition-all active:scale-95 no-underline">Talk to an Expert</a>
            </div>
        </div>
    </section>
</main>
@endsection

@section('scripts')
<script>
    (function () {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('opacity-100', 'translate-y-0');
                    entry.target.classList.remove('opacity-0', 'translate-y-10');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.hk-about section > div').forEach(el => {
            el.classList.add('transition-all', 'duration-1000', 'opacity-0', 'translate-y-10');
            observer.observe(el);
        });
    })();
</script>
@endsection
