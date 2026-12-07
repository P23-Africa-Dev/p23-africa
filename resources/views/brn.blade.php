@extends('layouts.brn-layout')
@section('title', __('brn.meta_title'))

@section('meta')
    <meta name="description"
        content="{{ __('brn.meta') }}">
    <meta name="keywords"
        content="{{ __('brn.meta_keywords') }}">
    <meta name="author" content="Nurudeen O. Daniju">
    <meta name="generator"
        content="{{ __('brn.meta_generator') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ __('brn.og_title') }}">
    <meta property="og:description" content="{{ __('brn.meta') }}">
    <meta property="og:image" content="{{ asset('images/brn-meta.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ __('brn.og_title') }}">
    <meta name="twitter:description" content="{{ __('brn.meta') }}">
    <meta name="twitter:image" content="{{ asset('images/brn-meta.png') }}">

    <script type="application/ld+json">
    {!! json_encode([
      '@context' => 'https://schema.org',
      '@graph' => [
        [
          '@type' => 'WebPage',
          'name' => __('nav.business_network_title'),
          'url' => url()->current(),
          'description' => __('brn.meta'),
          'isPartOf' => [
            '@type' => 'WebSite',
            'name' => 'P23 Africa',
            'url' => 'https://p23africa.com'
          ]
        ],
        [
          '@type' => 'BreadcrumbList',
          'itemListElement' => [
            [
              '@type' => 'ListItem',
              'position' => 1,
              'name' => 'Home',
              'item' => url('/')
            ],
            [
              '@type' => 'ListItem',
              'position' => 2,
              'name' => __('nav.business_network_title'),
              'item' => url()->current()
            ]
          ]
        ]
      ]
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>
@endsection

<script type="text/javascript" src="https://ajax.googleapis.com/ajax/libs/jquery/1.8.3/jquery.min.js"></script>

@section('content')
    <section class="whole-brn">
        <section class="brn-intro-section">
            <div class="container">
                <div class="row align-items-center gx-5 justify-content-center">
                    <div class="col-12 col-lg-6 order-lg-2 mb-md-0 mb-5">
                        <div class="intro-content text-left mx-md-5">
                            <h1>
                                {{ __('brn.where') }} <br />
                                <span class="d-block">{{ __('brn.connect_grow') }}</span>
                            </h1>

                            <p>
                                {{ __('brn.intro') }}
                            </p>
                            <a href="{{ locale_route('brn-form') }}" class="register-button">
                                {{ __('brn.register') }}
                                <i class="fa fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-12 col-lg-6 order-lg-1">
                        <div class="image-grid">
                            <div class="image">
                                <div class="first">
                                    <!-- card dots -->
                                    <div class="card-dots">
                                        <div class="dot"></div>
                                        <div class="dot"></div>
                                        <div class="dot"></div>
                                    </div>
                                    <div class="send-icon">
                                        <img class="" src="{{ asset('images/send.png') }}" loading="lazy"
                                            class="" alt="" />
                                    </div>
                                    <img class="firstimage" loading="lazy" src="{{ asset('images/brn-intro-card2.jpg') }}"
                                        class="" alt="" />
                                </div>
                                <div class="second">
                                    <div class="card-dots">
                                        <div class="dot"></div>
                                        <div class="dot"></div>
                                        <div class="dot"></div>
                                    </div>
                                    <div class="card-image">

                                        <img src="{{ asset('images/banner-side.png') }}" loading="lazy" alt="" />

                                        {{-- <p>
                                            "Trusted referrals. Real <br />
                                            business growth."
                                        </p> --}}
                                    </div>
                                    <img src="{{ asset('images/brn-intro-card1.png') }}" loading="lazy" class="secondimage"
                                        alt="" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="brn-how-we-operate-section">
            <div class="top-right-bg"><img src="{{ asset('images/work-top.png') }}" loading="lazy" alt="" /></div>
            <div class="container">
                <div class="section-header">
                    <h4>{{ __('brn.how') }}</h4>
                    <h2>{{ __('brn.simple') }}</h2>
                </div>
                <div class="card-wrapper">
                    <div class="operate-card card-1">
                        <div class="pb-md-3 pb-0">
                            <img src="{{ asset('images/arrow-group.png') }}" class="image" loading="lazy" alt="Arrow">
                        </div>
                        <div class="card-content px-4">
                            <h3>{{ __('brn.circle') }}</h3>
                            <p>
                                {{ __('brn.trial') }}
                            </p>
                        </div>
                        <div class="pt-3">
                            <img src="{{ asset('images/arrows.png') }}" class="image2" loading="lazy" alt="Arrow">
                        </div>
                    </div>
                    <div class="operate-card card-2">
                        <div class="d-md-block d-none">
                            <img class="w-full" class="operate-card-image1" loading="lazy"
                                src="{{ asset('images/brn-intro3.png') }}" alt="CEO Image" />
                        </div>

                        <div class="d-md-none d-block">
                            <img class="w-full" class="operate-card-image1" loading="lazy"
                                src="{{ asset('images/brn-intro-mobile.png') }}" alt="CEO Image" />
                        </div>
                        <div class="card-content my-3 px-5 px-md-4">
                            <h3>{{ __('brn.connect') }}</h3>
                            <p class="">
                                {{ __('brn.connect_body') }}
                            </p>
                        </div>
                    </div>
                    <div class="operate-card card-3">
                        <img class="top" src="{{ asset('images/Vector (3).png') }}" loading="lazy" alt="" />
                        <div class="card-content">
                            <h3>{{ __('brn.collaborate') }}</h3>
                            <p>
                                {{ __('brn.collaborate_body') }}
                            </p>
                        </div>
                        <img class="bottom" src="{{ asset('images/Vector (3).png') }}" loading="lazy" alt="" />
                    </div>
                </div>

                <div class="how-we-operate-mobile">
                    <div class="img-card">
                        <img src="{{ asset('images/first_card.png') }}" alt="">
                    </div>
                    <div class="img-card">
                        <img src="{{ asset('images/second_card.png') }}" alt="">
                    </div>
                    <div class="img-card">
                        <img src="{{ asset('images/third_card.png') }}" alt="">
                    </div>
                </div>
            </div>
            <div class="bottom-left-bg">
                <img src="{{ asset('images/work-top.png') }}" loading="lazy" alt="" />
            </div>
        </section>


        <section class="buss-match d-md-block d-none">
            <div class="container">
                <div class="row">
                    <div class="col-md-4 my-auto">
                        <img src="{{ asset('images/business_match_text.png') }}" class="dektop-match-text" loading="lazy" alt="Business Match">
                    </div>
                    <div class="col-md-8">
                        <img class="desktop-match" src="{{ asset('images/business_match_desktop.png') }}" loading="lazy" alt="Business Match">
                    </div>
                </div>
            </div>
        </section>
        <section class="buss-match d-md-none d-block">
            <div class="container">
                <img class="mobile-business-match" src="{{ asset('images/mobile_business_match.png') }}" loading="lazy" alt="Valuable Leads">
            </div>
        </section>


        <section class="valuable-leads d-md-block d-none">
            <div class="container">
                <img class="desktop" src="{{ asset('images/desktop-noel.png') }}" loading="lazy" alt="Valuable Leads">
                {{-- <img src="{{ asset('images/valuable_leads.png') }}" loading="lazy" alt="Valuable Leads"> --}}
            </div>
        </section>
        <section class="valuable-leads d-md-none d-block mb-5">
            <div class="container">
                {{-- <img src="{{ asset('images/brn-mobile-two.png') }}" loading="lazy" alt="Valuable Leads"> --}}
                   <img class="mobile" src="{{ asset('images/mobile-noel.png') }}" loading="lazy" alt="Valuable Leads">
            </div>
        </section>


        <section class="networking d-md-block d-none">
            <div class="container mt-5">
                <img src="{{ asset('images/networking.png') }}" loading="lazy" alt="Networking">
            </div>
        </section>
        <section class="networking d-md-none d-block">
            <div class="container">
                <img src="{{ asset('images/brn-mobile-three.png') }}" loading="lazy" alt="Networking">
            </div>
        </section>



        <section class="brn-testimonials-section">
            <div class="">
                <div class="container">
                    <div class="row header-row px-md-0 px-5">
                        <div class="col-12 col-lg-6">
                            <div class="title-group text-left text-lg-start">
                                <h2>{{ __('brn.testimonials') }}</h2>
                                <h2>{{ __('brn.spotlight') }}</h2>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6 mt-3 mt-lg-4">
                            <div class="description text-left d-flex justify-content-end">
                                <p>
                                    {{ __('brn.stories') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-0">
                    <div class="col-12">
                        <div class="testimonial-card first-row">
                            <div class="text-block order-1 order-lg-1 dark">
                                <p class="company-name">Kenya</p>

                                <div>
                                    <h4 class="ceo-name">Linda Mwangi, {{ __('brn.role_partner') }}</h4>
                                    <p class="testimonial-text">
                                        {{ __('brn.quote_linda') }}
                                    </p>
                                </div>
                            </div>

                            <div class="card-image order-2 order-lg-2">
                                <img src="{{ asset('images/testimonial-1.png') }}" loading="lazy" alt="CEO Image 2" />
                            </div>

                            <div class="text-block order-4 order-lg-3 dark">
                                <p class="company-name">Ghana</p>

                                <div>
                                    <h4 class="ceo-name">Kofi Mensah, {{ __('brn.role_ceo') }}</h4>
                                    <p class="testimonial-text">
                                        {{ __('brn.quote_kofi') }}
                                    </p>
                                </div>
                            </div>

                            <div class="card-image order-3 order-lg-4">
                                <img src="{{ asset('images/testimonial-brn.jpg') }}" loading="lazy" alt="CEO Image 2" />
                            </div>
                        </div>
                        <div class="testimonial-card first-row">
                            <div class="text-block order-1 order-lg-2 green">
                                <p class="company-name">Nigeria</p>

                                <div>
                                    <h4 class="ceo-name">Chijioke Okeke, {{ __('brn.role_founder') }}</h4>
                                    <p class="testimonial-text">
                                        {{ __('brn.quote_chijioke') }}
                                    </p>
                                </div>
                            </div>

                            <div class="card-image order-2 order-lg-1">
                                <img src="{{ asset('images/testimonial-brn2.jpg') }}" loading="lazy"
                                    alt="CEO Image 2" />
                            </div>

                            <div class="text-block order-4 order-lg-4 green">
                                <p class="company-name">South Africa</p>

                                <div>
                                    <h4 class="ceo-name">Zanele Khumalo, {{ __('brn.role_director') }}</h4>
                                    <p class="testimonial-text">
                                        {{ __('brn.quote_zanele') }}
                                    </p>
                                </div>
                            </div>

                            <div class="card-image order-3 order-lg-3">
                                <img src="{{ asset('images/testimonial-brn3.jpg') }}" loading="lazy"
                                    alt="CEO Image 2" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="brn-events-meetups-section">
            <div class="container">
                <div class="row g-4 align-items-center">
                    <div class="col-12 col-lg-4">
                        <div class="events-intro text-left text-lg-start">
                            <h2>{{ __('brn.meetups') }}</h2>
                            <p>
                                {{ __('brn.events_body') }}
                            </p>
                            <a href="{{ locale_route('events.all-events', ['filter' => 'brn']) }}"
                                class="see-all-events-button">
                                {{ __('events.see_all') }}
                                <i class="fa fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>

                    @foreach ($events as $event)
                        @if ($loop->first)
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="event-card dark-card">
                                    <div class="card-icon">
                                        <img src="{{ asset('images/calendar-white2.png') }}" loading="lazy"
                                            alt="" />
                                        <h3><a
                                                href="{{ locale_route('events.show', ['slug' => $event->slug]) }}">{{ Str::limit($event->translated('title'), 20) }}</a>
                                        </h3>
                                    </div>
                                    <div>
                                        {!! Str::limit($event->translated('description'), 233) !!}
                                    </div>
                                    <a href="{{ locale_route('events.show', ['slug' => $event->slug]) }}" class="book-seat-button actionBtn"
                                        id="actionBtn" data-event-id="{{ $event->id }}"
                                        data-event-datetime="{{ $event->event_date }} {{ $event->event_time }}"
                                        data-event-link="{{ $event->link }}" data-bs-toggle="modal"
                                        data-bs-target="#seatModal">
                                        {{ __('events.book_seat') }}
                                        <i class="fa fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="event-card light-card">
                                    <div class="card-icon">
                                        <img src="{{ asset('images/calendar.png') }}" loading="lazy" alt="" />

                                        <h3>
                                            <a
                                                href="{{ locale_route('events.show', ['slug' => $event->slug]) }}">{{ Str::limit($event->translated('title'), 20) }}</a>
                                        </h3>
                                    </div>
                                    <div>
                                        {!! Str::limit($event->translated('description'), 233) !!}
                                    </div>
                                    <a href="{{ locale_route('events.show', ['slug' => $event->slug]) }}" class="book-seat-button actionBtn"
                                        id="actionBtn" data-event-id="{{ $event->id }}"
                                        data-event-datetime="{{ $event->event_date }} {{ $event->event_time }}"
                                        data-event-link="{{ $event->link }}" data-bs-toggle="modal"
                                        data-bs-target="#seatModal">
                                        {{ __('events.book_seat') }}
                                        <i class="fa fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

        <section class="brn-cta-section">
            <div class="container">
                <div class="row align-items-center gx-5">
                    <div class="d-none d-lg-block  col-lg-6 order-lg-1">
                        <div class="right-image">
                            <img src="{{ asset('images/cta-bg.png') }}" loading="lazy" alt="" />
                        </div>
                    </div>
                    <div class="col-12 col-lg-6  order-lg-2 left-container">
                        <img class="top-image" src="{{ asset('images/Vector -cta.png') }}" loading="lazy"
                            alt="" />
                        <div class="left-content text-left">
                            <h2>{{ __('brn.ready') }}</h2>

                            <p>
                                {{ __('brn.join_body') }}
                            </p>
                            <a href="#" class="button">
                                {{ __('brn.register_interest') }}
                                <i class="fa fa-arrow-right"></i>
                            </a>
                        </div>
                        <img class="bottom-image" src="{{ asset('images/Vector.png') }}" loading="lazy" loading="lazy"
                            alt="" />
                    </div>
                </div>
            </div>
        </section>

        @include('include.book-seat')
    </section>
@endsection

@include('include.bookjs')
