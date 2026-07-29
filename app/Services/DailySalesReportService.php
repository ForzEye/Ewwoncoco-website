<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosTransaction;
use App\Models\PosTransactionItem;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DailySalesReportService
{
    /**
     * Get aggregated daily sales statistics for a given date.
     *
     * @param string|Carbon|null $date
     * @return array
     */
    public function getDailyReportData($date = null): array
    {
        $targetDate = $date ? Carbon::parse($date) : Carbon::yesterday();
        $dateStr = $targetDate->toDateString();
        
        // Indonesian Date Format
        Carbon::setLocale('id');
        $formattedDate = $targetDate->translatedFormat('l, d F Y');

        // 1. Online Orders (Paid / Completed)
        $onlineOrdersQuery = Order::whereDate('created_at', $dateStr)
            ->whereNotIn('status', ['cancelled', 'rejected']);

        $onlineCount = (clone $onlineOrdersQuery)->count();
        $onlineRevenue = (clone $onlineOrdersQuery)->sum('total');
        $onlineDiscount = (clone $onlineOrdersQuery)->sum('discount');

        // 2. POS Transactions
        $posQuery = PosTransaction::where(function ($q) use ($dateStr) {
            $q->whereDate('transaction_at', $dateStr)
              ->orWhere(function ($q2) use ($dateStr) {
                  $q2->whereNull('transaction_at')
                     ->whereDate('created_at', $dateStr);
              });
        });

        $posCount = (clone $posQuery)->count();
        $posRevenue = (clone $posQuery)->sum('total');
        $posDiscount = (clone $posQuery)->sum('discount');

        // Fetch POS Items for date
        $posItems = PosTransactionItem::whereHas('transaction', function ($q) use ($dateStr) {
            $q->where(function ($q2) use ($dateStr) {
                $q2->whereDate('transaction_at', $dateStr)
                   ->orWhere(function ($q3) use ($dateStr) {
                       $q3->whereNull('transaction_at')
                          ->whereDate('created_at', $dateStr);
                   });
            });
        })
        ->with(['product'])
        ->get();

        // Calculate BOGO Promo Cost
        $bogoPromoCost = 0;
        foreach ($posItems as $item) {
            $isBogo = ($item->unit_price == 0) || (isset($item->notes) && str_contains(strtoupper($item->notes), 'PROMO BOGO'));
            if ($isBogo && $item->product) {
                $bogoPromoCost += ($item->quantity * (float) $item->product->price);
            }
        }

        // Combined High Level Stats
        $totalRevenue = $onlineRevenue + $posRevenue;
        $totalTransactions = $onlineCount + $posCount;
        $averageOrderValue = $totalTransactions > 0 ? ($totalRevenue / $totalTransactions) : 0;
        $totalDiscount = $onlineDiscount + $posDiscount + $bogoPromoCost;

        // 3. Payment Method Breakdown
        $paymentMethods = [];
        
        // Online Orders Payment Methods
        $onlinePayments = Order::whereDate('created_at', $dateStr)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->select('payment_method', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(total) as total_amount'))
            ->groupBy('payment_method')
            ->get();

        foreach ($onlinePayments as $p) {
            $method = strtoupper($p->payment_method ?: 'ONLINE');
            $paymentMethods[$method] = [
                'name' => $method,
                'count' => ($paymentMethods[$method]['count'] ?? 0) + $p->total_count,
                'amount' => ($paymentMethods[$method]['amount'] ?? 0) + $p->total_amount,
            ];
        }

        // POS Payment Methods
        $posPayments = PosTransaction::where(function ($q) use ($dateStr) {
            $q->whereDate('transaction_at', $dateStr)
              ->orWhere(function ($q2) use ($dateStr) {
                  $q2->whereNull('transaction_at')
                     ->whereDate('created_at', $dateStr);
              });
        })
        ->select('payment_method', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(total) as total_amount'))
        ->groupBy('payment_method')
        ->get();

        foreach ($posPayments as $p) {
            $method = strtoupper($p->payment_method ?: 'CASH');
            $paymentMethods[$method] = [
                'name' => $method,
                'count' => ($paymentMethods[$method]['count'] ?? 0) + $p->total_count,
                'amount' => ($paymentMethods[$method]['amount'] ?? 0) + $p->total_amount,
            ];
        }

        // Sort Payment Methods by Amount Descending
        usort($paymentMethods, fn($a, $b) => $b['amount'] <=> $a['amount']);

        // 4. Top Selling Products
        $productStats = [];

        // Order Items
        $orderItems = OrderItem::whereHas('order', function ($q) use ($dateStr) {
            $q->whereDate('created_at', $dateStr)
              ->whereNotIn('status', ['cancelled', 'rejected']);
        })
        ->with(['product'])
        ->get();

        foreach ($orderItems as $item) {
            $pId = $item->product_id;
            $pName = $item->product ? $item->product->name : ('Produk #' . $pId);
            if (!isset($productStats[$pId])) {
                $productStats[$pId] = [
                    'id' => $pId,
                    'name' => $pName,
                    'qty' => 0,
                    'total' => 0,
                ];
            }
            $productStats[$pId]['qty'] += $item->quantity;
            $productStats[$pId]['total'] += $item->subtotal;
        }

        foreach ($posItems as $item) {
            $pId = $item->product_id;
            $isBogo = ($item->unit_price == 0) || (isset($item->notes) && str_contains(strtoupper($item->notes), 'PROMO BOGO'));
            $baseName = $item->product ? $item->product->name : ('Produk #' . $pId);
            
            $key = $pId . ($isBogo && $item->subtotal == 0 ? '_bogo' : '');
            $displayName = $baseName . ($isBogo && $item->subtotal == 0 ? ' (Gratis Promo BOGO)' : '');

            if (!isset($productStats[$key])) {
                $productStats[$key] = [
                    'id' => $pId,
                    'name' => $displayName,
                    'qty' => 0,
                    'total' => 0,
                ];
            }
            $productStats[$key]['qty'] += $item->quantity;
            $productStats[$key]['total'] += $item->subtotal;
        }

        usort($productStats, fn($a, $b) => $b['total'] <=> $a['total']);
        $topProducts = array_slice($productStats, 0, 8);

        // 5. Branch Breakdown
        $branchStats = [];
        $branches = Branch::all();
        foreach ($branches as $branch) {
            $bOnline = Order::where('branch_id', $branch->id)
                ->whereDate('created_at', $dateStr)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->sum('total');

            $bPos = PosTransaction::where('branch_id', $branch->id)
                ->where(function ($q) use ($dateStr) {
                    $q->whereDate('transaction_at', $dateStr)
                      ->orWhere(function ($q2) use ($dateStr) {
                          $q2->whereNull('transaction_at')
                             ->whereDate('created_at', $dateStr);
                      });
                })
                ->sum('total');

            $bTotal = $bOnline + $bPos;
            if ($bTotal > 0) {
                $branchStats[] = [
                    'name' => $branch->name,
                    'total' => $bTotal,
                ];
            }
        }

        // 6. COGS / HPP (BOM Cost) & Gross Profit Calculation
        $totalCogs = 0;
        foreach ($orderItems as $item) {
            $product = $item->product ? $item->product->load('recipes.ingredient.branchStocks') : null;
            if ($product && $product->recipes) {
                foreach ($product->recipes as $recipe) {
                    $ingStock = $recipe->ingredient ? $recipe->ingredient->branchStocks->first() : null;
                    $unitCost = $ingStock ? (float) ($ingStock->average_cost ?? 0) : 0;
                    $totalCogs += ($recipe->quantity * $item->quantity * $unitCost);
                }
            }
        }

        foreach ($posItems as $item) {
            $product = $item->product ? $item->product->load('recipes.ingredient.branchStocks') : null;
            if ($product && $product->recipes) {
                foreach ($product->recipes as $recipe) {
                    $ingStock = $recipe->ingredient ? $recipe->ingredient->branchStocks->first() : null;
                    $unitCost = $ingStock ? (float) ($ingStock->average_cost ?? 0) : 0;
                    $totalCogs += ($recipe->quantity * $item->quantity * $unitCost);
                }
            }
        }

        $grossProfit = max(0, $totalRevenue - $totalCogs);
        $grossMarginPercent = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0;

        // 7. Low Stock & Out of Stock Alerts
        $lowStockProducts = \App\Models\Product::where('is_available', true)
            ->get()
            ->filter(function ($p) {
                return $p->stock <= $p->min_stock;
            })
            ->map(function ($p) {
                return [
                    'name' => $p->name,
                    'stock' => $p->stock,
                    'min_stock' => $p->min_stock,
                    'unit' => $p->unit ?? 'pcs',
                    'is_out_of_stock' => $p->stock <= 0,
                ];
            })
            ->values()
            ->toArray();

        $lowStockIngredients = \App\Models\BranchIngredient::with(['ingredient', 'branch'])
            ->get()
            ->filter(function ($bi) {
                return $bi->stock <= $bi->min_stock;
            })
            ->map(function ($bi) {
                return [
                    'name' => ($bi->ingredient ? $bi->ingredient->name : 'Bahan') . ' (' . ($bi->branch ? $bi->branch->name : 'Cabang') . ')',
                    'stock' => $bi->stock,
                    'min_stock' => $bi->min_stock,
                    'unit' => $bi->ingredient ? $bi->ingredient->unit : 'unit',
                    'is_out_of_stock' => $bi->stock <= 0,
                ];
            })
            ->values()
            ->toArray();

        // 8. VOID & Cancellation Monitoring
        $posShifts = \App\Models\PosShift::whereDate('opened_at', $dateStr)
            ->orWhereDate('closed_at', $dateStr)
            ->with(['cashier', 'branch'])
            ->get();

        $totalVoidCount = $posShifts->sum('void_count');

        $rejectedOnlineCount = Order::whereDate('created_at', $dateStr)
            ->whereIn('status', ['cancelled', 'rejected'])
            ->count();

        // 9. Customer Retention & Loyalty Stats
        $onlineMemberTrx = Order::whereDate('created_at', $dateStr)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereNotNull('customer_id')
            ->count();

        $posMemberTrx = PosTransaction::where(function ($q) use ($dateStr) {
            $q->whereDate('transaction_at', $dateStr)
              ->orWhere(function ($q2) use ($dateStr) {
                  $q2->whereNull('transaction_at')
                     ->whereDate('created_at', $dateStr);
              });
        })
        ->whereNotNull('customer_id')
        ->count();

        $totalMemberTrx = $onlineMemberTrx + $posMemberTrx;
        $memberRatioPercent = $totalTransactions > 0 ? round(($totalMemberTrx / $totalTransactions) * 100, 1) : 0;

        $pointsEarned = (int) DB::table('loyalty_points')
            ->whereDate('created_at', $dateStr)
            ->where('transaction_type', 'earn')
            ->sum('points');

        $pointsRedeemed = (int) DB::table('loyalty_points')
            ->whereDate('created_at', $dateStr)
            ->where('transaction_type', 'redeem')
            ->sum('points');

        $shiftDetails = $posShifts->map(function ($s) {
            return [
                'cashier_name' => $s->cashier ? $s->cashier->name : 'Kasir Utama',
                'branch_name' => $s->branch ? $s->branch->name : 'Cabang Utama',
                'opened_at' => $s->opened_at ? $s->opened_at->format('H:i') : '-',
                'closed_at' => $s->closed_at ? $s->closed_at->format('H:i') : 'Aktif (Berjalan)',
                'opening_cash' => (float) ($s->opening_cash ?? 0),
                'closing_cash' => (float) ($s->closing_cash ?? 0),
                'void_count' => (int) ($s->void_count ?? 0),
                'is_closed' => !empty($s->closed_at),
                'status' => !empty($s->closed_at) ? 'Selesai (Closed)' : 'Masih Aktif (Open)',
            ];
        })->toArray();

        return [
            'date_raw' => $dateStr,
            'date_formatted' => $formattedDate,
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'average_order_value' => $averageOrderValue,
            'total_discount' => $totalDiscount,
            'bogo_promo_cost' => $bogoPromoCost,
            'online_count' => $onlineCount,
            'online_revenue' => $onlineRevenue,
            'pos_count' => $posCount,
            'pos_revenue' => $posRevenue,
            'payment_methods' => array_values($paymentMethods),
            'top_products' => $topProducts,
            'branch_stats' => $branchStats,
            'total_cogs' => $totalCogs,
            'gross_profit' => $grossProfit,
            'gross_margin_percent' => $grossMarginPercent,
            'low_stock_products' => $lowStockProducts,
            'low_stock_ingredients' => $lowStockIngredients,
            'total_void_count' => $totalVoidCount,
            'rejected_online_count' => $rejectedOnlineCount,
            'pos_shifts' => $posShifts,
            'shift_details' => $shiftDetails,
            'total_member_trx' => $totalMemberTrx,
            'member_ratio_percent' => $memberRatioPercent,
            'points_earned' => $pointsEarned,
            'points_redeemed' => $pointsRedeemed,
        ];
    }

    /**
     * Get aggregated monthly BI analysis statistics for a given year and month.
     *
     * @param int|null $year
     * @param int|null $month
     * @return array
     */
    public function getMonthlyReportData($year = null, $month = null): array
    {
        Carbon::setLocale('id');
        
        if ($year && $month) {
            $targetMonth = Carbon::createFromDate((int) $year, (int) $month, 1);
        } else {
            $targetMonth = Carbon::now()->startOfMonth();
        }

        $startOfMonth = $targetMonth->copy()->startOfMonth()->startOfDay();
        $endOfMonth = $targetMonth->copy()->endOfMonth()->endOfDay();
        $monthStr = $targetMonth->format('Y-m');
        $formattedMonth = $targetMonth->translatedFormat('F Y');

        // Previous Month for Growth Calculation
        $prevMonth = $targetMonth->copy()->subMonth();
        $startOfPrevMonth = $prevMonth->copy()->startOfMonth()->startOfDay();
        $endOfPrevMonth = $prevMonth->copy()->endOfMonth()->endOfDay();

        // 1. Online Orders (Paid / Completed) for Current Month
        $onlineQuery = Order::whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->whereNotIn('status', ['cancelled', 'rejected']);

        $onlineCount = (clone $onlineQuery)->count();
        $onlineRevenue = (clone $onlineQuery)->sum('total');
        $onlineDiscount = (clone $onlineQuery)->sum('discount');

        // 2. POS Transactions for Current Month
        $posQuery = PosTransaction::where(function ($q) use ($startOfMonth, $endOfMonth) {
            $q->whereBetween('transaction_at', [$startOfMonth, $endOfMonth])
              ->orWhere(function ($q2) use ($startOfMonth, $endOfMonth) {
                  $q2->whereNull('transaction_at')
                     ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
              });
        });

        $posCount = (clone $posQuery)->count();
        $posRevenue = (clone $posQuery)->sum('total');
        $posDiscount = (clone $posQuery)->sum('discount');

        // Fetch POS Items for the month
        $posItems = PosTransactionItem::whereHas('transaction', function ($q) use ($startOfMonth, $endOfMonth) {
            $q->where(function ($q2) use ($startOfMonth, $endOfMonth) {
                $q2->whereBetween('transaction_at', [$startOfMonth, $endOfMonth])
                   ->orWhere(function ($q3) use ($startOfMonth, $endOfMonth) {
                       $q3->whereNull('transaction_at')
                          ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
                   });
            });
        })
        ->with(['product'])
        ->get();

        // Calculate BOGO Promo Cost for month
        $bogoPromoCost = 0;
        foreach ($posItems as $item) {
            $isBogo = ($item->unit_price == 0) || (isset($item->notes) && str_contains(strtoupper($item->notes), 'PROMO BOGO'));
            if ($isBogo && $item->product) {
                $bogoPromoCost += ($item->quantity * (float) $item->product->price);
            }
        }

        $totalRevenue = $onlineRevenue + $posRevenue;
        $totalTransactions = $onlineCount + $posCount;
        $averageOrderValue = $totalTransactions > 0 ? ($totalRevenue / $totalTransactions) : 0;
        $totalDiscount = $onlineDiscount + $posDiscount + $bogoPromoCost;

        // Previous Month Revenue & Growth
        $prevOnlineRevenue = Order::whereBetween('created_at', [$startOfPrevMonth, $endOfPrevMonth])
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->sum('total');

        $prevPosRevenue = PosTransaction::where(function ($q) use ($startOfPrevMonth, $endOfPrevMonth) {
            $q->whereBetween('transaction_at', [$startOfPrevMonth, $endOfPrevMonth])
              ->orWhere(function ($q2) use ($startOfPrevMonth, $endOfPrevMonth) {
                  $q2->whereNull('transaction_at')
                     ->whereBetween('created_at', [$startOfPrevMonth, $endOfPrevMonth]);
              });
        })->sum('total');

        $prevTotalRevenue = $prevOnlineRevenue + $prevPosRevenue;

        $revenueGrowthPercent = 0;
        if ($prevTotalRevenue > 0) {
            $revenueGrowthPercent = round((($totalRevenue - $prevTotalRevenue) / $prevTotalRevenue) * 100, 1);
        } elseif ($totalRevenue > 0) {
            $revenueGrowthPercent = 100;
        }

        // 3. Payment Method Breakdown for Month
        $paymentMethods = [];
        $onlinePayments = Order::whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->select('payment_method', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(total) as total_amount'))
            ->groupBy('payment_method')
            ->get();

        foreach ($onlinePayments as $p) {
            $method = strtoupper($p->payment_method ?: 'ONLINE');
            $paymentMethods[$method] = [
                'name' => $method,
                'count' => ($paymentMethods[$method]['count'] ?? 0) + $p->total_count,
                'amount' => ($paymentMethods[$method]['amount'] ?? 0) + $p->total_amount,
            ];
        }

        $posPayments = PosTransaction::where(function ($q) use ($startOfMonth, $endOfMonth) {
            $q->whereBetween('transaction_at', [$startOfMonth, $endOfMonth])
              ->orWhere(function ($q2) use ($startOfMonth, $endOfMonth) {
                  $q2->whereNull('transaction_at')
                     ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
              });
        })
        ->select('payment_method', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(total) as total_amount'))
        ->groupBy('payment_method')
        ->get();

        foreach ($posPayments as $p) {
            $method = strtoupper($p->payment_method ?: 'CASH');
            $paymentMethods[$method] = [
                'name' => $method,
                'count' => ($paymentMethods[$method]['count'] ?? 0) + $p->total_count,
                'amount' => ($paymentMethods[$method]['amount'] ?? 0) + $p->total_amount,
            ];
        }

        usort($paymentMethods, fn($a, $b) => $b['amount'] <=> $a['amount']);

        // 4. Top Selling Products of Month (Top 10)
        $productStats = [];

        $orderItems = OrderItem::whereHas('order', function ($q) use ($startOfMonth, $endOfMonth) {
            $q->whereBetween('created_at', [$startOfMonth, $endOfMonth])
              ->whereNotIn('status', ['cancelled', 'rejected']);
        })
        ->with(['product'])
        ->get();

        foreach ($orderItems as $item) {
            $pId = $item->product_id;
            $pName = $item->product ? $item->product->name : ('Produk #' . $pId);
            if (!isset($productStats[$pId])) {
                $productStats[$pId] = [
                    'id' => $pId,
                    'name' => $pName,
                    'qty' => 0,
                    'total' => 0,
                ];
            }
            $productStats[$pId]['qty'] += $item->quantity;
            $productStats[$pId]['total'] += $item->subtotal;
        }

        foreach ($posItems as $item) {
            $pId = $item->product_id;
            $isBogo = ($item->unit_price == 0) || (isset($item->notes) && str_contains(strtoupper($item->notes), 'PROMO BOGO'));
            $baseName = $item->product ? $item->product->name : ('Produk #' . $pId);
            
            $key = $pId . ($isBogo && $item->subtotal == 0 ? '_bogo' : '');
            $displayName = $baseName . ($isBogo && $item->subtotal == 0 ? ' (Gratis Promo BOGO)' : '');

            if (!isset($productStats[$key])) {
                $productStats[$key] = [
                    'id' => $pId,
                    'name' => $displayName,
                    'qty' => 0,
                    'total' => 0,
                ];
            }
            $productStats[$key]['qty'] += $item->quantity;
            $productStats[$key]['total'] += $item->subtotal;
        }

        usort($productStats, fn($a, $b) => $b['total'] <=> $a['total']);
        $topProducts = array_slice($productStats, 0, 10);

        // 5. Branch Breakdown for Month
        $branchStats = [];
        $branches = Branch::all();
        foreach ($branches as $branch) {
            $bOnline = Order::where('branch_id', $branch->id)
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->sum('total');

            $bPos = PosTransaction::where('branch_id', $branch->id)
                ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                    $q->whereBetween('transaction_at', [$startOfMonth, $endOfMonth])
                      ->orWhere(function ($q2) use ($startOfMonth, $endOfMonth) {
                          $q2->whereNull('transaction_at')
                             ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
                      });
                })
                ->sum('total');

            $bTotal = $bOnline + $bPos;
            if ($bTotal > 0) {
                $branchStats[] = [
                    'name' => $branch->name,
                    'total' => $bTotal,
                ];
            }
        }

        // 6. COGS / HPP (BOM Cost) & Gross Profit Calculation for Month
        $totalCogs = 0;
        foreach ($orderItems as $item) {
            $product = $item->product ? $item->product->load('recipes.ingredient.branchStocks') : null;
            if ($product && $product->recipes) {
                foreach ($product->recipes as $recipe) {
                    $ingStock = $recipe->ingredient ? $recipe->ingredient->branchStocks->first() : null;
                    $unitCost = $ingStock ? (float) ($ingStock->average_cost ?? 0) : 0;
                    $totalCogs += ($recipe->quantity * $item->quantity * $unitCost);
                }
            }
        }

        foreach ($posItems as $item) {
            $product = $item->product ? $item->product->load('recipes.ingredient.branchStocks') : null;
            if ($product && $product->recipes) {
                foreach ($product->recipes as $recipe) {
                    $ingStock = $recipe->ingredient ? $recipe->ingredient->branchStocks->first() : null;
                    $unitCost = $ingStock ? (float) ($ingStock->average_cost ?? 0) : 0;
                    $totalCogs += ($recipe->quantity * $item->quantity * $unitCost);
                }
            }
        }

        $grossProfit = max(0, $totalRevenue - $totalCogs);
        $grossMarginPercent = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0;

        // 7. Customer Retention & Loyalty Stats for Month
        $onlineMemberTrx = Order::whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereNotNull('customer_id')
            ->count();

        $posMemberTrx = PosTransaction::where(function ($q) use ($startOfMonth, $endOfMonth) {
            $q->whereBetween('transaction_at', [$startOfMonth, $endOfMonth])
              ->orWhere(function ($q2) use ($startOfMonth, $endOfMonth) {
                  $q2->whereNull('transaction_at')
                     ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
              });
        })
        ->whereNotNull('customer_id')
        ->count();

        $totalMemberTrx = $onlineMemberTrx + $posMemberTrx;
        $memberRatioPercent = $totalTransactions > 0 ? round(($totalMemberTrx / $totalTransactions) * 100, 1) : 0;

        $pointsEarned = (int) DB::table('loyalty_points')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('transaction_type', 'earn')
            ->sum('points');

        $pointsRedeemed = (int) DB::table('loyalty_points')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('transaction_type', 'redeem')
            ->sum('points');

        // New Members registered in the month
        $newMembersCount = \App\Models\User::where(function ($q) {
            $q->where('role', 'customer')->orWhereNull('role');
        })->whereBetween('created_at', [$startOfMonth, $endOfMonth])->count();

        // 8. Dynamic BI Executive Insights for Month
        $insights = [];
        if ($revenueGrowthPercent > 0) {
            $insights[] = "Omset bulan " . $formattedMonth . " tumbuh sebesar +" . $revenueGrowthPercent . "% dibanding bulan sebelumnya. Pertahankan performa tim & cabang.";
        } elseif ($revenueGrowthPercent < 0) {
            $insights[] = "Omset bulan " . $formattedMonth . " mengalami penurunan " . $revenueGrowthPercent . "% dibanding bulan lalu. Disarankan evaluasi strategi pemasaran & cabang.";
        } else {
            $insights[] = "Omset bulan " . $formattedMonth . " stabil dibanding bulan lalu. Fokus pada peningkatan transaksi member & variasi produk.";
        }

        if ($newMembersCount > 0) {
            $insights[] = "Sebanyak +" . number_format($newMembersCount, 0, ',', '.') . " pelanggan baru telah resmi mendaftar menjadi Member Loyalty pada bulan " . $formattedMonth . ".";
        }

        if (!empty($topProducts[0])) {
            $insights[] = "Produk kontributor omset tertinggi bulan ini adalah '" . $topProducts[0]['name'] . "' dengan total " . number_format($topProducts[0]['qty'], 0, ',', '.') . " porsi terjual (Rp " . number_format($topProducts[0]['total'], 0, ',', '.') . ").";
        }

        if ($grossMarginPercent >= 50) {
            $insights[] = "Margin Laba Kotor (Gross Margin) berada di tingkat yang sangat sehat yaitu " . $grossMarginPercent . "%. Efisiensi resep & HPP berjalan baik.";
        } else {
            $insights[] = "Margin Laba Kotor berada pada " . $grossMarginPercent . "%. Disarankan meninjau ulang biaya bahan baku / HPP untuk optimalisasi margin.";
        }

        return [
            'month_raw' => $monthStr,
            'formatted_month' => $formattedMonth,
            'total_revenue' => $totalRevenue,
            'prev_total_revenue' => $prevTotalRevenue,
            'revenue_growth_percent' => $revenueGrowthPercent,
            'total_transactions' => $totalTransactions,
            'average_order_value' => $averageOrderValue,
            'total_discount' => $totalDiscount,
            'bogo_promo_cost' => $bogoPromoCost,
            'online_count' => $onlineCount,
            'online_revenue' => $onlineRevenue,
            'pos_count' => $posCount,
            'pos_revenue' => $posRevenue,
            'payment_methods' => array_values($paymentMethods),
            'top_products' => $topProducts,
            'branch_stats' => $branchStats,
            'total_cogs' => $totalCogs,
            'gross_profit' => $grossProfit,
            'gross_margin_percent' => $grossMarginPercent,
            'total_member_trx' => $totalMemberTrx,
            'member_ratio_percent' => $memberRatioPercent,
            'new_members_count' => $newMembersCount,
            'points_earned' => $pointsEarned,
            'points_redeemed' => $pointsRedeemed,
            'insights' => $insights,
        ];

    }
}

