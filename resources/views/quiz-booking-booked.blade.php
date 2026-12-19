@extends('layouts.master')
@section('title', __('contact.flow.discovery_confirmed') . ' | P23 Africa')
@section('body_class', 'p23-black-navbar-page')
@section('meta')
    <meta name="robots" content="noindex, nofollow">
    <style>
        .quiz-booked {
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 140px 20px 80px;
        }

        .quiz-booked__card {
            max-width: 560px;
            width: 100%;
            text-align: center;
            background: #ffffff;
            border-radius: 22px;
            padding: 44px 32px;
            box-shadow: 0 24px 60px rgba(0, 60, 50, 0.12);
        }

        .quiz-booked__card h1 {
            font-size: clamp(24px, 3vw, 32px);
            color: #003c32;
            margin: 0 0 14px;
        }

        .quiz-booked__card p {
            color: #475569;
            line-height: 1.6;
            margin: 0 0 10px;
        }

        .quiz-booked__when {
            font-weight: 600;
            color: #003c32;
            margin: 18px 0 26px !important;
        }

        .quiz-booked__btn {
            display: inline-block;
            background: #591044;
            color: #ffffff;
            text-decoration: none;
            padding: 12px 26px;
            border-radius: 999px;
            font-weight: 600;
        }

        .quiz-booked__btn:hover,
        .quiz-booked__btn:focus-visible {
            color: #ffffff;
            opacity: 0.92;
        }
    </style>
@endsection
@section('content')
    @php
        $when = null;
        try {
            if (!empty($booked['preferred_date']) && !empty($booked['preferred_time'])) {
                $when = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $booked['preferred_date'] . ' ' . $booked['preferred_time'])
                    ->locale(app()->getLocale())
                    ->isoFormat('dddd D MMMM YYYY, HH:mm') . ' ' . ($booked['timezone'] === 'Africa/Lagos' ? 'WAT' : ($booked['timezone'] ?? ''));
            }
        } catch (\Throwable $e) {
            $when = null;
        }
    @endphp
    <section class="quiz-booked" aria-labelledby="quizBookedTitle">
        <div class="quiz-booked__card">
            <h1 id="quizBookedTitle">{{ __('contact.flow.quiz_booking_done_title') }}</h1>
            <p>{{ __('contact.flow.quiz_booking_done_body', ['email' => $quiz->email]) }}</p>
            @if ($when)
                <p class="quiz-booked__when">{{ $when }}</p>
            @endif
            <a class="quiz-booked__btn" href="{{ locale_route('homepage') }}">{{ __('consultation.return_home') }}</a>
        </div>
    </section>
@endsection
@section('footer')
    @include('layouts.includes.footer3')
@endsection
