<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;


class HomeController extends Controller
{
    public function index()
    {
        return view('home.index');
    }

    public function data()
    {
        $totalSales = Transaction::sum('net_total');
        $totalTransactions = Transaction::count();
        $totalProducts = Product::count();
        $totalUsers = User::count();

        // Full year (Jan–Dec)
        $months = collect(range(1, 12))->map(fn($m) => Carbon::create()->month($m)->format('M'));

        $salesData = collect(range(1, 12))->map(
            fn($m) =>
            Transaction::whereYear('created_at', Carbon::now()->year)
                ->whereMonth('created_at', $m)
                ->sum('net_total')
        );

        $recentTransactions = Transaction::with('user')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn($trx) => [
                'date' => $trx->created_at->format('d M Y H:i'),
                'invoice_number' => $trx->invoice,
                'user' => $trx->user->name ?? '-',
                'total' => $trx->net_total,
            ]);

        return response()->json([
            'totalSales' => $totalSales,
            'totalTransactions' => $totalTransactions,
            'totalProducts' => $totalProducts,
            'totalUsers' => $totalUsers,
            'salesLabels' => $months,
            'salesData' => $salesData,
            'recentTransactions' => $recentTransactions,
        ]);
    }
}
