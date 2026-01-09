    <h2>Daily sales report ({{ $dateLabel }})</h2>

    <p>
        Total items sold: <strong>{{ $totalQty }}</strong><br>
        Total revenue: <strong>{{ number_format($totalRevenue, 2) }}</strong>
    </p>

    @if (empty($lines))
    <p>No sales today.</p>
    @else
    <table cellpadding="6" cellspacing="0" border="1">
        <thead>
            <tr>
                <th align="left">Product</th>
                <th align="right">Qty sold</th>
                <th align="right">Revenue</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lines as $line)
            <tr>
                <td>{{ $line['name'] }}</td>
                <td align="right">{{ $line['qty'] }}</td>
                <td align="right">€{{ number_format($line['revenue'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif