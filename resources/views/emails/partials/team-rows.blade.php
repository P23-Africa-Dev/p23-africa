{{-- Label / value rows. $rows: array of [label, value, href|null]; empty values are skipped. --}}
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
    @foreach ($rows as $row)
        @php [$rowLabel, $rowValue] = $row; $rowHref = $row[2] ?? null; @endphp
        @if ($rowValue !== null && $rowValue !== '')
            <tr>
                <td style="padding:11px 12px 11px 0;border-bottom:1px solid #edf0f1;font-size:14px;color:#6b7a80;width:38%;vertical-align:top;">{{ $rowLabel }}</td>
                <td style="padding:11px 0;border-bottom:1px solid #edf0f1;font-size:14px;color:#1f2a2e;vertical-align:top;">
                    @if ($rowHref)
                        <a href="{{ $rowHref }}" style="color:#1d7fa6;text-decoration:none;">{{ $rowValue }}</a>
                    @else
                        {{ $rowValue }}
                    @endif
                </td>
            </tr>
        @endif
    @endforeach
</table>
