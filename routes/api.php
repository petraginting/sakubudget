<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Transaction;

Route::post('/login', function (Request $request) {

    $credentials = $request->only('email', 'password');

    if (Auth::attempt($credentials)) {

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil'
        ]);
    }

    return response()->json([
        'success' => false,
        'message' => 'Email atau password salah'
    ], 401);
});

Route::get('/transactions/{user_id}', function ($user_id) {

    $transactions = Transaction::where('user_id', $user_id)
        ->latest()
        ->get();

    return response()->json($transactions);
});

Route::post('/transactions', function (Request $request) {

    $transaction = Transaction::create([

        'user_id' => $request->user_id,
        'category_id' => $request->category_id,
        'amount' => $request->amount,
        'date' => now(),
        'note' => $request->note,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Transaksi berhasil ditambahkan',
        'data' => $transaction
    ]);
});

Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'Test API berhasil!'
    ]);
});