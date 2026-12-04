<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,aman,menipis,habis'],
        ]);

        $products = Product::query()
            ->where('aktif', true)
            ->with('category')
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($productQuery) use ($search) {
                    $productQuery->where('kode_produk', 'like', "%{$search}%")
                        ->orWhere('nama_produk', 'like', "%{$search}%");
                });
            })
            ->when(($validated['status'] ?? 'semua') !== 'semua', function ($query) use ($validated) {
                if ($validated['status'] === 'habis') {
                    $query->where('stok', 0);
                } elseif ($validated['status'] === 'menipis') {
                    $query->where('stok', '>', 0)
                        ->whereColumn('stok', '<=', 'stok_minimum');
                } elseif ($validated['status'] === 'aman') {
                    $query->whereColumn('stok', '>', 'stok_minimum');
                }
            })
            ->orderBy('nama_produk')
            ->paginate(15)
            ->withQueryString();

        return view('stok.index', compact('products'));
    }

    public function critical(Request $request)
    {
        // Jika view stok/kritis.blade.php tersedia, tampilkan halaman stok kritis operasional
        if (view()->exists('stok.kritis')) {
            $validated = $request->validate([
                'search' => ['nullable', 'string', 'max:100'],
            ]);

            $products = Product::query()
                ->with('category')
                ->where('aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->when($validated['search'] ?? null, function ($query, $search) {
                    $query->where(function ($productQuery) use ($search) {
                        $productQuery->where('kode_produk', 'like', "%{$search}%")
                            ->orWhere('nama_produk', 'like', "%{$search}%");
                    });
                })
                ->orderByRaw('CASE WHEN stok = 0 THEN 0 ELSE 1 END')
                ->orderBy('stok')
                ->orderBy('nama_produk')
                ->paginate(15)
                ->withQueryString();

            return view('stok.kritis', compact('products'));
        }

        // Fallback ke halaman laporan stok kritis jika view stok.kritis tidak ada
        return app(LaporanController::class)->stokKritis($request);
    }
}
