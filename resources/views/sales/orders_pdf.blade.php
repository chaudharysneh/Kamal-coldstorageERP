<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Sales Orders Report</title>
    <style>
        @page {
            size: A4;
            margin: 1mm 1mm;
        }

        .info-section {
            width: 100%;
            display: block;
            /* change from flex */
            overflow: hidden;
            margin-bottom: 10px;
        }

        .info-section>div:first-child {
            float: left;
        }

        .info-section>.report-info {
            float: right;
            text-align: right;
        }

        body {
            font-family: 'Helvetica Neue', 'Helvetica', Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 0;
            background: white;
        }

        .pdf-wrapper {
            margin-top: 3mm;
        }

        /* Clean layout - no outer border/shadow */
        .card-body {
            width: 95%;
            min-height: 95%;
            padding: 3mm;
            margin: auto;
            box-sizing: border-box;
            background: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border: 1px solid black;
            font-size: 12px;
        }

        .logo img {
            height: 50px;
            max-width: 100px;
            object-fit: contain;
        }

        .company-info-header {
            text-align: center;
            line-height: 1.4;
            font-size: 10px !important;
        }

        /* INFO SECTION */
        .info-section {
            display: flex;
            justify-content: space-between;
            line-height: 1.4;
            font-size: 11px;
            margin-bottom: 10px;
        }

        .report-info {
            text-align: right;
            font-weight: bold;
        }

        /* TABLE STYLE */
        .table-style {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 12px;
        }

        .table-style th,
        .table-style td {
            border: 1px solid #dee2e6;
            padding: 6px 8px;
            text-align: center;
        }

        .table-style-wide {
            font-size: 10px;
            table-layout: fixed;
        }

        .table-style-wide th,
        .table-style-wide td {
            padding: 4px;
            word-wrap: break-word;
        }

        .table-style th {
            background: #ff9f43;
            color: #fff;
            font-weight: 600;
        }

        .table-style tr:nth-child(even) {
            background: #fafafa;
        }

        /* SECTION TITLE */
        h3.section-title {
            margin-top: 12px;
            font-size: 13px;
            font-weight: bold;
            border-left: 3px solid #b3b6b9;
            padding-left: 6px;
            color: #333;
        }

        /* TOTAL BOX */
        .total-box {
            display: flex;
            justify-content: flex-end;
            margin-top: 6px;
        }

        .total-box table {
            width: auto;
            border: none;
            font-size: 11px;
        }

        .total-box td {
            border: none;
            padding: 4px 8px;
        }

        .total-label {
            background: #f7f7f7;
            font-weight: bold;
            border-radius: 4px 0 0 4px;
        }

        .total-amount {
            background: #f0f4ff;
            font-weight: bold;
            color: #333;
            border-radius: 0 4px 4px 0;
        }
    </style>
</head>

<body>
    @php
        $setting = $setting ?? new \App\Models\Setting([
            'name' => 'Fablead Developer & Technolab',
            'email' => 'info@gmail.com',
            'phone' => '1234567890',
            'address' => 'Adajan Surat',
            'logo' => 'admin/assets/img/logo-image.jpg',
            'currency_symbol' => '₹',
            'currency_position' => 'left',
        ]);
    @endphp
    <div class="pdf-wrapper">
        <div class="card-body">
            <!-- HEADER -->
            <table style="width:100%; margin-bottom: 10px; border-collapse: collapse;">
                <tr>
                    <!-- Logo -->
                    <td style="width: 150px; vertical-align: middle;">
                        @if (!empty($setting->logo) && file_exists(public_path($setting->logo)))
                            @php
                                $logoPath = public_path($setting->logo);
                                $logoData = base64_encode(file_get_contents($logoPath));
                                $logoMime = mime_content_type($logoPath);
                            @endphp
                            <img src="data:{{ $logoMime }};base64,{{ $logoData }}" alt="Company Logo"
                                style="height: 60px; width: auto;">
                        @endif
                    </td>

                    <!-- Company Info -->
                    <td style="vertical-align: middle; text-align: right; padding-left: 15px;">
                        <h3 style="margin: 0; text-transform: uppercase; font-size: 16px; color: #000;">
                            {{ $setting->name ?? '' }}
                        </h3>
                        <small style="text-transform: uppercase; font-size: 14px;">
                            {{ $setting->address ?? '' }}<br>
                            Phone: {{ $setting->phone ?? '' }} |
                            Email: <span style="text-transform: none;">{{ $setting->email ?? '' }}</span>
                        </small>
                    </td>
                </tr>
            </table>

            <hr style="height: 2px; background-color: #d7cdcd; border: none; margin-top: 0; margin-bottom: 10px;">


            <!-- INFO SECTION -->
            <table style="width:100%; margin-bottom:5px;">
                <tr>
                    <td style="text-align:left;">
                        <h3 class="section-title">Sales Orders</h3>
                    </td>
                    <td style="text-align:right; font-weight:bold;">
                        Report Date: {{ \Carbon\Carbon::now()->format('d M Y') }}
                    </td>
                </tr>
            </table>

            <!-- SALES ORDERS TABLE -->

            <table class="table-style {{ count($columns) > 8 || isset($columns['irn']) ? 'table-style-wide' : '' }}">
                <thead>
                    <tr>
                        @foreach ($columns as $label)
                            <th>{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            @foreach ($columns as $column => $label)
                                @php $value = \App\Exports\SalesOrderColumns::value($order, $column, 'd M Y'); @endphp
                                <td>{{ is_float($value) ? number_format($value, 2) : ($column === 'payment_status' ? ucfirst($value) : $value) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if (isset($columns['total']))
                <div class="total-box">
                    <table>
                        <tr>
                            <td class="total-label">Grand Total</td>
                            <td class="total-amount">{{ number_format($orders->sum('total_amount'), 2) }}</td>
                        </tr>
                    </table>
                </div>
            @endif
        </div>
    </div>
</body>

</html>
