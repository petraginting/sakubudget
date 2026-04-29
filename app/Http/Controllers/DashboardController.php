<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SaldoMenipis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = User::findOrFail(Auth::id());

        // transaksi bulan ini
        $transactions = Transaction::with('category')
            ->where('user_id', $user->id)
            ->whereYear('date', now()->year)
            ->whereMonth('date', now()->month)
            ->orderByDesc('date')
            ->get();

        // total pengeluaran bulan ini
        $totalPengeluaran = $transactions->sum(function ($t) {
            return $t->amount * ($t->quantity ?? 1);
        });

        // saldo sekarang
        $saldoSekarang = $user->balance ?? 0;

        // total budget bulan ini
        $totalTopUp = $saldoSekarang + $totalPengeluaran;

        // =========================
        // PERHITUNGAN REALISTIS
        // =========================

        // progress waktu bulan
        $dayNow = now()->day;
        $daysInMonth = now()->daysInMonth;
        $timeProgress = $daysInMonth > 0
            ? ($dayNow / $daysInMonth) * 100
            : 0;

        // progress pengeluaran
        $expenseProgress = $totalTopUp > 0
            ? ($totalPengeluaran / $totalTopUp) * 100
            : 0;

        // sisa budget
        $percentage = $totalTopUp > 0
            ? ($saldoSekarang / $totalTopUp) * 100
            : 0;

        $percentage = min(100, max(0, round($percentage)));

        // =========================
        // STATUS GABUNGAN
        // =========================
        if ($totalTopUp == 0 && $totalPengeluaran == 0) {
            $status = 'BELUM ADA DATA';
            $color = 'gray';
        }
        elseif ($percentage <= 10 || $expenseProgress >= ($timeProgress + 25)) {
            $status = 'BAHAYA';
            $color = 'red';
        }
        elseif ($percentage <= 20 || $expenseProgress > ($timeProgress + 10)) {
            $status = 'WASPADA';
            $color = 'orange';
        }
        else {
            $status = 'AMAN';
            $color = 'green';
        }

        // =========================
        // NOTIFIKASI
        // =========================
        $hasUnread = $user->unreadNotifications()
            ->where('type', SaldoMenipis::class)
            ->exists();

        if (!$hasUnread) {
            if ($percentage <= 0) {
                $user->notify(new SaldoMenipis('Saldo anda habis!'));
            }elseif ($percentage <= 10) {
                $user->notify(new SaldoMenipis('Saldo kritis! Budget hampir habis.'));
            }
            elseif ($percentage <= 20) {
                $user->notify(new SaldoMenipis('Saldo mulai menipis.'));
            }
            elseif ($expenseProgress > ($timeProgress + 10)) {
                $user->notify(new SaldoMenipis('Pengeluaran terlalu cepat dibanding waktu berjalan.'));
            }
        }

        // transaksi terbaru
        $latestTransactions = $transactions->take(3);

        // transaksi terbesar
        $maxTransaction = $transactions->sortByDesc(function ($t) {
            return $t->amount * ($t->quantity ?? 1);
        })->first();

        return view('dashboard', compact(
            'saldoSekarang',
            'totalPengeluaran',
            'status',
            'color',
            'latestTransactions',
            'maxTransaction',
            'percentage',
            'timeProgress',
            'expenseProgress'
        ));
    }

    public function updateBalance(Request $request)
    {
        $request->validate([
            'balance' => 'required|numeric|min:1'
        ]);

        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = User::findOrFail(Auth::id());

        $user->balance += $request->balance;
        $user->save();

        return back()->with('success', 'Top up berhasil!');
    }
}