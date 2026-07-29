<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailySalesReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $reportData;
    public string $pdfContent;
    public ?array $monthlyReportData;
    public ?string $monthlyPdfContent;

    /**
     * Create a new message instance.
     */
    public function __construct(array $reportData, string $pdfContent, ?array $monthlyReportData = null, ?string $monthlyPdfContent = null)
    {
        $this->reportData = $reportData;
        $this->pdfContent = $pdfContent;
        $this->monthlyReportData = $monthlyReportData;
        $this->monthlyPdfContent = $monthlyPdfContent;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = '📊 [EWWON COCO BI] Laporan Penjualan Harian - ' . $this->reportData['date_formatted'];
        if ($this->monthlyPdfContent) {
            $subject = '📊 [EWWON COCO BI] Laporan Penjualan Harian & Analisis BI Bulanan (' . ($this->monthlyReportData['formatted_month'] ?? '') . ') - ' . $this->reportData['date_formatted'];
        }

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            htmlString: $this->buildHtmlContent(),
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $dailyFilename = 'Laporan_Penjualan_Harian_' . $this->reportData['date_raw'] . '.pdf';
        
        $attachments = [
            Attachment::fromData(fn () => $this->pdfContent, $dailyFilename)
                ->withMime('application/pdf'),
        ];

        if ($this->monthlyPdfContent && $this->monthlyReportData) {
            $monthlyFilename = 'Laporan_BI_Bulanan_' . $this->monthlyReportData['month_raw'] . '.pdf';
            $attachments[] = Attachment::fromData(fn () => $this->monthlyPdfContent, $monthlyFilename)
                ->withMime('application/pdf');
        }

        return $attachments;
    }

    /**
     * Build responsive HTML content for email body
     */
    private function buildHtmlContent(): string
    {
        $d = $this->reportData;
        $formattedRevenue = number_format($d['total_revenue'], 0, ',', '.');
        $formattedProfit = number_format($d['gross_profit'], 0, ',', '.');
        $formattedTrx = number_format($d['total_transactions'], 0, ',', '.');
        $lowStockCount = count($d['low_stock_products']) + count($d['low_stock_ingredients']);
        $voidCount = $d['total_void_count'];

        $monthlySectionHtml = '';
        if ($this->monthlyReportData) {
            $m = $this->monthlyReportData;
            $mRevenue = number_format($m['total_revenue'], 0, ',', '.');
            $mProfit = number_format($m['gross_profit'], 0, ',', '.');
            $mTrx = number_format($m['total_transactions'], 0, ',', '.');
            $growthSign = $m['revenue_growth_percent'] >= 0 ? '+' : '';

            $monthlySectionHtml = "
            <div style=\"background-color: #FAF5FF; border: 1px solid #E9D8FD; border-left: 4px solid #805AD5; border-radius: 10px; padding: 16px; margin: 25px 0;\">
                <div style=\"font-size: 11px; font-weight: bold; color: #6B46C1; text-transform: uppercase; letter-spacing: 0.5px;\">📅 RANGKUMAN EKSKUSIF BI BULANAN ({$m['formatted_month']})</div>
                <div style=\"margin-top: 10px; font-size: 13px; color: #2D3748;\">
                    <strong>Total Omset Bulanan:</strong> <span style=\"color: #00C48C; font-weight: bold;\">Rp {$mRevenue}</span> ({$growthSign}{$m['revenue_growth_percent']}% vs Bulan Lalu)<br>
                    <strong>Total Transaksi:</strong> {$mTrx} Nota | <strong>Gross Profit:</strong> Rp {$mProfit} (Margin {$m['gross_margin_percent']}%<br>
                    <strong>Member Baru Terdaftar:</strong> <span style=\"color: #805AD5; font-weight: bold;\">+" . number_format($m['new_members_count'], 0, ',', '.') . " Orang</span><br>
                    <strong>Produk Terlaris:</strong> " . (!empty($m['top_products'][0]) ? $m['top_products'][0]['name'] : '-') . "
                </div>
                <div style=\"font-size: 11px; color: #6B46C1; margin-top: 8px; font-style: italic;\">
                    📄 Berkas lampiran ke-2 <strong>Laporan_BI_Bulanan_{$m['month_raw']}.pdf</strong> telah disertakan untuk analisis strategi bisnis.
                </div>
            </div>";

        }

        $stockWarningHtml = '';
        if ($lowStockCount > 0) {
            $stockWarningHtml = "
            <div style=\"background-color: #FFF5F5; border-left: 4px solid #E53E3E; padding: 12px 16px; border-radius: 8px; margin: 15px 0;\">
                <div style=\"font-size: 11px; font-weight: bold; color: #E53E3E; text-transform: uppercase;\">⚠️ ALERT STOK MENIPIS / HABIS ({$lowStockCount} ITEM)</div>
                <div style=\"font-size: 12px; color: #C53030; margin-top: 4px;\">Segera restock bahan baku/produk yang berada di bawah stok minimal. Rincian ada di lampiran PDF.</div>
            </div>";
        }

        return "
        <div style=\"font-family: Arial, sans-serif; background-color: #f4f6f9; padding: 20px;\">
            <div style=\"max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 30px; border: 1px solid #e1e8ed;\">
                <div style=\"border-bottom: 2px solid #00C48C; padding-bottom: 15px; margin-bottom: 20px;\">
                    <h2 style=\"margin: 0; color: #1A1A1A; font-size: 22px;\">EWWON COCO</h2>
                    <p style=\"margin: 4px 0 0 0; color: #00C48C; font-weight: bold; font-size: 12px; text-transform: uppercase;\">Executive Business Intelligence Report</p>
                </div>

                <p style=\"font-size: 14px; color: #333333; line-height: 1.5;\">
                    Halo Management / Executive,<br><br>
                    Berikut adalah ringkasan performa bisnis & operasional harian toko untuk <strong>{$d['date_formatted']}</strong>" . ($this->monthlyReportData ? " serta <strong>Laporan BI Bulanan {$this->monthlyReportData['formatted_month']}</strong>." : ".") . "
                </p>

                {$monthlySectionHtml}

                <!-- Executive Summary Cards -->
                <div style=\"display: table; width: 100%; margin: 20px 0;\">
                    <div style=\"display: table-cell; width: 50%; padding-right: 8px; vertical-align: top;\">
                        <div style=\"background-color: #F0FAF6; border: 1px solid #C6F6D5; padding: 14px; border-radius: 10px;\">
                            <div style=\"font-size: 10px; font-weight: bold; color: #276749; text-transform: uppercase;\">TOTAL OMSET HARIAN</div>
                            <div style=\"font-size: 20px; font-weight: bold; color: #00C48C; margin-top: 4px;\">Rp {$formattedRevenue}</div>
                            <div style=\"font-size: 11px; color: #4A5568; margin-top: 4px;\">{$formattedTrx} Transaksi Berhasil</div>
                        </div>
                    </div>
                    <div style=\"display: table-cell; width: 50%; padding-left: 8px; vertical-align: top;\">
                        <div style=\"background-color: #EDF2F7; border: 1px solid #E2E8F0; padding: 14px; border-radius: 10px;\">
                            <div style=\"font-size: 10px; font-weight: bold; color: #4A5568; text-transform: uppercase;\">GROSS PROFIT (EST.)</div>
                            <div style=\"font-size: 20px; font-weight: bold; color: #2B6CB0; margin-top: 4px;\">Rp {$formattedProfit}</div>
                            <div style=\"font-size: 11px; color: #2B6CB0; margin-top: 4px; font-weight: bold;\">Margin Kotor: {$d['gross_margin_percent']}%</div>
                        </div>
                    </div>
                </div>

                {$stockWarningHtml}

                <table style=\"width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 12px;\">
                    <tr style=\"background: #f8fafc;\">
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee;\"><strong>Penjualan Kasir POS</strong></td>
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee; text-align: right;\">Rp " . number_format($d['pos_revenue'], 0, ',', '.') . " ({$d['pos_count']} Trx)</td>
                    </tr>
                    <tr>
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee;\"><strong>Penjualan Online Web</strong></td>
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee; text-align: right;\">Rp " . number_format($d['online_revenue'], 0, ',', '.') . " ({$d['online_count']} Trx)</td>
                    </tr>
                    <tr style=\"background: #f8fafc;\">
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee;\"><strong>Total Diskon & Biaya Promo</strong></td>
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee; text-align: right; color: #DD6B20; font-weight: bold;\">Rp " . number_format($d['total_discount'], 0, ',', '.') . " (" . ($d['bogo_promo_cost'] > 0 ? 'Inc. BOGO Rp ' . number_format($d['bogo_promo_cost'], 0, ',', '.') : 'Potongan Margin') . ")</td>
                    </tr>
                    <tr>
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee;\"><strong>Pengawasan VOID Kasir</strong></td>
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee; text-align: right;\"><span style=\"color: " . ($voidCount > 0 ? '#E53E3E' : '#2F855A') . "; font-weight: bold;\">{$voidCount} Transaksi Void</span></td>
                    </tr>
                    <tr style=\"background: #f8fafc;\">
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee;\"><strong>Transaksi Member Loyalty</strong></td>
                        <td style=\"padding: 10px; border-bottom: 1px solid #eee; text-align: right;\">{$d['total_member_trx']} Trx ({$d['member_ratio_percent']}% dari Total)</td>
                    </tr>
                </table>

                <p style=\"font-size: 12px; color: #4A5568;\">
                    📄 <em>Berkas terlampir " . ($this->monthlyPdfContent ? "<strong>Laporan_Penjualan_Harian_{$d['date_raw']}.pdf</strong> dan <strong>Laporan_BI_Bulanan_{$this->monthlyReportData['month_raw']}.pdf</strong>" : "<strong>Laporan_Penjualan_Harian_{$d['date_raw']}.pdf</strong>") . " memuat analisis lengkap.</em>
                </p>

                <div style=\"border-top: 1px solid #eee; margin-top: 25px; padding-top: 15px; text-align: center; font-size: 11px; color: #999999;\">
                    &copy; " . date('Y') . " Ewwon Coco Automated Executive BI System. All rights reserved.
                </div>
            </div>
        </div>
        ";
    }
}

