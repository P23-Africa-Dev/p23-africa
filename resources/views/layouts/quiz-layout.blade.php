<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="csrf-token" content="{{ csrf_token() }}">


        @yield('meta')
        @include('partials.hreflang')

        <title>@yield('title')</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
        <script src="https://kit.fontawesome.com/3df60fe6e2.js" crossorigin="anonymous" defer></script>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
        <link rel="stylesheet" href="{{ asset('css/navbar-v2.css') }}?v={{ filemtime(public_path('css/navbar-v2.css')) }}" />
        <link rel="stylesheet" href="{{ asset('css/quiz.css') }}?v={{ filemtime(public_path('css/quiz.css')) }}" />
        
        <meta property="og:image" content="https://p23africa.com/images/homepage-thumbnail-og.png">
        
        <!--<link rel="shortcut icon" href="{{ asset('images/logo.png') }}" type="image/x-icon">-->
        <link rel="shortcut icon" href="{{ asset('images/favicon-new.png') }}" type="image/x-icon">

        <style>
            .typing-text {
                display: inline;
                white-space: normal;
                border-right: 2px solid black;
                animation: blinkCursor 0.75s step-end infinite;
                font-family: inherit;
            }

            @keyframes blinkCursor {

                0%,
                100% {
                    border-color: transparent;
                }

                50% {
                    border-color: rgba(0, 0, 0, 0);
                }
            }

            @keyframes popIn {
                0% {
                    opacity: 0;
                    transform: scale(0.8);
                }

                60% {
                    opacity: 1;
                    transform: scale(1.1);
                }

                100% {
                    transform: scale(1);
                }
            }

            .animate-pop-in {
                animation: popIn 0.6s ease-out;
            }
        </style>
    </head>

    <body class="quiz-page-shell">
        @include('partials.language-suggestion')
        @include('layouts.includes.navbar-v2', ['theme' => 'light', 'active' => ''])

        <main>
            @yield('content')
        </main>

        <footer class="quiz-footer no-print" role="contentinfo">
            <div class="quiz-footer__inner">
                <div class="quiz-footer__grid">
                    <div>
                        <a href="{{ locale_route('homepage') }}" aria-label="P23 Africa Homepage">
                            <img src="{{ asset('images/logo.png') }}" alt="P23 Africa" class="quiz-footer__logo" loading="lazy">
                        </a>
                        <p class="quiz-footer__reg">{{ __('footer.company') }}</p>
                    </div>

                    <div class="quiz-footer__links">
                        <a href="{{ locale_route('homepage') }}">{{ __('nav.home') }}</a>
                        <a href="{{ locale_route('services') }}">{{ __('nav.how_it_works') }}</a>
                        <a href="{{ locale_route('quiz') }}">{{ __('nav.quiz') }}</a>
                    </div>

                    <div>
                        <p class="quiz-footer__heading">{{ __('footer.contact_us') }}</p>
                        <div class="quiz-footer__socials">
                            <a href="https://linkedin.com/company/p23-africa/" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
                            <a href="https://facebook.com/p23africa" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                            <a href="https://www.instagram.com/p23africa/" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                            <a href="https://www.youtube.com/channel/UCmhdbCCyjpINgZ0Fgu20ZBQ" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                        </div>
                    </div>

                    <div>
                        <p class="quiz-footer__heading">{{ __('footer.subscribe_title') }}</p>
                        <form class="quiz-footer__subscribe-form" action="#" method="POST" onsubmit="event.preventDefault();">
                            @csrf
                            <input type="email" placeholder="{{ __('footer.email_placeholder') }}" aria-label="{{ __('footer.email_placeholder') }}" required>
                            <button type="submit" aria-label="{{ __('footer.subscribe') }}"><i class="bi bi-arrow-right"></i></button>
                        </form>
                    </div>
                </div>

                <div class="quiz-footer__bottom">
                    {{ __('footer.copyright') }} &bull;
                    <a href="{{ locale_route('privacy') }}">{{ __('footer.privacy') }}</a> &bull;
                    <a href="{{ locale_route('terms') }}">{{ __('footer.terms') }}</a>
                </div>
            </div>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            // Quiz Navbar Toggler Icon (null-safe on pages without a navbar)
            const navbarToggler = document.querySelector(".navbar-toggler");
            if (navbarToggler) {
                const togglerIcon = navbarToggler.querySelector(".navbar-toggler-icon");
                navbarToggler.addEventListener("click", () => {
                    if (!togglerIcon) return;
                    if (navbarToggler.getAttribute("aria-expanded") === "true") {
                        togglerIcon.classList.remove("navbar-toggler-icon");
                        togglerIcon.innerHTML = '<i class="bi bi-x-lg fs-4"></i>';
                    } else {
                        togglerIcon.classList.add("navbar-toggler-icon");
                        togglerIcon.innerHTML = "";
                    }
                });
            }
        </script>
        @include('partials.scroll-reveal')
    </body>

</html>
