{{-- Letterhead. Needs $brand (see Modules\Booking\Services\TicketPdf) and $label. --}}
<div style="border-bottom: 2px solid #012f63; padding-bottom: 20px; margin-bottom: 20px;">
    <table style="width: 100%; margin: 0; border-collapse: collapse;">
        <tr>
            <td style="border: 0; padding: 0; font-size: 28px; font-weight: bold; color: #012f63; vertical-align: top;">
                @if($brand['logo_path'])
                    <img src="{{ $brand['logo_path'] }}" alt="{{ $brand['name'] }}" style="max-height: 50px; max-width: 220px;">
                @else
                    {{ $brand['name'] }}
                @endif
            </td>
            <td style="border: 0; padding: 0; width: 55%; text-align: right; font-size: 12px; color: #666; vertical-align: top;">
                <span style="display: block; font-size: 22px; font-weight: bold; color: #012f63; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 8px;">{{ $label }}</span>
                <strong>{{ $brand['name'] }}</strong><br>
                Email: {{ $brand['email'] }}<br>
                Phone: {{ $brand['phone'] }}<br>
                Address: {{ $brand['address'] }}
                @if($brand['gst_number'])
                    <br>GST: {{ $brand['gst_number'] }}
                @endif
            </td>
        </tr>
    </table>
</div>
