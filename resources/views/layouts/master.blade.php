<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    {{-- <meta name="csrf-token" content="{{ csrf_token() }}"> --}}
    <title> @yield('title') </title>

    <!--<link rel="shortcut icon" href="{{ asset('images/logo.png') }}" type="image/x-icon">-->
    <link rel="shortcut icon" href="{{ asset('images/favicon-new.png') }}" type="image/x-icon">
    <meta property="og:image" content="https://p23africa.com/images/homepage-thumbnail-og.png">

    @yield('meta')
    @include('partials.hreflang')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/navbar-v2.css') }}?v={{ filemtime(public_path('css/navbar-v2.css')) }}">
    <script src="https://kit.fontawesome.com/3df60fe6e2.js" crossorigin="anonymous" defer></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet"
        crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet"></noscript>

    <link
        href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=Montserrat:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet" media="print" onload="this.media='all'" />
    <noscript>
        <link
            href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700;900&family=Montserrat:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap"
            rel="stylesheet" />
    </noscript>

    @hasSection('defer_jquery')
        <script src="https://code.jquery.com/jquery-3.6.0.min.js" defer></script>
    @else
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>

    @stack('head-scripts')


    <style>
        .nav-link.active-custom {
            color: #0D4036 !important;
            font-weight: 800 !important;
        }

        .animate-on-scroll {
            opacity: 0;
            transform: translateY(40px);
            transition: all 0.6s ease-out;
        }

        .animate-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* .content-section {
                padding: 100px;
                background: white;
                margin: 50px;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
                border-radius: 10px;
            } */

        /* Apply animation styles ONLY to sections with 'animate-on-scroll' */
    </style>
    {{-- <script>
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
        </script> --}}
</head>

<body class="@yield('body_class')">
    @include('partials.language-suggestion')
    {{-- NAVBAR --}}
    @hasSection('navbar')
        @yield('navbar')
    @elseif (!View::hasSection('hide_navbar'))
        @include('layouts.includes.navbar')
    @endif


    <main class="">
        @yield('content')
    </main>



    @hasSection('footer')
        @yield('footer')
    @else
        @include('layouts.includes.footer')
    @endif


    <script src="{{ asset('js/script.js') }}?v=2" defer></script>
    <script src="{{ asset('js/master.js') }}" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous" defer>
    </script>

    <script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/ScrollTrigger.min.js" defer></script>


    <script>
        document.addEventListener("DOMContentLoaded", () => {
            let isScrolled = false;
            const navbar = document.getElementById('navbar');
            const navLinks = document.querySelectorAll('#nav .nav-link');

            if (navbar) {
                window.addEventListener('scroll', () => {
                    const scroll = window.scrollY || document.documentElement.scrollTop;
                    if (scroll > 100) {
                        navbar.classList.add('bg-scrolling');
                        isScrolled = true;
                    } else {
                        navbar.classList.remove('bg-scrolling');
                        isScrolled = false;
                        navLinks.forEach((link) => link.classList.remove('active-custom'));
                    }
                }, { passive: true });
            }

            navLinks.forEach((link) => {
                link.addEventListener('click', () => {
                    if (isScrolled) {
                        navLinks.forEach((l) => l.classList.remove('active-custom'));
                        link.classList.add('active-custom');
                    }
                });
            });

            // ANIMATE ON SCROLL (below-the-fold sections only)
            const sections = document.querySelectorAll(".animate-on-scroll");
            if (sections.length) {
                const observer = new IntersectionObserver((entries, obs) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add("visible");
                            obs.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.2 });

                sections.forEach(section => observer.observe(section));
            }

            if (window.gsap && window.ScrollTrigger && document.querySelector('.network-content')) {
                gsap.registerPlugin(ScrollTrigger);

                const networkTimeline = gsap.timeline({
                    scrollTrigger: {
                        trigger: ".network-content",
                        start: "top 50%",
                        toggleActions: "restart none restart none",
                    }
                });

                networkTimeline.fromTo(
                    ".left-card-image", { x: -220, opacity: 0 }, { x: 0, opacity: 1, duration: 2.5, ease: "power3.out" }
                );
                networkTimeline.fromTo(
                    ".right-card-image", { x: 220, opacity: 0 }, { x: 0, opacity: 1, duration: 2.5, ease: "power3.out" }, "<"
                );
                networkTimeline.fromTo(
                    ".network-content-top", { opacity: 0 }, { opacity: 1, duration: 0.4, delay: 1, ease: "power2.out" }, "<"
                );
            }
        });
    </script>
    @include('partials.scroll-reveal')
</body>

</html>
