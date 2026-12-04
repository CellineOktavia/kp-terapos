@extends('app.master')
@section('title', $product->nama_produk . ' — TERAPOS')
@section('content')
@php($owner = auth()->user()->isOwner())
@php($context = \App\Support\ProductNavigation::context())
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 class="h3 fw-bold">{{ $product->nama_produk }} <span class="badge fs-6 {{ $product->aktif ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $product->aktif ? 'Aktif' : 'Tidak Aktif' }}</span></h1><div class="text-muted font-monospace">{{ $product->kode_produk }}</div></div>
    <div class="d-flex gap-2"><a href="{{ \App\Support\ProductNavigation::back() }}" class="btn btn-outline-secondary rounded-3">Kembali</a><a href="{{ route('produk.edit', ['product' => $product] + $context) }}" class="btn btn-primary rounded-3"><i class="bi bi-pencil me-1"></i>Edit Barang</a></div>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(!$product->aktif)<div class="alert alert-secondary">Barang tidak aktif dan tidak tersedia untuk transaksi baru. Stok terakhir {{ $product->stok }} {{ $product->satuan }} tetap tersimpan; seluruh histori dipertahankan.</div>@endif
<div class="row g-3 mb-4">
    @foreach ([['Stok Saat Ini', number_format($product->stok, 0, ',', '.') . ' ' . $product->satuan, 'green', 'boxes'], ['Stok Minimum', number_format($product->stok_minimum, 0, ',', '.'), 'orange', 'exclamation-triangle'], ...($owner ? [['Harga Modal', 'Rp ' . \App\Support\Rupiah::format($product->harga_beli), 'purple', 'wallet2']] : []), ['Harga Jual', 'Rp ' . \App\Support\Rupiah::format($product->harga_jual), 'blue', 'tag']] as [$label, $value, $color, $icon])
    <div class="col-sm-6 {{ $owner ? 'col-xl-3' : 'col-xl-4' }}"><div class="uat-summary uat-{{ $color }}"><i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span><strong>{{ $value }}</strong></div></div>
    @endforeach
</div>
<div class="row g-4 mb-4">
    <div class="{{ $owner ? 'col-lg-7' : 'col-12' }}"><section class="card uat-card h-100"><div class="card-header bg-primary text-white"><i class="bi bi-box-seam me-2"></i>Informasi Barang</div><div class="card-body p-4"><dl class="row mb-0">
    @foreach (['Kode Barang'=>$product->kode_produk, 'Nama Barang'=>$product->nama_produk, 'Kategori'=>$product->category?->nama_kategori, 'Merk'=>$product->merk, 'Satuan'=>$product->satuan, 'Status'=>$product->aktif ? 'Aktif' : 'Tidak Aktif', 'Deskripsi'=>$product->deskripsi] as $label=>$value)
    <dt class="col-sm-4 text-muted fw-normal mb-2">{{ $label }}</dt><dd class="col-sm-8 fw-semibold">{{ $value ?: '—' }}</dd>
    @endforeach
    </dl></div></section></div>
    @if($owner)
    @php($difference = $product->harga_jual - $product->harga_beli)
    <div class="col-lg-5"><section class="card uat-card h-100"><div class="card-header uat-purple"><i class="bi bi-tag me-2"></i>Informasi Harga</div><div class="card-body p-4">
        <div class="payment-line"><span>Harga modal</span><strong>Rp {{ \App\Support\Rupiah::format($product->harga_beli) }}</strong></div>
        <div class="payment-line"><span>Harga jual</span><strong>Rp {{ \App\Support\Rupiah::format($product->harga_jual) }}</strong></div>
        <div class="payment-line {{ $difference < 0 ? 'text-danger' : 'text-success' }}"><span>Selisih harga</span><strong>Rp {{ \App\Support\Rupiah::format($difference) }}</strong></div>
        <div class="payment-line {{ $difference < 0 ? 'text-danger' : 'text-success' }}"><span>Margin kotor</span><strong>{{ $product->harga_jual > 0 ? number_format($difference / $product->harga_jual * 100, 2, ',', '.') . '%' : 'Tidak dapat dihitung' }}</strong></div>
        @if($difference < 0)<div class="alert alert-warning small mb-0">Harga jual di bawah modal. Penetapan harga ini diperbolehkan untuk strategi subsidi silang Owner.</div>@endif
    </div></section></div>
    @endif
</div>
<section class="card uat-card mb-4"><div class="card-header bg-primary text-white"><i class="bi bi-clock-history me-2"></i>Riwayat Stok Terbaru</div><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th class="ps-4">Tanggal dan waktu</th><th>Pergerakan</th><th>Sebelum</th><th>Sesudah</th><th>Referensi</th><th>Operator</th></tr></thead><tbody>
@forelse($product->stockMovements as $movement)
<tr><td class="ps-4 small">{{ \App\Support\BusinessTime::display($movement->created_at) }}</td><td><span class="badge {{ $movement->jenis === 'masuk' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $movement->jenis === 'masuk' ? '+' : '−' }}{{ $movement->qty }} {{ $product->satuan }} · {{ ucfirst($movement->jenis) }}</span></td><td>{{ $movement->stock_before ?? '—' }}</td><td>{{ $movement->stock_after ?? '—' }}</td><td class="small">{{ $movement->reference_number ?: $movement->keterangan }}</td><td>{{ $movement->user?->name ?? 'Tidak tercatat' }}</td></tr>
@empty<tr><td colspan="6" class="text-center text-muted p-4">Belum ada riwayat stok.</td></tr>@endforelse
</tbody></table></div><div class="card-footer small text-muted bg-white">Nilai sebelum/sesudah dan operator yang belum tercatat pada histori lama ditandai —.</div></section>
<div class="row g-4">
@foreach(($owner ? ['beli'=>'Riwayat Harga Beli', 'jual'=>'Riwayat Harga Jual'] : ['jual'=>'Riwayat Harga Jual']) as $type=>$heading)
<div class="{{ $owner ? 'col-lg-6' : 'col-12' }}"><section class="card uat-card"><div class="card-header {{ $type === 'beli' ? 'uat-purple' : 'uat-blue' }}"><i class="bi bi-clock-history me-2"></i>{{ $heading }}</div><div class="uat-history">
@forelse($product->priceHistories->where('jenis_harga', $type) as $history)
<div class="p-4 border-bottom"><div class="d-flex justify-content-between gap-2 small text-muted mb-3"><span>{{ \App\Support\BusinessTime::display($history->created_at) }}</span><span>{{ $history->user?->name ?? 'Tidak tercatat' }}</span></div><div class="uat-prices"><div><small class="text-muted">Harga lama</small><div class="fw-semibold">Rp {{ \App\Support\Rupiah::format($history->harga_lama) }}</div></div><div><small class="text-muted">Harga baru</small><div class="fw-semibold">Rp {{ \App\Support\Rupiah::format($history->harga_baru) }}</div></div><div><small class="text-muted">Selisih</small><div class="fw-semibold {{ $history->harga_baru < $history->harga_lama ? 'text-danger' : 'text-success' }}">Rp {{ \App\Support\Rupiah::format($history->harga_baru - $history->harga_lama) }}</div></div></div><div class="small mt-3">{{ $history->keterangan ?: 'Sumber tidak tercatat' }}</div></div>
@empty<div class="text-center text-muted p-5"><i class="bi bi-clock-history fs-3 d-block mb-2"></i>Belum ada riwayat harga.</div>@endforelse
</div></section></div>
@endforeach
</div>
@endsection
