<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const EMPTY_TABLES = [
        'cross_subsidy_ledger_entries',
        'detail_penjualan_returns',
        'penjualan_returns',
        'detail_fakturs',
        'fakturs',
        'suppliers',
        'customers',
    ];

    public function up(): void
    {
        foreach (self::EMPTY_TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Legacy table {$table} contains rows; preserve its history and review manually.");
            }
        }

        $this->assertNoLegacyReferences('products', 'supplier_id');
        $this->assertZero('penjualans', 'cross_subsidy_amount');
        $this->assertNoLegacyReferences('penjualans', 'customer_id');
        $this->assertZero('detail_penjualans', 'cross_subsidy_per_unit');
        if (Schema::hasTable('cross_subsidy_programs')
            && DB::table('cross_subsidy_programs')->where('is_active', true)->exists()) {
            throw new RuntimeException('An active cross-subsidy program exists; preserve it and review manually.');
        }

        Schema::dropIfExists('cross_subsidy_ledger_entries');
        Schema::dropIfExists('detail_penjualan_returns');
        Schema::dropIfExists('penjualan_returns');
        Schema::dropIfExists('detail_fakturs');
        Schema::dropIfExists('fakturs');
        Schema::dropIfExists('cross_subsidy_programs');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn('supplier_id');
        });

        Schema::dropIfExists('suppliers');

        Schema::table('penjualans', function (Blueprint $table): void {
            $table->dropForeign(['customer_id']);
            $table->dropColumn(['customer_id', 'cross_subsidy_amount']);
        });

        Schema::dropIfExists('customers');

        Schema::table('detail_penjualans', function (Blueprint $table): void {
            $table->dropColumn('cross_subsidy_per_unit');
        });
    }

    public function down(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_supplier')->unique();
            $table->string('nama_supplier');
            $table->string('nama_kontak');
            $table->string('telepon');
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_customer')->unique();
            $table->string('nama_customer');
            $table->string('telepon')->nullable();
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('penjualans', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
            $table->decimal('cross_subsidy_amount', 15, 2)->default(0);
        });

        Schema::table('detail_penjualans', function (Blueprint $table): void {
            $table->decimal('cross_subsidy_per_unit', 15, 2)->default(0);
        });

        Schema::create('cross_subsidy_programs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('source_product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->foreignId('recipient_product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->decimal('allocation_percentage', 5, 2)->default(0);
            $table->decimal('subsidy_amount', 15, 2)->default(0);
            $table->decimal('maximum_subsidy', 15, 2)->default(0);
            $table->decimal('minimum_selling_price', 15, 2)->default(0);
            $table->boolean('is_active')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fakturs', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor_faktur')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('total', 15, 2);
            $table->date('tanggal');
            $table->timestamps();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('detail_fakturs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('faktur_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('qty');
            $table->decimal('harga', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('penjualan_returns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penjualan_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('request_token')->unique();
            $table->string('reason');
            $table->decimal('refund_amount', 15, 2);
            $table->timestamps();
        });

        Schema::create('detail_penjualan_returns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penjualan_return_id')->constrained('penjualan_returns')->cascadeOnDelete();
            $table->foreignId('detail_penjualan_id')->constrained('detail_penjualans')->restrictOnDelete();
            $table->unsignedInteger('qty');
            $table->decimal('refund_amount', 15, 2);
            $table->timestamps();
            $table->unique(['penjualan_return_id', 'detail_penjualan_id']);
        });

        Schema::create('cross_subsidy_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('program_id')->constrained('cross_subsidy_programs')->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('penjualan_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('detail_penjualan_id')->nullable()->constrained('detail_penjualans')->restrictOnDelete();
            $table->foreignId('penjualan_return_id')->nullable()->constrained('penjualan_returns')->restrictOnDelete();
            $table->foreignId('reverses_entry_id')->nullable()->constrained('cross_subsidy_ledger_entries')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entry_type');
            $table->decimal('amount', 15, 2);
            $table->decimal('rate_snapshot', 5, 2)->nullable();
            $table->decimal('unit_amount_snapshot', 15, 2)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
            $table->index(['program_id', 'entry_type']);
            $table->index(['detail_penjualan_id', 'entry_type']);
        });
    }

    private function assertNoLegacyReferences(string $table, string $column): void
    {
        if (Schema::hasColumn($table, $column) && DB::table($table)->whereNotNull($column)->exists()) {
            throw new RuntimeException("{$table}.{$column} still contains references; preserve the data and review manually.");
        }
    }

    private function assertZero(string $table, string $column): void
    {
        if (Schema::hasColumn($table, $column) && DB::table($table)->where($column, '<>', 0)->exists()) {
            throw new RuntimeException("{$table}.{$column} contains legacy values; preserve the data and review manually.");
        }
    }
};
