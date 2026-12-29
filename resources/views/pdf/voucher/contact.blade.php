<div class="contact wrap">
    <table>
        <tr>
            <td>
                <h2>Need help on your trip?</h2>
                <p>Contact {{ $brand['name'] }}. Please keep your Booking ID {{ $voucher->reference }} ready.</p>
            </td>
            <td class="details">
                <div class="title">{{ $brand['phone'] }}</div>
                <p>{{ $brand['email'] }}</p>
                <p>{{ $brand['address'] }}</p>
            </td>
        </tr>
    </table>
</div>
