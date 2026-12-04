<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

class CleanupLegacyDummyCommand extends Command
{
    protected $signature = 'data:cleanup-legacy-dummy {--dry-run} {--apply} {--plan= : Reviewed plan from dry-run}';
    protected $description = 'Audit or remove the verified pre-v4 dummy dataset, preserving all other rows and stocks';

    // Verified against the pre-master SQLite backup and the extracted Excel v4 master.
    // Neither inactive status nor creation date alone is evidence of dummy data.
    private const LEGACY = [
        'TERA0001' => 'Lampu Hannochs Sonic Kuning 15W', 'TERA0003' => 'Stop Kontak 4 Lubang',
        'TERA0005' => 'Sapu Lantai', 'TERA0040' => 'Fitting Lampu E27',
        'TERA0041' => 'Fitting Lampu Gantung', 'TERA0058' => 'Kabel Roll 20 Meter',
        'TERA0078' => 'Dispenser Air Galon Bawah', 'TERA0081' => 'Exhaust Fan 8 Inci',
        'TERA0083' => 'Ember Plastik 10 Liter', 'TERA0100' => 'Pel Microfiber',
        'TERA0104' => 'Lap Microfiber Besar', 'TERA0119' => 'Bayclin Pemutih 1 Liter',
        'TERA0151' => 'Pewangi Ruangan rasa Jasmine',
    ];
    private const TABLES = ['detail_penjualan_returns', 'penjualan_returns', 'cross_subsidy_ledger_entries',
        'detail_penjualans', 'penjualans', 'detail_penerimaan_barangs', 'penerimaan_barangs',
        'stock_movements', 'product_price_histories', 'cross_subsidy_programs', 'products', 'categories',
        'detail_fakturs', 'fakturs', 'users', 'discount_settings'];

