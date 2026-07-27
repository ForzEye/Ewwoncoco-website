<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan Harian - {{ $data['date_formatted'] }}</title>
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

        /* KPI Cards */
        .kpi-container {
            width: 100%;
            margin-bottom: 20px;
        }
        .kpi-card {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 10px 12px;
            width: 48%;
            box-sizing: border-box;
        }
        .kpi-label {
            font-size: 9px;
            font-weight: bold;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .kpi-value {
            font-size: 18px;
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
            margin-bottom: 18px;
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

        .footer {
            margin-top: 30px;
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
                    <div class="logo-subtext">Business Intelligence System</div>
                </td>
                <td class="report-title">
                    <h2>LAPORAN PENJUALAN HARIAN</h2>
                    <p>{{ $data['date_formatted'] }}</p>
                </td>
            </tr>
        </table>
    </div>

    <!-- Executive KPI Cards Grid -->
    <table class="kpi-container" cellspacing="0" cellpadding="0">
        <tr>
            <td class="kpi-card" style="margin-right: 4%;">
                <div class="kpi-label">TOTAL OMSET HARIAN</div>
                <div class="kpi-value text-emerald">Rp {{ number_format($data['total_revenue'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Dari {{ $data['total_transactions'] }} Transaksi (AOV: Rp {{ number_format($data['average_order_value'], 0, ',', '.') }})</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">ESTIMASI GROSS PROFIT (LABA KOTOR)</div>
                <div class="kpi-value" style="color: #2B6CB0;">Rp {{ number_format($data['gross_profit'], 0, ',', '.') }}</div>
                <div class="kpi-sub">Gross Margin: {{ $data['gross_margin_percent'] }}% | Total HPP: Rp {{ number_format($data['total_cogs'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <!-- Channel Breakdown -->
    <div class="section-title">1. Rincian Kanal Penjualan & Diskon</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Kanal Penjualan</th>
                <th class="text-center">Jumlah Transaksi</th>
                <th class="text-right">Total Pendapatan</th>
                <th class="text-right">Kontribusi Omset</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Kasir (POS Direct)</strong></td>
                <td class="text-center">{{ $data['pos_count'] }} Nota</td>
                <td class="text-right font-bold">Rp {{ number_format($data['pos_revenue'], 0, ',', '.') }}</td>
                <td class="text-right font-bold">
                    {{ $data['total_revenue'] > 0 ? number_format(($data['pos_revenue'] / $data['total_revenue']) * 100, 1) : 0 }}%
                </td>
            </tr>
            <tr>
                <td><strong>Pesanan Online (Web/App)</strong></td>
                <td class="text-center">{{ $data['online_count'] }} Order</td>
                <td class="text-right font-bold">Rp {{ number_format($data['online_revenue'], 0, ',', '.') }}</td>
                <td class="text-right font-bold">
                    {{ $data['total_revenue'] > 0 ? number_format(($data['online_revenue'] / $data['total_revenue']) * 100, 1) : 0 }}%
                </td>
            </tr>
            <tr style="background-color: #FEFCBF;">
                <td><strong>Total Diskon & Biaya Promo Diberikan</strong></td>
                <td class="text-center">-</td>
                <td class="text-right font-bold" style="color: #C05621;">Rp {{ number_format($data['total_discount'], 0, ',', '.') }}</td>
                <td class="text-right font-bold" style="color: #C05621;">
                    @if($data['bogo_promo_cost'] > 0)
                        Inc. BOGO Rp {{ number_format($data['bogo_promo_cost'], 0, ',', '.') }}
                    @else
                        Potongan Margin
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Alert Stok & Bahan Baku -->
    <div class="section-title">2. Alert Kesehatan Stok & Bahan Baku (Kritis)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Kategori</th>
                <th>Nama Item / Bahan Baku</th>
                <th class="text-center">Sisa Stok Saat Ini</th>
                <th class="text-center">Stok Minimal</th>
                <th class="text-center">Status Alert</th>
            </tr>
        </thead>
        <tbody>
            @php
                $hasStockAlerts = false;
            @endphp
            @foreach($data['low_stock_products'] as $prod)
                @php $hasStockAlerts = true; @endphp
                <tr style="{{ $prod['is_out_of_stock'] ? 'background-color: #FFF5F5;' : '' }}">
                    <td><span style="font-size: 8.5px; font-weight: bold; padding: 2px 5px; background-color: #EDF2F7; border-radius: 4px;">PRODUK</span></td>
                    <td><strong>{{ $prod['name'] }}</strong></td>
                    <td class="text-center font-bold" style="{{ $prod['is_out_of_stock'] ? 'color: #E53E3E;' : 'color: #DD6B20;' }}">
                        {{ $prod['stock'] }} {{ $prod['unit'] }}
                    </td>
                    <td class="text-center">{{ $prod['min_stock'] }} {{ $prod['unit'] }}</td>
                    <td class="text-center font-bold" style="{{ $prod['is_out_of_stock'] ? 'color: #E53E3E;' : 'color: #DD6B20;' }}">
                        {{ $prod['is_out_of_stock'] ? 'HABIS (OUT OF STOCK)' : 'MENIPIS (LOW STOCK)' }}
                    </td>
                </tr>
            @endforeach
            @foreach($data['low_stock_ingredients'] as $ing)
                @php $hasStockAlerts = true; @endphp
                <tr style="{{ $ing['is_out_of_stock'] ? 'background-color: #FFF5F5;' : '' }}">
                    <td><span style="font-size: 8.5px; font-weight: bold; padding: 2px 5px; background-color: #E2E8F0; border-radius: 4px;">BAHAN BAKU</span></td>
                    <td><strong>{{ $ing['name'] }}</strong></td>
                    <td class="text-center font-bold" style="{{ $ing['is_out_of_stock'] ? 'color: #E53E3E;' : 'color: #DD6B20;' }}">
                        {{ $ing['stock'] }} {{ $ing['unit'] }}
                    </td>
                    <td class="text-center">{{ $ing['min_stock'] }} {{ $ing['unit'] }}</td>
                    <td class="text-center font-bold" style="{{ $ing['is_out_of_stock'] ? 'color: #E53E3E;' : 'color: #DD6B20;' }}">
                        {{ $ing['is_out_of_stock'] ? 'HABIS (OUT OF STOCK)' : 'MENIPIS (LOW STOCK)' }}
                    </td>
                </tr>
            @endforeach
            @if(!$hasStockAlerts)
                <tr>
                    <td colspan="5" class="text-center" style="color: #38A169; font-weight: bold;">
                        [OK] Seluruh stok produk dan bahan baku berada dalam kondisi aman & mencukupi.
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    <!-- Rincian Shift & Petugas Kasir POS -->
    <div class="section-title">3. Rincian Shift & Petugas Kasir POS (Open & Close Shift)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Petugas Kasir</th>
                <th>Cabang</th>
                <th class="text-center">Jam Buka - Jam Tutup</th>
                <th class="text-right">Kas Awal</th>
                <th class="text-right">Kas Akhir</th>
                <th class="text-center">Status Shift</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['shift_details'] as $shift)
                <tr>
                    <td><strong>{{ $shift['cashier_name'] }}</strong></td>
                    <td>{{ $shift['branch_name'] }}</td>
                    <td class="text-center font-mono">{{ $shift['opened_at'] }} - {{ $shift['closed_at'] }}</td>
                    <td class="text-right">Rp {{ number_format($shift['opening_cash'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($shift['closing_cash'], 0, ',', '.') }}</td>
                    <td class="text-center font-bold" style="{{ $shift['is_closed'] ? 'color: #2F855A;' : 'color: #DD6B20;' }}">
                        {{ $shift['status'] }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada aktivitas shift kasir pada tanggal ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Pengawasan VOID & Pembatalan Order -->
    <div class="section-title">4. Pengawasan VOID Kasir & Pembatalan Order</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Indikator Pengawasan</th>
                <th class="text-center">Jumlah Kejadian</th>
                <th>Status Operasional & Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Transaksi VOID (Kasir POS)</strong></td>
                <td class="text-center font-bold" style="{{ $data['total_void_count'] > 0 ? 'color: #E53E3E;' : 'color: #2F855A;' }}">
                    {{ $data['total_void_count'] }} Transaksi VOID
                </td>
                <td>
                    @if($data['total_void_count'] > 0)
                        <span style="color: #E53E3E; font-weight: bold;">[ALERT] Membutuhkan perhatian manajemen untuk verifikasi kasir.</span>
                    @else
                        <span style="color: #2F855A; font-weight: bold;">[OK] Bebas void (Operasional kasir berjalan bersih).</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td><strong>Pesanan Online Ditolak/Batal</strong></td>
                <td class="text-center font-bold" style="{{ $data['rejected_online_count'] > 0 ? 'color: #DD6B20;' : 'color: #2F855A;' }}">
                    {{ $data['rejected_online_count'] }} Order Batal
                </td>
                <td>
                    @if($data['rejected_online_count'] > 0)
                        <span style="color: #DD6B20; font-weight: bold;">[ALERT] Pesanan online gagal dikonfirmasi.</span>
                    @else
                        <span style="color: #2F855A; font-weight: bold;">[OK] Semua pesanan online terlayani.</span>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Shift Kasir & Customer Retention -->
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 49%; vertical-align: top;">
                <div class="section-title">5. Metode Pembayaran</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Metode</th>
                            <th class="text-center">Trx</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['payment_methods'] as $pm)
                            <tr>
                                <td><strong>{{ $pm['name'] }}</strong></td>
                                <td class="text-center">{{ $pm['count'] }}</td>
                                <td class="text-right">Rp {{ number_format($pm['amount'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center">Belum ada transaksi</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 49%; vertical-align: top;">
                <div class="section-title">6. Retensi Member & Loyalty</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Metode / Indikator</th>
                            <th class="text-right">Nilai / Statistik</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Transaksi Dari Member</strong></td>
                            <td class="text-right font-bold text-emerald">{{ $data['total_member_trx'] }} Trx ({{ $data['member_ratio_percent'] }}%)</td>
                        </tr>
                        <tr>
                            <td><strong>Poin Loyalty Diberikan</strong></td>
                            <td class="text-right font-bold">+{{ number_format($data['points_earned'], 0, ',', '.') }} Pts</td>
                        </tr>
                        <tr>
                            <td><strong>Poin Loyalty Ditukarkan</strong></td>
                            <td class="text-right font-bold" style="color: #C05621;">-{{ number_format($data['points_redeemed'], 0, ',', '.') }} Pts</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <!-- Top Selling Products -->
    <div class="section-title">7. Top Produk Terlaris Hari Ini</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th>Nama Produk</th>
                <th style="width: 25%;" class="text-center">Terjual (Qty)</th>
                <th style="width: 30%;" class="text-right">Total Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['top_products'] as $index => $prod)
                <tr>
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td><strong>{{ $prod['name'] }}</strong></td>
                    <td class="text-center font-bold">{{ number_format($prod['qty'], 0, ',', '.') }} porsi</td>
                    <td class="text-right font-bold text-emerald">
                        @if($prod['total'] > 0)
                            Rp {{ number_format($prod['total'], 0, ',', '.') }}
                        @else
                            <span style="color: #DD6B20; font-size: 9px;">Gratis Promo</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center">Belum ada produk terjual hari ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <!-- Footer -->
    <div class="footer">
        Dokumen ini dihasilkan secara otomatis oleh <strong>Ewwon Coco Automated Executive BI System</strong> pada {{ date('d-m-Y H:i:s') }}.
    </div>

</body>
</html>
