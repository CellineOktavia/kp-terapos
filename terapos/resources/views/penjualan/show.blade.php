@extends('app.master')
@section('content')
<div class="d-flex flex-wrap justify-content-between gap-3 align-items-center mb-4"><div><h1 class="h3 fw-bold">Detail Penjualan</h1><p class="text-muted mb-0">{{ $penjualan->nomor_penjualan }} · Transaksi tersimpan</p></div><div class="d-flex gap-2"><a class="btn btn-outline-secondary rounded-3" href="{{ route('penjualan.index') }}">Kembali</a><a class="btn btn-success rounded-3" href="{{ route('penjualan.nota', $penjualan) }}"><i class="bi bi-printer me-1"></i>Cetak Nota</a></div></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row g-4">
<div class="col-lg-4"><div class="uat-sticky">
<section class="card uat-card mb-4"><div class="card-header bg-success text-white"><i class="bi bi-info-circle me-2"></i>Informasi Transaksi</div><div class="card-body p-3"><dl class="mb-0 transaction-info"><dt class="text-muted small">Nomor penjualan</dt><dd class="fw-bold text-success">{{ $penjualan->nomor_penjualan }}</dd><dt class="text-muted small">Tanggal transaksi</dt><dd>{{ \Carbon\Carbon::parse($penjualan->tanggal)->locale('id')->translatedFormat('d M Y') }}</dd><dt class="text-muted small">Waktu disimpan</dt><dd>{{ \App\Support\BusinessTime::display($penjualan->created_at) }}</dd><dt class="text-muted small">Operator</dt><dd class="mb-0">{{ $penjualan->user?->name ?? '—' }}</dd></dl></div></section>
<section class="card uat-card"><div class="card-header bg-success text-white"><i class="bi bi-wallet2 me-2"></i>Ringkasan Pembayaran</div><div class="card-body p-3">
@foreach(['Subtotal'=>$penjualan->detailPenjualans->sum('subtotal'), 'Diskon'=>$penjualan->diskon_nominal, 'Total Bayar'=>$penjualan->total, 'Uang Bayar'=>$penjualan->bayar, 'Kembalian'=>$penjualan->kembalian] as $label=>$amount)
<div class="payment-line {{ $label === 'Total Bayar' ? 'text-success border-bottom pb-3 fw-bold' : '' }}"><span>{{ $label }}</span><strong>Rp {{ number_format($amount, 2, ',', '.') }}</strong></div>
@endforeach
@if($penjualan->cross_subsidy_amount > 0)<div class="payment-line small"><span>Subsidi historis</span><strong>Rp {{ number_format($penjualan->cross_subsidy_amount, 2, ',', '.') }}</strong></div>@endif
@if($penjualan->returns->isNotEmpty())<hr><div class="payment-line small"><span>Refund historis</span><strong>Rp {{ number_format($penjualan->returns->sum('refund_amount'), 2, ',', '.') }}</strong></div><div class="payment-line small"><span>Penjualan bersih</span><strong>Rp {{ number_format($penjualan->total - $penjualan->returns->sum('refund_amount'), 2, ',', '.') }}</strong></div>@endif
</div></section></div></div>
<div class="col-lg-8"><section class="card uat-card mb-4"><div class="card-header bg-success text-white"><i class="bi bi-cart me-2"></i>Rincian Barang</div><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th class="ps-4">Kode</th><th>Nama</th><th>Qty</th><th>Satuan</th><th class="text-end">Harga</th><th class="text-end pe-4">Subtotal</th></tr></thead><tbody>
@foreach($penjualan->detailPenjualans as $detail)<tr><td class="ps-4 small font-monospace">{{ $detail->product?->kode_produk ?? '—' }}</td><td style="min-width:160px">{{ $detail->product?->nama_produk ?? 'Barang tidak tersedia' }}</td><td>{{ $detail->qty }}</td><td>{{ $detail->product?->satuan ?? '—' }}</td><td class="text-end text-nowrap">Rp {{ number_format($detail->harga, 2, ',', '.') }}</td><td class="text-end pe-4 text-nowrap fw-semibold">Rp {{ number_format($detail->subtotal, 2, ',', '.') }}</td></tr>@endforeach
</tbody></table></div></section>
                    @if ($penjualan->returns->isNotEmpty())
                        <div class="card card-terapos">
                            <div class="card-header-green">Riwayat Retur</div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead><tr><th>Waktu</th><th>Jenis</th><th>Barang</th><th>Qty</th><th class="text-end">Refund</th><th>Petugas</th></tr></thead>
                                    <tbody>
                                        @foreach ($penjualan->returns as $return)
                                            @foreach ($return->details as $returnedLine)
                                                <tr>
                                                    <td>{{ \App\Support\BusinessTime::display($return->created_at) }}</td>
                                                    <td>{{ $return->reason === 'cancellation' ? 'Pembatalan' : 'Retur' }}</td>
                                                    <td>{{ $returnedLine->detailPenjualan?->product?->nama_produk ?? '-' }}</td>
                                                    <td>{{ $returnedLine->qty }}</td>
                                                    <td class="text-end">Rp {{ number_format($returnedLine->refund_amount, 0, ',', '.') }}</td>
                                                    <td>{{ $return->user?->name ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
</div></div>
@endsection