    public function handle(): int
    {
        try {
            if (DB::getDriverName() !== 'sqlite') throw new RuntimeException('Only SQLite is supported.');
            $this->integrity(DB::getPdo());
            $plan = $this->plan();
            foreach ($plan['delete'] as $table => $rows) {
                if (!$rows) continue;
                $this->line($table . ': ' . count($rows) . ' rows; IDs ' . implode(', ', array_column($rows, 'id')));
            }
            $this->table(['ID', 'Kode', 'Produk'], array_map(fn ($p) => [$p['id'], $p['kode_produk'], $p['nama_produk']], $plan['delete']['products']));
            if (!$this->option('apply')) {
                $path = storage_path('app/private/uat/cleanup-plan.json');
                if (!is_dir(dirname($path))) mkdir(dirname($path), 0700, true);
                file_put_contents($path, json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
                $this->info('Dry-run only. Review plan: ' . $path);
                return self::SUCCESS;
            }
            if ($this->option('dry-run') || !$this->option('plan')) throw new RuntimeException('Apply requires --plan from a reviewed dry-run.');
            $reviewed = json_decode(file_get_contents($this->option('plan')), true, flags: JSON_THROW_ON_ERROR);
            if ($reviewed !== $plan) throw new RuntimeException('Database changed or plan differs. Run dry-run and review again.');
            $directory = storage_path('app/private/backups');
            if (!is_dir($directory)) mkdir($directory, 0700, true);
            $backup = $directory . '/terapos-before-dummy-cleanup-' . now()->format('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sqlite';
            DB::statement("VACUUM INTO '" . str_replace("'", "''", $backup) . "'");
            $this->integrity(new PDO('sqlite:' . $backup));
            DB::transaction(function () use ($plan) {
                if ($this->plan() !== $plan) throw new RuntimeException('Concurrent changes detected; cleanup cancelled.');
                $protected = $this->protectedSnapshot($plan);
                foreach ($plan['delete'] as $table => $rows) {
                    DB::table($table)->whereIn('id', array_column($rows, 'id'))->delete();
                }
                $this->integrity(DB::getPdo());
                if ($this->protectedSnapshot($plan) !== $protected) throw new RuntimeException('Protected data changed; rollback.');
            });
            $after = $this->counts();
            $path = storage_path('app/private/uat/cleanup-result.json');
            file_put_contents($path, json_encode(['backup' => $backup, 'before' => $plan['counts'], 'after' => $after,
                'deleted' => $plan['delete'], 'integrity' => 'ok', 'foreign_key_check' => [], 'protected_rows_unchanged' => true], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
            $this->info('Cleanup applied. Protected rows, stock and prices unchanged. Backup: ' . $backup);
            $this->line('Audit: ' . $path);
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }

    private function plan(): array
    {
        $master = collect(require database_path('seeders/data/owner_product_master.php'));
        $products = DB::table('products')->whereIn('kode_produk', array_keys(self::LEGACY))->orderBy('id')->get();
        foreach ($products as $product) {
            if ($product->nama_produk !== self::LEGACY[$product->kode_produk] || $product->aktif
                || $master->contains('nama_produk', $product->nama_produk)) {
                throw new RuntimeException("Ambiguous product {$product->id}; confirmation required.");
            }
        }
        $ids = $products->pluck('id')->all();
        $delete = array_fill_keys(self::TABLES, []);
        $delete['products'] = $this->rows('products', $ids);
        foreach (['stock_movements', 'product_price_histories'] as $table) {
            $delete[$table] = $this->matching($table, 'product_id', $ids);
        }
        foreach (['penjualans' => ['detail_penjualans', 'penjualan_id', 'nomor_penjualan', ['TRX000005','TRX000006','TRX000007','TRX000008','TRX000009','TRX000010','TRX000011']],
            'penerimaan_barangs' => ['detail_penerimaan_barangs', 'penerimaan_barang_id', 'nomor_penerimaan', ['TRM000001','TRM000002','TRM000003','TRM000004','TRM000005']]] as $table => [$detailTable, $fk, $number, $allowed]) {
            $parentIds = DB::table($detailTable)->whereIn('product_id', $ids)->pluck($fk)->unique()->all();
            $parents = $this->rows($table, $parentIds);
            foreach ($parents as $parent) {
                if (!in_array($parent[$number], $allowed, true) || $parent['created_at'] >= '2026-11-23'
                    || DB::table($detailTable)->where($fk, $parent['id'])->whereNotIn('product_id', $ids)->exists()) {
                    throw new RuntimeException('Mixed/new transaction requires stock reconciliation: ' . $parent[$number]);
                }
            }
            $delete[$table] = $parents;
            $delete[$detailTable] = $this->matching($detailTable, $fk, $parentIds);
        }
        $saleIds = array_column($delete['penjualans'], 'id');
        $delete['penjualan_returns'] = $this->matching('penjualan_returns', 'penjualan_id', $saleIds);
        $delete['detail_penjualan_returns'] = $this->matching('detail_penjualan_returns', 'penjualan_return_id', array_column($delete['penjualan_returns'], 'id'));
        if (DB::table('cross_subsidy_ledger_entries')->whereIn('penjualan_id', $saleIds)->exists()
            || DB::table('detail_fakturs')->whereIn('product_id', $ids)->exists()
            || DB::table('cross_subsidy_programs')->whereIn('source_product_id', $ids)->orWhereIn('recipient_product_id', $ids)->exists()) {
            throw new RuntimeException('Additional invoice/subsidy relations require manual review.');
        }
        // Old movement rows only, plus the recorded return of the verified dummy sale.
        foreach ($delete['stock_movements'] as $row) {
            if ($row['created_at'] >= '2026-11-23' && $row['keterangan'] !== 'Retur penjualan TRX000011') {
                throw new RuntimeException('New movement on a legacy product requires confirmation: ' . $row['id']);
            }
        }
        foreach (DB::table('categories')->whereIn('id', range(5, 14))->orderBy('id')->get() as $category) {
            if ($category->created_at < '2026-11-23' && !$master->contains('kategori', $category->nama_kategori)
                && !DB::table('products')->where('category_id', $category->id)->whereNotIn('id', $ids)->exists()) {
                $delete['categories'][] = (array) $category;
            }
        }
        return ['database' => realpath(DB::connection()->getDatabaseName()) ?: DB::connection()->getDatabaseName(),
            'counts' => $this->counts(), 'delete' => $delete, 'protected_hash' => hash('sha256', serialize($this->protectedSnapshot(['delete' => $delete])))];
    }

    private function matching(string $table, string $column, array $ids): array
    {
        return DB::table($table)->whereIn($column, $ids)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
    }
    private function rows(string $table, array $ids): array { return $this->matching($table, 'id', $ids); }
    private function counts(): array { return collect(self::TABLES)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all(); }
    private function protectedSnapshot(array $plan): array
    {
        return collect(self::TABLES)->mapWithKeys(fn ($t) => [$t => DB::table($t)->whereNotIn('id', array_column($plan['delete'][$t], 'id'))->orderBy('id')->get()->map(fn ($r) => (array) $r)->all()])->all();
    }
    private function integrity(PDO $pdo): void
    {
        if ($pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok' || $pdo->query('PRAGMA foreign_key_check')->fetchAll()) {
            throw new RuntimeException('SQLite integrity or foreign key check failed.');
        }
    }
}
