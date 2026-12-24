@extends('layouts.quiz-layout')
@section('title', __('quiz.quiz_title'))

@section('meta')
    <meta name="description"
        content="{{ __('quiz.meta') }}">
    <meta name="keywords"
        content="{{ __('quiz.meta') }}">
    <meta name="author" content="Nurudeen O. Daniju">
    <meta name="generator" content="{{ __('quiz.meta_generator') }}">
    <meta property="og:image" content="{{ asset('images/intro-bg.png') }}">
@endsection

@section('content')
    <section class="quiz-section">
        <div class="">
            <div class="content-container align-items-center">
                <div class="quiz-content container">
                    <div class="intro-content">
                        <h1><strong>{{ __('quiz.losing') }}</strong></h1>
                        <p class="intro-para">
                            {{ __('quiz.intro') }}
                        </p>
                    </div>
                    <div class="box-content-area mt-5">
                        <img class="main-side-bg" src="{{ asset('images/main-side-bg.png') }}" alt="" />
                        <div class="box-content">
                            <a href="{{ locale_route('start-quiz') }}" class="btn quiz-button">{{ __('quiz.start_now') }} <i class="bi bi-arrow-right"></i></a>
                            <p class="quiz-hint">
                                {{ __('quiz.hint') }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="quiz-image-area d-flex justify-content-center align-items-center">
                    <div class="quiz-intro-overlay"></div>
                    <img src="{{ asset('images/quiz-desktop.png') }}" alt="{{ __('quiz.alt_people') }}"
                        class="img-fluid d-none d-lg-block" />
                    <img src="{{ asset('images/quiz-mobile.png') }}" alt="{{ __('quiz.alt_people') }}"
                        class="img-fluid d-block d-lg-none" />
                </div>
            </div>
        </div>
    </section>
@endsection
