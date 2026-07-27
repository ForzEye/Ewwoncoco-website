<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class InsightService
{
    public static function generateAdminInsights($stats, $todayStats, $chartData, $merchantId = null)
    {
        $insights = [];

        // 1. Revenue Insight with intelligent thresholding & natural business phrasing
        $rev = $todayStats['revenue'];
        if ($rev > 0) {
            $formattedRev = number_format($rev, 0, ',', '.');
            if ($rev >= 1000000) {
                $insights[] = [
                    'type' => 'success',
                    'title' => 'Performa Omzet Sangat Baik',
                    'text' => 'Omzet hari ini mencapai Rp ' . $formattedRev . '! Hasil yang luar biasa. Pertahankan kecepatan pelayanan dan pastikan stok produk terlaris tetap terjaga.',
                    'icon' => 'TrendingUp',
                ];
            } elseif ($rev >= 300000) {
                $insights[] = [
                    'type' => 'info',
                    'title' => 'Penjualan Stabil',
                    'text' => 'Omzet hari ini mencapai Rp ' . $formattedRev . '. Untuk melipatgandakan omzet, tawarkan topping tambahan atau promo hemat ke setiap pembeli.',
                    'icon' => 'TrendingUp',
                ];
            } else {
                $insights[] = [
                    'type' => 'warning',
                    'title' => 'Peluang Peningkatan Omzet',
                    'text' => 'Omzet hari ini baru Rp ' . $formattedRev . '. Segera bagikan promo BOGO atau voucher diskon ke grup pelanggan untuk mendongkrak penjualan!',
                    'icon' => 'AlertCircle',
                ];
            }
        } else {
            $insights[] = [
                'type' => 'warning',
                'title' => 'Belum Ada Penjualan',
                'text' => 'Belum ada transaksi tercatat hari ini. Cek kesiapan outlet, aktifkan promo BOGO, dan sebar voucher untuk menarik pembeli.',
                'icon' => 'AlertCircle',
            ];
        }

        // 2. Orders Trend
        $totalOrders = $stats['total_orders'];
        if ($totalOrders > 0) {
            $insights[] = [
                'type' => 'info',
                'title' => 'Volume Transaksi',
                'text' => 'Sebanyak ' . $totalOrders . ' pesanan telah berhasil diproses. Tingkatkan pesanan online web/app untuk memperluas jangkauan pembeli.',
                'icon' => 'ShoppingBag',
            ];
        }

        // 3. Efficiency Insight
        if ($todayStats['voids'] > 2) {
            $insights[] = [
                'type' => 'warning',
                'title' => 'Pengawasan Void Kasir',
                'text' => 'Terdeteksi ' . $todayStats['voids'] . ' transaksi batal (void) hari ini. Disarankan melakukan audit kasir untuk memastikan operasional bersih.',
                'icon' => 'AlertCircle',
            ];
        }

        // 4. Time-based (Dynamic prediction based on 30-day transaction data)
        $busyHoursStr = '';
        $isBusyNow = false;

        if ($merchantId) {
            $startDate = now()->subDays(30)->startOfDay();
            
            // Query orders - Support SQLite during testing or MySQL in production
            $isSqlite = DB::connection()->getDriverName() === 'sqlite';
            $hourFunction = $isSqlite ? "strftime('%H', created_at)" : "HOUR(created_at)";
            $posHourFunction = $isSqlite ? "strftime('%H', transaction_at)" : "HOUR(transaction_at)";

            $orderCounts = DB::table('orders')
                ->where('merchant_id', $merchantId)
                ->where('created_at', '>=', $startDate)
                ->select(DB::raw("CAST($hourFunction AS SIGNED) as hour, count(*) as count"))
                ->groupBy(DB::raw("CAST($hourFunction AS SIGNED)"))
                ->get()
                ->pluck('count', 'hour')
                ->all();

            // Query POS transactions
            $posCounts = DB::table('pos_transactions')
                ->where('merchant_id', $merchantId)
                ->where('transaction_at', '>=', $startDate)
                ->select(DB::raw("CAST($posHourFunction AS SIGNED) as hour, count(*) as count"))
                ->groupBy(DB::raw("CAST($posHourFunction AS SIGNED)"))
                ->get()
                ->pluck('count', 'hour')
                ->all();

            // Merge counts by hour
            $hourlyCounts = [];
            for ($h = 0; $h < 24; $h++) {
                $count = ($orderCounts[$h] ?? 0) + ($posCounts[$h] ?? 0);
                if ($count > 0) {
                    $hourlyCounts[$h] = $count;
                }
            }

            if (!empty($hourlyCounts)) {
                // Calculate average of active hours
                $avgCount = array_sum($hourlyCounts) / count($hourlyCounts);
                
                // Peak hours are those >= average
                $peakHours = [];
                foreach ($hourlyCounts as $hour => $count) {
                    if ($count >= $avgCount) {
                        $peakHours[] = $hour;
                    }
                }
                sort($peakHours);

                if (!empty($peakHours)) {
                    // Group continuous hours
                    // e.g. [10, 11, 12, 14, 15] -> ["10:00 - 13:00", "14:00 - 16:00"]
                    $ranges = [];
                    $start = null;
                    $prev = null;
                    
                    foreach ($peakHours as $hour) {
                        if ($start === null) {
                            $start = $hour;
                            $prev = $hour;
                        } elseif ($hour == $prev + 1) {
                            $prev = $hour;
                        } else {
                            $end = $prev + 1;
                            $ranges[] = sprintf('%02d:00 - %02d:00', $start, $end);
                            $start = $hour;
                            $prev = $hour;
                        }
                    }
                    if ($start !== null) {
                        $end = $prev + 1;
                        $ranges[] = sprintf('%02d:00 - %02d:00', $start, $end);
                    }
                    
                    $busyHoursStr = implode(', ', $ranges);
                    
                    // Check if current hour is in peak hours
                    $currentHour = now()->hour;
                    if (in_array($currentHour, $peakHours)) {
                        $isBusyNow = true;
                    }
                }
            }
        }

        if ($busyHoursStr !== '') {
            if ($isBusyNow) {
                $insights[] = [
                    'type' => 'magic',
                    'title' => 'Jam Puncak Penjualan (Peak Hours)',
                    'text' => 'Saat ini termasuk jam terramai toko Anda (biasanya pukul ' . $busyHoursStr . '). Pastikan kecepatan layanan kasir & stok bahan baku selalu siap!',
                    'icon' => 'Sparkles',
                ];
            } else {
                $insights[] = [
                    'type' => 'magic',
                    'title' => 'Rekomendasi Strategi AI',
                    'text' => 'Berdasarkan data 30 hari terakhir, jam ramai/sibuk toko Anda terjadi pada pukul ' . $busyHoursStr . '. Manfaatkan waktu tenang saat ini untuk menyiapkan stok & sebar promo di WhatsApp!',
                    'icon' => 'Sparkles',
                ];
            }
        } else {
            // Fallback to static hours
            $currentHour = now()->hour;
            if ($currentHour >= 11 && $currentHour <= 14) {
                $insights[] = [
                    'type' => 'magic',
                    'title' => 'Jam Puncak Makan Siang',
                    'text' => 'Jam sibuk makan siang sedang berlangsung. Utamakan kecepatan penyajian produk dan siapkan kemasan takeaway.',
                    'icon' => 'Sparkles',
                ];
            } else {
                $insights[] = [
                    'type' => 'magic',
                    'title' => 'Rekomendasi Operasional AI',
                    'text' => 'Waktu tenang terdeteksi. Gunakan kesempatan ini untuk menyebar promo voucher digital atau menyiapkan paket bundling.',
                    'icon' => 'Sparkles',
                ];
            }
        }

        return $insights;
    }

    public static function generateSuperAdminInsights($stats)
    {
        $insights = [];

        // 1. Growth
        $insights[] = [
            'type' => 'magic',
            'title' => 'Ekosistem Growth',
            'text' => 'Total '.$stats['total_merchants'].' merchant aktif. Skalabilitas sistem saat ini sangat sehat.',
            'icon' => 'Sparkles',
        ];

        // 2. Revenue Insight
        $insights[] = [
            'type' => 'success',
            'title' => 'Total Revenue Global',
            'text' => 'Perputaran uang di seluruh sistem mencapai '.number_format($stats['total_revenue'] / 1000000, 1).' Juta Rupiah.',
            'icon' => 'TrendingUp',
        ];

        // 3. User Engagement
        $insights[] = [
            'type' => 'info',
            'title' => 'User Base',
            'text' => 'Terdapat '.$stats['total_users'].' pengguna terdaftar. Rekomendasi: Tingkatkan kampanye marketing mobile.',
            'icon' => 'Users',
        ];

        return $insights;
    }
}
