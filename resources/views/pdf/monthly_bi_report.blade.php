<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Analisis BI Bulanan - {{ $data['formatted_month'] }}</title>
    <style>
        @page {
            margin: 25px 30px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #2D3748;
            line-height: 1.4;
            font-size: 11px;
            background-color: #FFFFFF;
        }
        .header {
            border-bottom: 2px solid #00C48C;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header table {
            width: 100%;
        }
        .logo-text {
            font-size: 20px;
            font-weight: 800;
            color: #1A1A1A;
            letter-spacing: 0.5px;
        }
        .logo-subtext {
            font-size: 10px;
            color: #00C48C;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .report-title {
            text-align: right;
        }
        .report-title h2 {
            margin: 0;
            font-size: 16px;
            color: #1A1A1A;
        }
        .report-title p {
            margin: 2px 0 0 0;
            font-size: 10px;
            color: #718096;
        }

        /* KPI Cards Grid */
        .kpi-container {
            width: 100%;
            margin-bottom: 18px;
        }
        .kpi-card {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 10px 12px;
            width: 32%;
            box-sizing: border-box;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 8.5px;
            font-weight: bold;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .kpi-value {
            font-size: 16px;
            font-weight: 800;
            color: #1A1A1A;
            margin-top: 3px;
        }
        .kpi-sub {
            font-size: 8.5px;
            color: #00C48C;
            margin-top: 2px;
            font-weight: 600;
        }

        /* Section Styling */
        .section-title {
            font-size: 12px;
            font-weight: 700;
            color: #1A1A1A;
            margin-bottom: 8px;
            padding-left: 6px;
            border-left: 3px solid #00C48C;
        }

        /* Tables */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.data-table th {
            background-color: #EDF2F7;
            color: #4A5568;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 7px 10px;
            text-align: left;
            border-bottom: 1px solid #CBD5E0;
        }
        table.data-table td {
            padding: 7px 10px;
            border-bottom: 1px solid #E2E8F0;
            font-size: 10px;
            color: #2D3748;
        }
        table.data-table tr:nth-child(even) {
            background-color: #F8FAFC;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .text-emerald { color: #00C48C; font-weight: bold; }
        .text-blue { color: #3182CE; font-weight: bold; }
        .text-purple { color: #805AD5; font-weight: bold; }

        /* Insight Box */
        .insight-box {
            background-color: #F0FAF6;
            border: 1px solid #C6F6D5;
            border-left: 4px solid #00C48C;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 18px;
        }
        .insight-title {
            font-size: 10px;
            font-weight: 800;
            color: #22543D;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .insight-list {
            margin: 0;
            padding-left: 16px;
            color: #2D3748;
            font-size: 9.5px;
        }
        .insight-list li {
            margin-bottom: 3px;
        }

        .footer {
            margin-top: 25px;
            border-top: 1px solid #E2E8F0;
            padding-top: 10px;
            font-size: 8.5px;
            color: #A0AEC0;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="logo-text">EWWON COCO</div>
                    <div class="logo-subtext">Executive Monthly Business Intelligence</div>
                </td>
                <td class="report-title">
                    <h2>LAPORAN ANALISIS BI BULANAN</h2>
                    <p>Periode: <strong>{{ $data['formatted_month'] }}</strong></p>
                </td>
            </tr>
        </table>
    </div>

    <!-- Executive KPI Cards Grid (Row 1) -->
    <table class="kpi-container" cellspacing="0" cellpadding="0">
        <tr>
            <td class="kpi-card" style="margin-right: 2%;">
                <div class="kpi-label">TOTAL OMSET BULANAN</div>
                <div class="kpi-value text-emerald">Rp {{ number_format($data['total_revenue'], 0, ',', '.') }}</div>
                <div class="kpi-sub">
                    Growth: {{ $data['revenue_growth_percent'] >= 0 ? '+' : '' }}{{ $data['revenue_growth_percent'] }}% vs Bulan Lalu
                </div>
            </td>
            <td class="kpi-card" style="margin-right: 2%;">
                <div class="kpi-label">TOTAL TRANSAKSI</div>
                <div class="kpi-value text-blue">{{ number_format($data['total_transactions'], 0, ',', '.') }} Nota</div>
                <div class="kpi-sub">AOV: Rp {{ number_format($data['average_order_value'], 0, ',', '.') }} / nota</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">ESTIMASI GROSS PROFIT</div>
                <div class="kpi-value text-purple">Rp {{ number_format($data['gross_profit'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Margin Laba Kotor: {{ $data['gross_margin_percent'] }}%</div>
            </td>
        </tr>
    </table>

    <!-- Executive KPI Cards Grid (Row 2: Cost & Loyalty) -->
    <table class="kpi-container" cellspacing="0" cellpadding="0">
        <tr>
            <td class="kpi-card" style="margin-right: 2%;">
                <div class="kpi-label">ESTIMASI HPP / COGS (BOM)</div>
                <div class="kpi-value">Rp {{ number_format($data['total_cogs'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Total Biaya Bahan Baku Terpakai</div>
            </td>
            <td class="kpi-card" style="margin-right: 2%;">
                <div class="kpi-label">DISKON & PROMO BOGO</div>
                <div class="kpi-value" style="color: #E53E3E;">Rp {{ number_format($data['total_discount'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Termasuk BOGO: Rp {{ number_format($data['bogo_promo_cost'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">RETENSI & MEMBER BARU</div>
                <div class="kpi-value text-emerald">+{{ number_format($data['new_members_count'], 0, ',', '.') }} Member</div>
                <div class="kpi-sub">Rasio Trx: {{ $data['member_ratio_percent'] }}% ({{ number_format($data['total_member_trx'], 0, ',', '.') }} Trx)</div>
            </td>

        </tr>
    </table>

    <!-- Executive BI Insights Box -->
    <div class="insight-box">
        <div class="insight-title">💡 Executive BI Insights & Rekomendasi Bulanan</div>
        <ul class="insight-list">
            @foreach($data['insights'] as $insight)
                <li>{{ $insight }}</li>
            @endforeach
        </ul>
    </div>

    <!-- Section 1: Kanal Penjualan & Cabang Side-by-Side -->
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 49%; vertical-align: top;">
                <div class="section-title">1. Kanal Penjualan Bulanan</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kanal</th>
                            <th class="text-center">Trx</th>
                            <th class="text-right">Omset</th>
                            <th class="text-right">Kontribusi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Kasir (POS)</strong></td>
                            <td class="text-center">{{ number_format($data['pos_count'], 0, ',', '.') }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($data['pos_revenue'], 0, ',', '.') }}</td>
                            <td class="text-right font-bold">
                                {{ $data['total_revenue'] > 0 ? number_format(($data['pos_revenue'] / $data['total_revenue']) * 100, 1) : 0 }}%
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Online (Web/App)</strong></td>
                            <td class="text-center">{{ number_format($data['online_count'], 0, ',', '.') }}</td>
                            <td class="text-right font-bold">Rp {{ number_format($data['online_revenue'], 0, ',', '.') }}</td>
                            <td class="text-right font-bold">
                                {{ $data['total_revenue'] > 0 ? number_format(($data['online_revenue'] / $data['total_revenue']) * 100, 1) : 0 }}%
                            </td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 49%; vertical-align: top;">
                <div class="section-title">2. Performa Per Cabang</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Cabang</th>
                            <th class="text-right">Total Omset Bulanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['branch_stats'] as $b)
                            <tr>
                                <td><strong>{{ $b['name'] }}</strong></td>
                                <td class="text-right">Rp {{ number_format($b['total'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center">Pusat / Cabang Tunggal</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <!-- Section 2: Top 10 Produk Terlaris Bulan Ini -->
    <div class="section-title">3. Top 10 Produk Terlaris Bulan {{ $data['formatted_month'] }}</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th>Nama Produk</th>
                <th style="width: 22%;" class="text-center">Terjual (Qty)</th>
                <th style="width: 30%;" class="text-right">Total Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['top_products'] as $index => $prod)
                <tr>
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td><strong>{{ $prod['name'] }}</strong></td>
                    <td class="text-center font-bold">{{ number_format($prod['qty'], 0, ',', '.') }} porsi</td>
                    <td class="text-right font-bold text-emerald">Rp {{ number_format($prod['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center">Belum ada transaksi produk terdata bulan ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <!-- Section 3: Metode Pembayaran -->
    <div class="section-title">4. Metode Pembayaran Terpopuler</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Metode Pembayaran</th>
                <th class="text-center">Jumlah Transaksi</th>
                <th class="text-right">Total Nominal</th>
                <th class="text-right">Proporsi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['payment_methods'] as $pm)
                <tr>
                    <td><strong>{{ $pm['name'] }}</strong></td>
                    <td class="text-center">{{ number_format($pm['count'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($pm['amount'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold">
                        {{ $data['total_revenue'] > 0 ? number_format(($pm['amount'] / $data['total_revenue']) * 100, 1) : 0 }}%
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center">Belum ada data pembayaran bulan ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <!-- Footer -->
    <div class="footer">
        Dokumen Analisis BI Bulanan ini dihasilkan secara otomatis oleh <strong>Ewwon Coco Executive BI System</strong> pada {{ date('d-m-Y H:i:s') }}.
    </div>

</body>
</html>
