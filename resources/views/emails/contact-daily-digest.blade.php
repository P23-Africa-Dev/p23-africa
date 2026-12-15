@extends('emails.layouts.team')

@php
    $totals = $digest['totals'];
    $count = $totals['incomplete'];
    $preheader = $count === 0
        ? 'No incomplete enquiries on ' . $digest['date_label']
        : $count . ' ' . ($count === 1 ? 'person' : 'people') . " started the contact form but didn't send it";
    $intro = $count === 0
        ? 'Nobody left the contact form unfinished on ' . $digest['date_label'] . '. This email is sent every day, even when there is nothing to report, so you know the daily check is still running.'
        : 'These people moved past at least one slide of the contact form on ' . $digest['date_label'] . " but never sent it. Enquiries that were sent are not included; you already received those.";
    $buttonUrl = $digest['admin_url'];
    $buttonLabel = 'Open Incomplete enquiries';
    $footerNote = 'Covers midnight to midnight, ' . $digest['timezone'] . ' time. Times below are ' . $digest['timezone'] . ' time.';
    $tile = 'width:33%;padding:14px 8px;text-align:center;background:#f6f8f9;border-radius:10px;';
@endphp

@section('content')
    @if ($count > 0)
        <table role="presentation" width="100%" cellspacing="6" cellpadding="0" style="margin:0 0 8px;">
            <tr>
                <td style="{{ $tile }}"><div style="font-size:24px;font-weight:bold;color:#0e3b43;">{{ $totals['slide_2'] }}</div><div style="font-size:12px;color:#6b7a80;margin-top:2px;">stopped on slide 2</div></td>
                <td style="{{ $tile }}"><div style="font-size:24px;font-weight:bold;color:#a86400;">{{ $totals['slide_3'] }}</div><div style="font-size:12px;color:#6b7a80;margin-top:2px;">stopped on slide 3</div></td>
                <td style="{{ $tile }}"><div style="font-size:24px;font-weight:bold;color:#b3173f;">{{ $totals['send_failed'] }}</div><div style="font-size:12px;color:#6b7a80;margin-top:2px;">clicked send, didn't go through</div></td>
            </tr>
        </table>

        @foreach ($digest['people'] as $person)
            @php
                $accent = $person['send_failed'] ? '#b3173f' : ($person['reached_step'] >= 3 ? '#a86400' : '#0e3b43');
            @endphp
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:22px 0 0;border:1px solid #e3e8ea;border-top:4px solid {{ $accent }};border-radius:10px;">
                <tr>
                    <td style="padding:18px 18px 16px;">
                        <p style="margin:0;font-size:17px;font-weight:bold;color:#10181b;">
                            {{ $person['name'] }}@if ($person['company'])<span style="font-weight:normal;color:#6b7a80;"> from {{ $person['company'] }}</span>@endif
                        </p>
                        <p style="margin:6px 0 12px;font-size:13px;">
                            <span style="display:inline-block;padding:3px 10px;border-radius:999px;background:{{ $accent }};color:#ffffff;font-weight:bold;">{{ $person['stage'] }}</span>
                            @if ($person['followed_up'])
                                <span style="display:inline-block;padding:3px 10px;border-radius:999px;background:#1d7a4f;color:#ffffff;font-weight:bold;">Already followed up</span>
                            @endif
                        </p>

                        @include('emails.partials.team-rows', ['rows' => [
                            ['Email', $person['email'], $person['email'] ? 'mailto:' . $person['email'] : null],
                            ['Phone', $person['phone'], $person['phone'] ? 'tel:' . preg_replace('/[^0-9+]/', '', $person['phone']) : null],
                            ['Started', $person['started']],
                            ['Last active', $person['last_active']],
                        ]])

                        @foreach ($person['slides'] as $slide)
                            <p style="margin:18px 0 6px;font-size:12px;text-transform:uppercase;letter-spacing:.04em;font-weight:bold;color:#0e3b43;">
                                {{ $slide['title'] }}
                                @if (!$slide['reached'])
                                    <span style="color:#9aa6ab;font-weight:normal;text-transform:none;letter-spacing:0;"> (not reached)</span>
                                @elseif (!$slide['saved'])
                                    <span style="color:#9aa6ab;font-weight:normal;text-transform:none;letter-spacing:0;"> (reached, but answers are only saved when they press Send)</span>
                                @endif
                            </p>
                            @if ($slide['saved'] && count($slide['fields']) > 0)
                                @php
                                    $slideRows = [];
                                    foreach ($slide['fields'] as $fieldLabel => $fieldValue) {
                                        if (in_array($fieldLabel, ['Email', 'Phone', 'Name', 'Company'], true)) {
                                            continue; // already shown above
                                        }
                                        $slideRows[] = [$fieldLabel, $fieldValue];
                                    }
                                @endphp
                                @if (count($slideRows) > 0)
                                    @include('emails.partials.team-rows', ['rows' => $slideRows])
                                @endif
                            @endif
                        @endforeach

                        <p style="margin:16px 0 0;font-size:14px;">
                            <a href="{{ $person['url'] }}" style="color:#1d7fa6;font-weight:bold;text-decoration:none;">Open {{ $person['name'] }} in admin &rarr;</a>
                        </p>
                    </td>
                </tr>
            </table>
        @endforeach
    @endif
@endsection
