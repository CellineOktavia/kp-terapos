<?php

namespace Tests\Feature;

use App\Models\{Product, User, Penjualan, StockMovement, ProductPriceHistory};
use App\Services\DashboardDataService;
use App\Support\{BusinessTime, Rupiah};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Route, Schema};
use Tests\TestCase;

class UatRevisionTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'owner'): User
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);
        return $user;
    }

    private function sale(Product $product, mixed $qty = 1, mixed $paid = 30000): array
    {
        return ['tanggal' => BusinessTime::now()->toDateString(), 'items' => [['product_id' => $product->id, 'qty' => $qty]], 'bayar' => $paid];
    }

    public function test_code_single_character_and_combined_filters_work_without_cost_leak(): void
    {
        $this->user('co_owner');
        $product = Product::factory()->create(['kode_produk' => 'brg3m5l-27', 'nama_produk' => 'Bright G (3M 5L)', 'harga_beli' => 12345, 'merk' => 'Bright']);
        foreach (['brg3m5l-27', 'G'] as $q) {
            $this->getJson(route('search.autocomplete', ['q' => $q]))->assertOk()->assertJsonFragment(['id' => $product->id])->assertJsonMissingPath('0.buy_price');
        }
        $this->get(route('produk.index', ['search' => $product->kode_produk, 'merk' => 'Bright', 'status' => 'active']))->assertOk()->assertSee('Bright G (3M 5L)');
        $this->getJson(route('search.autocomplete', ['q' => $product->kode_produk, 'merk' => 'Different']))->assertExactJson([]);
        $this->getJson(route('search.autocomplete', ['q' => 'does-not-exist']))->assertExactJson([]);
        $this->get(route('produk.show', $product))->assertOk()->assertDontSee('12.345')->assertDontSee('Riwayat Harga Beli');
        $this->get(route('produk.edit', $product))->assertOk()->assertDontSee('12.345')->assertDontSee('id="harga_beli"', false);
    }

    public function test_manual_price_without_reason_preserves_stock_and_records_both_histories(): void
    {
        $owner = $this->user();
        $product = Product::factory()->create(['kode_produk' => 'uat-30', 'harga_beli' => 20000, 'harga_jual' => 30000, 'stok' => 5]);
        $this->put(route('produk.update', $product), ['nama_produk' => $product->nama_produk, 'satuan' => 'pcs', 'stok_minimum' => 5,
            'stok' => 99, 'harga_beli' => '25.000,25', 'harga_jual' => '24.000,50'])->assertSessionHasNoErrors();
        $this->assertEquals(25000.25, $product->fresh()->harga_beli);
        $this->assertEquals(24000.50, $product->fresh()->harga_jual);
        $this->assertEquals(5, $product->fresh()->stok);
        $this->assertDatabaseCount('stock_movements', 0);
        foreach (['beli', 'jual'] as $type) $this->assertDatabaseHas('product_price_histories', ['product_id' => $product->id, 'jenis_harga' => $type,
            'user_id' => $owner->id, 'keterangan' => 'Perubahan Manual melalui Edit Barang']);
        $this->assertEquals(20000, Rupiah::normalize('20.000'));
        $this->assertEquals(20000.25, Rupiah::normalize('20000.25'));
        $this->assertSame('20.000', Rupiah::format(20000));
        $this->assertSame('20.000,50', Rupiah::format(20000.50));
    }

    public function test_zero_sale_price_displays_uncomputable_margin(): void
    {
        $this->user();
        $product = Product::factory()->create(['harga_beli' => 3500, 'harga_jual' => 0]);

        $this->get(route('produk.show', $product))
            ->assertOk()
            ->assertSee('Rp 3.500')
            ->assertSee('Tidak dapat dihitung')
            ->assertDontSee('3.500,00')
            ->assertDontSee('0,00%');
    }

    public function test_payment_and_stock_validation_leave_no_partial_transaction(): void
    {
        $this->user();
        $product = Product::factory()->create(['harga_jual' => 30000, 'stok' => 5]);
        foreach ([10, 0, -1, 1.5, ''] as $qty) {
            $this->post(route('penjualan.store'), $this->sale($product, $qty, 500000))->assertSessionHasErrors();
        }
        $this->post(route('penjualan.store'), $this->sale($product, 1, 20000))->assertSessionHasErrors('bayar');
        $this->assertDatabaseCount('penjualans', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertEquals(5, $product->fresh()->stok);
        $product->update(['stok' => 1]);
        $this->postJson(route('penjualan.store'), $this->sale($product, 2, 60000))->assertUnprocessable()->assertJsonFragment(['items' => ["{$product->nama_produk}: Stok tidak mencukupi. Stok tersedia hanya 1 {$product->satuan}."]]);
    }

    public function test_exact_and_excess_payments_create_correct_change_and_movement_snapshot(): void
    {
        $owner = $this->user();
        $product = Product::factory()->create(['harga_jual' => 20000.25, 'stok' => 5]);
        foreach ([['20.000,25', 0], ['25.000,50', 5000.25]] as [$paid, $change]) {
            $this->post(route('penjualan.store'), $this->sale($product, 1, $paid))->assertSessionHasNoErrors();
            $this->assertEquals($change, Penjualan::latest('id')->first()->kembalian);
        }
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'stock_before' => 4, 'stock_after' => 3, 'user_id' => $owner->id]);
    }

    public function test_origin_allowlist_survives_detail_edit_and_update_for_both_roles(): void
    {
        $product = Product::factory()->create(['kode_produk' => 'uat-30', 'harga_beli' => 20000, 'harga_jual' => 30000]);
        foreach (['owner','co_owner'] as $role) {
            $this->user($role);
            foreach (['products'=>'produk.index','stock'=>'stok.index','critical-stock'=>'stok.kritis','stock-history'=>'stok.riwayat'] as $source=>$route) {
                $args = ['product'=>$product, 'source'=>$source, 'origin'=>['search'=>'test','page'=>2]];
                $this->get(route('produk.show', $args))->assertOk()->assertSee(route($route,['search'=>'test','page'=>2]));
                $this->get(route('produk.edit', $args))->assertOk()->assertSee('source='.$source, false);
            }
        }
        $this->get(route('produk.show', ['product'=>$product,'source'=>'https://evil.example']))->assertOk()->assertDontSee('href="https://evil.example', false);
    }

    public function test_inactive_product_reactivation_keeps_identity_stock_and_history(): void
    {
        $this->user();
        $p = Product::factory()->create(['stok' => 5]);
        $id = $p->id;
        $this->patch(route('produk.status', $p))->assertRedirect(route('produk.index',['status'=>'inactive']));
        $this->get(route('produk.index',['status'=>'inactive']))->assertOk()->assertSee($p->nama_produk);
        $this->get(route('produk.show',$p))->assertOk()->assertSee('Tidak Aktif');
        $this->getJson(route('search.autocomplete',['q'=>$p->kode_produk]))->assertExactJson([]);
        $this->post(route('penjualan.store'),$this->sale($p))->assertSessionHasErrors('items');
        $this->patch(route('produk.status',$p))->assertRedirect(route('produk.index',['status'=>'active']));
        $this->assertDatabaseHas('products',['id'=>$id,'stok'=>5,'aktif'=>true]);
        $this->user('co_owner');
        $this->patch(route('produk.status',$p))->assertForbidden();
        $this->get(route('diskon.edit'))->assertForbidden();
        $this->get(route('backup.index'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_stock_adjustment_endpoints_are_removed_for_both_roles(): void
    {
        $product = Product::factory()->create(['stok' => 5]);

        foreach (['owner', 'co_owner'] as $role) {
            $this->user($role);

            $this->get('/stok/adjustment')->assertNotFound();
            $this->post('/stok/adjustment', [
                'product_id' => $product->id,
                'jenis' => 'masuk',
                'qty' => 1,
                'alasan' => 'uji',
            ])->assertNotFound();

            $this->get(route('stok.index'))->assertOk()->assertDontSee('Koreksi Stok');
            $this->get(route('stok.kritis'))->assertOk()->assertDontSee('Penyesuaian Stok');
        }

        $this->assertSame(5, $product->fresh()->stok);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertFalse(Route::has('stok.adjustment.create'));
        $this->assertFalse(Route::has('stok.adjustment.store'));
    }

    public function test_empty_legacy_module_schema_is_removed(): void
    {
        $this->user();
        $this->assertFalse(Route::has('penjualan.returns.store'));
        foreach ([
            'fakturs',
            'detail_fakturs',
            'penjualan_returns',
            'detail_penjualan_returns',
            'cross_subsidy_ledger_entries',
            'cross_subsidy_programs',
            'suppliers',
            'customers',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} should be removed when empty.");
        }
        $this->assertFalse(Schema::hasColumn('products', 'supplier_id'));
        $this->assertFalse(Schema::hasColumn('penjualans', 'customer_id'));
        $this->assertFalse(Schema::hasColumn('penjualans', 'cross_subsidy_amount'));
        $this->assertFalse(Schema::hasColumn('detail_penjualans', 'cross_subsidy_per_unit'));
        $this->assertFalse(Route::has('supplier.index'));
        $this->assertFalse(Route::has('faktur.index'));
        $this->assertFalse(Route::has('subsidi-silang.edit'));
    }

    public function test_wib_midnight_periods_include_date_columns_with_midnight_suffix(): void
    {
        $owner = $this->user();
        Carbon::setTestNow(Carbon::parse('2026-11-29 17:00:00', 'UTC'));
        try {
            $this->assertSame('30 Nov 2026, 00:00 WIB', BusinessTime::display(now()));
            $sale=Penjualan::create(['nomor_penjualan'=>'TRX999999','user_id'=>$owner->id,'tanggal'=>'2026-11-30','total'=>172000,'bayar'=>172000,'kembalian'=>0]);
            $this->assertSame('2026-11-30 00:00:00', DB::table('penjualans')->where('id',$sale->id)->value('tanggal'));
            foreach (['today','week','month','custom'] as $key) {
                $query=['period'=>$key];
                if ($key==='custom') $query+=['start_date'=>'2026-11-30','end_date'=>'2026-11-30'];
                $data=app(DashboardDataService::class)->getDashboardData(new Request($query));
                $this->assertEquals(172000,$data['periodSales']);
                $this->assertEquals(1,$data['periodSalesCount']);
                $this->get(route('laporan.penjualan',$query))->assertOk()->assertSee('TRX999999');
            }
            $week=BusinessTime::period(new Request(['period'=>'week']));
            $this->assertSame('2026-11-29 17:00:00',$week['utc_start']->toDateTimeString());
            $this->assertSame('2026-12-06 17:00:00',$week['utc_end']->toDateTimeString());
        } finally { Carbon::setTestNow(); }
    }

    public function test_critical_period_filters_activity_without_claiming_historical_stock(): void
    {
        $this->user();
        $p=Product::factory()->create(['stok'=>0,'stok_minimum'=>5]);
        StockMovement::forceCreate(['product_id'=>$p->id,'jenis'=>'keluar','qty'=>1,'created_at'=>'2026-11-29 17:00:00']);
        $this->get(route('laporan.stok-kritis',['period'=>'custom','start_date'=>'2026-11-30','end_date'=>'2026-11-30']))->assertOk()->assertSee($p->nama_produk)->assertSee('dengan aktivitas stok');
        $this->get(route('laporan.stok-kritis',['period'=>'custom','start_date'=>'2026-11-29','end_date'=>'2026-11-29']))->assertOk()->assertDontSee($p->nama_produk);
    }
}
