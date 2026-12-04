@extends('app.master')

@section('content')
    <style>
        /* ==========================================
           TERAPOS SYSTEM UNIFIED DESIGN SYSTEM
           ========================================== */
        .card-terapos {
            border: 1px solid #f0f0f0 !important;
            border-radius: 16px !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03) !important;
            background-color: #ffffff;
            overflow: hidden;
        }

        .card-terapos .card-header-blue {
            background-color: #0d6efd !important;
            color: #ffffff;
            font-weight: 600;
            padding: 14px 20px;
            border: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        .label-title {
            font-size: 11px;
            font-weight: 700;
            color: #a0aec0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            display: block;
        }

        .form-control-terapos {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            padding: 10px 14px;
            font-size: 14px;
            color: #2d3748;
        }

        .form-control-terapos:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
        }

        .btn-add-product {
            background: linear-gradient(135deg, #0d6efd, #3b82f6);
            border: none;
            color: #ffffff;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
        }

        .btn-add-product:hover {
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(13, 110, 253, 0.3);
        }

        .product-code-badge {
            background-color: #ebf8ff;
            color: #3182ce;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 8px;
            display: inline-block;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.2s;
        }

        .product-code-badge:hover {
            background-color: #bee3f8;
            color: #2b6cb0;
        }

        .stock-good {
            background-color: rgba(25, 135, 84, 0.1);
            color: #198754;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-block;
        }

        .stock-critical {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-block;
        }

        .table-terapos th {
            font-size: 11px;
            font-weight: 700;
            color: #a0aec0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #edf2f7;
            padding: 16px 14px;
            background-color: #f8fafc;
        }

        .table-terapos td {
            padding: 16px 14px;
            border-bottom: 1px solid #f7fafc;
            color: #2d3748;
            vertical-align: middle;
        }

        .table-terapos tbody tr:hover {
            background-color: #f8fbff;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 10px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .btn-view {
            background-color: rgba(13, 110, 253, 0.1);
            color: #0d6efd;
        }

        .btn-view:hover {
            background-color: rgba(13, 110, 253, 0.2);
            color: #0d6efd;
        }

        .btn-edit {
            background-color: rgba(245, 158, 11, 0.1);
            color: #d97706;
        }

        .btn-edit:hover {
            background-color: rgba(245, 158, 11, 0.2);
            color: #d97706;
        }

        .btn-delete {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .btn-delete:hover {
            background-color: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }

        /* Modal Styling Kustom TERAPOS */
        .modal-terapos .modal-content {
            border-radius: 20px;
            border: none;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
            overflow: hidden;
        }

        .icon-box-danger {
            width: 65px;
            height: 65px;
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.85rem;
            margin: 0 auto 16px;
        }
    </style>

    <div class="container-fluid px-0">

        <!-- Header Halaman & Tombol Tambah -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Data Barang</h3>
                <p class="text-muted small mb-0">Kelola seluruh daftar barang TERAPOS.</p>
            </div>
            <a href="{{ route('produk.create') }}" class="btn-add-product">
                <i class="bi bi-plus-circle-fill"></i> Tambah Barang
            </a>
        </div>

        <!-- Alert Notifikasi Flash Session -->
        @if (session('success'))
            <div class="alert alert-success border-0 rounded-3 shadow-sm mb-4 d-flex align-items-center gap-2"
                style="background-color: #d1e7dd; color: #0f5132;">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>{{ session('success') }}</div>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger border-0 rounded-3 shadow-sm mb-4 d-flex align-items-center gap-2"
                style="background-color: #f8d7da; color: #842029;">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        <!-- Card Filter & Pencarian -->
        <nav class="period-options mb-3" aria-label="Status barang">
        @foreach(['all'=>'Semua Barang', 'active'=>'Barang Aktif', 'inactive'=>'Barang Nonaktif'] as $key=>$label)
            <a href="{{ route('produk.index', array_merge(request()->except('page'), ['status'=>$key])) }}" class="btn {{ ($filters['status'] ?? 'active') === $key ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }} <span class="badge bg-light text-dark">{{ $statusCounts[$key] }}</span></a>
        @endforeach
        </nav>
        <div class="card card-terapos mb-4">
            <div class="card-header-blue">
                <i class="bi bi-funnel-fill"></i> Filter & Pencarian Data Barang
            </div>
            <div class="card-body p-4">
                <form method="GET" action="{{ route('produk.index') }}">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-4 col-md-6">
                            <label for="product-search" class="label-title">Kata Kunci Search</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"
                                    style="border-radius: 10px 0 0 10px;">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input id="product-search" type="text" name="search"
                                    class="form-control form-control-terapos border-start-0"
                                    data-terapos-autocomplete
                                    data-autocomplete-url="{{ route('search.autocomplete') }}"
                                    data-autocomplete-fields="code,name,merk,category"
                                    data-autocomplete-include-inactive="{{ in_array(request('status'), ['inactive', 'all']) ? '1' : '0' }}"
                                    placeholder="Cari kode, nama barang, merk, atau kategori..."
                                    value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label for="category_id" class="label-title">Kategori</label>
                            <select id="category_id" name="category_id" class="form-select form-control-terapos">
                                <option value="">Semua Kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>
                                        {{ $category->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label for="merk" class="label-title">Merk</label>
                            <select id="merk" name="merk" class="form-select form-control-terapos">
                                <option value="">Semua Merk</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand }}" @selected(($filters['merk'] ?? '') === $brand)>
                                        {{ $brand }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label for="status" class="label-title">Status</label>
                            <select id="status" name="status" class="form-select form-control-terapos">
                                <option value="active" @selected(($filters['status'] ?? 'active') === 'active')>Aktif</option>
                                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Tidak Aktif</option>
                                <option value="all" @selected(($filters['status'] ?? '') === 'all')>Semua</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <button type="submit"
                                class="btn btn-primary w-100 fw-semibold rounded-3 py-2 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-filter"></i> Cari Barang
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Card Tabel Data Produk -->
        <div class="card card-terapos">
            <div class="card-header-blue d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-box-seam-fill"></i>
                    Daftar Barang
                </div>
                <span class="badge bg-white text-primary rounded-pill px-3 py-1 font-monospace fw-bold"
                    style="font-size: 12px;">
                    Total: {{ $products->total() }} Barang
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-borderless table-terapos mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Merk</th>
                                <th>Satuan</th>
                                @if(auth()->user()->isOwner())
                                    <th class="text-end">Harga Modal</th>
                                @endif
                                <th class="text-end">Harga Jual</th>
                                <th>Status Aktif</th>
                                <th class="text-center pe-4" width="130">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                                <tr>
                                    <td class="ps-4">
                                        <a href="{{ route('produk.show', ['product' => $product->id] + \App\Support\ProductNavigation::context('products')) }}" class="product-code-badge">
                                            {{ $product->kode_produk }}
                                        </a>
                                    </td>
                                    <td class="fw-bold text-dark">
                                        {{ $product->nama_produk }}
                                    </td>
                                    <td>
                                        <span
                                            class="text-muted small">{{ $product->category?->nama_kategori ?? '-' }}</span>
                                    </td>
                                    <td>{{ $product->merk ?: '-' }}</td>
                                    <td>{{ $product->satuan }}</td>
                                    @if(auth()->user()->isOwner())
                                        <td class="text-end fw-bold">Rp {{ number_format($product->harga_beli, 0, ',', '.') }}</td>
                                    @endif
                                    <td class="text-end fw-bold text-dark">
                                        Rp {{ number_format($product->harga_jual, 0, ',', '.') }}
                                    </td>
                                    <td><span class="badge {{ $product->aktif ? 'bg-success' : 'bg-secondary' }}">{{ $product->aktif ? 'Aktif' : 'Tidak Aktif' }}</span></td>
                                    <td class="text-center pe-4">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="{{ route('produk.show', ['product' => $product->id] + \App\Support\ProductNavigation::context('products')) }}" class="action-btn btn-view"
                                                title="Lihat Detail Barang">
                                                <i class="bi bi-eye-fill"></i>
                                            </a>
                                            <a href="{{ route('produk.edit', ['product' => $product->id] + \App\Support\ProductNavigation::context('products')) }}" class="action-btn btn-edit"
                                                title="Edit Barang">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                            @if(auth()->user()->isOwner())
                                            <button type="button" class="action-btn {{ $product->aktif ? 'btn-delete' : 'btn-edit' }}"
                                                title="{{ $product->aktif ? 'Nonaktifkan Barang' : 'Aktifkan Barang' }}"
                                                data-url="{{ route('produk.status', $product) }}"
                                                data-name="{{ $product->nama_produk }}" data-stock="{{ $product->stok }} {{ $product->satuan }}"
                                                data-action="{{ $product->aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $product->aktif ? 'bi-toggle-off' : 'bi-toggle-on' }}"></i>
                                            </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->isOwner() ? '9' : '8' }}" class="text-center py-5 text-muted">
                                        <i class="bi bi-box-seam fs-1 d-block mb-3 text-secondary opacity-50"></i>
                                        <div class="fw-bold fs-6 text-dark">Tidak ada barang yang ditemukan</div>
                                        <p class="small text-muted mb-0">Coba ubah kata kunci pencarian Anda atau tambahkan
                                            barang baru.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($products->hasPages())
                <div class="card-footer bg-white border-top-0 p-4">
                    {{ $products->links() }}
                </div>
            @endif
        </div>

    </div>

    <div class="modal fade modal-terapos" id="productStatusModal" tabindex="-1" aria-labelledby="productStatusTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <div class="icon-box-danger">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>
                    <h4 id="productStatusTitle" class="fw-bold text-dark mb-2">Ubah Status Barang?</h4>
                    <p class="text-muted small mb-3">
                        <span id="product-status-action"></span> <strong id="modal-product-name"></strong>?
                    </p>
                    <p id="product-status-stock" class="small fw-bold"></p><div class="alert alert-warning border-0 rounded-3 text-start small p-3 mb-4"
                        style="background-color: #fff3cd; color: #664d03;">
                        <i class="bi bi-info-circle-fill me-1"></i> Barang tidak aktif tidak dapat dipakai pada Penjualan atau Penerimaan baru. Histori barang tetap disimpan.
                    </div>

                    <form id="product-status-form" method="POST" action="">
                        @csrf
                        @method('PATCH')
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light px-4 py-2 rounded-3 fw-semibold border"
                                data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button id="product-status-confirm" type="submit" class="btn btn-danger px-4 py-2 rounded-3 fw-semibold">
                                Konfirmasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('[data-url][data-action]').forEach(function(button) {
                button.addEventListener('click', function() {
                    document.getElementById('product-status-form').action = this.dataset.url;
                    document.getElementById('modal-product-name').textContent = this.dataset.name;
                    document.getElementById('product-status-stock').textContent = 'Stok tersimpan: ' + this.dataset.stock + '. Perubahan status tidak mengubah stok.';
                    document.getElementById('product-status-action').textContent = this.dataset.action;
                    const confirmButton = document.getElementById('product-status-confirm');
                    confirmButton.textContent = this.dataset.action + ' Barang';
                    confirmButton.classList.toggle('btn-danger', this.dataset.action === 'Nonaktifkan');
                    confirmButton.classList.toggle('btn-success', this.dataset.action === 'Aktifkan');
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('productStatusModal')).show();
                });
            });
        </script>
    @endpush
@endsection
