<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Shift;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AjaxTableSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_keuangan_and_laba_rugi_expose_ajax_sync_containers_across_pages(): void
    {
        $source = Source::factory()->create(['name' => 'CASH']);
        Income::factory()->count(12)->create([
            'source_id' => $source->id,
            'date' => '2026-10-15',
        ]);

        $keuangan = User::factory()->keuangan()->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($keuangan)
            ->get(route('laporan-keuangan', ['page' => 2]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('id="tableContainer"', false)
            ->assertSee('data-ajax-sync="tableContainer"', false)
            ->assertSee('data-ajax-sync="filterCard"', false)
            ->assertSee('data-ajax-sync="exportPdfBtn"', false)
            ->assertSee('data-ajax-form', false)
            ->assertSee('data-ajax-link', false);

        $this->actingAs($owner)
            ->get(route('laporan-owner', ['page' => 2]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('id="tableContainer"', false)
            ->assertSee('data-ajax-sync="tableContainer"', false)
            ->assertSee('data-ajax-sync="summaryCards"', false)
            ->assertSee('data-ajax-sync="filterCard"', false)
            ->assertSee('data-ajax-sync="exportPdfBtn"', false)
            ->assertSee('Halaman 2 dari 2');
    }

    public function test_kategori_and_shift_tables_expose_ajax_table_container_and_page_numbering(): void
    {
        Bill::factory()->count(7)->create();
        Source::factory()->count(7)->create();

        $kasir = User::factory()->kasir()->create();
        Shift::create(['user_id' => $kasir->id, 'opened_at' => now(), 'opening_cash' => 10000]);

        $keuangan = User::factory()->keuangan()->create();

        $this->actingAs($keuangan)
            ->get(route('sumber-keluar.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('id="tableContainer"', false)
            ->assertSee('data-ajax-sync="tableContainer"', false)
            ->assertSee('Menampilkan')
            ->assertSee('dari')
            ->assertSee('Hal.')
            ->assertDontSee('sm:hidden', false)
            ->assertSee('>6', false);

        $this->actingAs($keuangan)
            ->get(route('sumber-masuk.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('id="tableContainer"', false)
            ->assertSee('data-ajax-sync="tableContainer"', false)
            ->assertSee('>6', false);

        $this->actingAs($keuangan)
            ->get(route('shift.index'))
            ->assertOk()
            ->assertSee('id="tableContainer"', false)
            ->assertSee('data-ajax-sync="tableContainer"', false);
    }

    public function test_existing_transaction_and_menu_tables_support_ajax_filter_and_table_sync(): void
    {
        Expense::factory()->create(['date' => '2026-10-15']);
        $keuangan = User::factory()->keuangan()->create();

        foreach ([
            route('pembayaran.index'),
            route('uang-masuk.search'),
            route('expenses.search'),
            route('menu.search'),
        ] as $url) {
            $this->actingAs($keuangan)
                ->get($url)
                ->assertOk()
                ->assertSee('id="tableContainer"', false)
                ->assertSee('data-ajax-sync="tableContainer"', false)
                ->assertSee('data-ajax-sync="filterCard"', false)
                ->assertSee('data-ajax-form', false);
        }
    }

    public function test_rows_per_page_selector_works_and_falls_back_safely_across_tables(): void
    {
        $source = Source::factory()->create(['name' => 'CASH']);
        Income::factory()->count(12)->create([
            'source_id' => $source->id,
            'type' => 'payment',
            'date' => '2026-10-15',
        ]);
        Bill::factory()->count(7)->create();

        $keuangan = User::factory()->keuangan()->create();
        $owner = User::factory()->owner()->create();

        // 12 rows with per_page=25 fits in 1 page, yet per-page selector remains visible
        $this->actingAs($keuangan)
            ->get(route('laporan-keuangan', ['per_page' => 25]))
            ->assertOk()
            ->assertViewHas('laporan', fn ($laporan) => $laporan->perPage() === 25 && $laporan->count() === 12)
            ->assertSee('data-ajax-per-page', false)
            ->assertSee('<option value="25" selected>', false);

        // per_page=5 splits 12 rows into 3 pages on Laba Rugi and preserves query string
        $this->actingAs($owner)
            ->get(route('laporan-owner', ['per_page' => 5]))
            ->assertOk()
            ->assertViewHas('laporan', fn ($laporan) => $laporan->perPage() === 5 && $laporan->lastPage() === 3)
            ->assertSee('per_page=5', false);

        // Invalid per_page falls back safely to default (10 for pembayaran, 5 for bills)
        $this->actingAs($keuangan)
            ->get(route('pembayaran.index', ['per_page' => 9999]))
            ->assertOk()
            ->assertViewHas('pembayarans', fn ($p) => $p->perPage() === 10);

        $this->actingAs($keuangan)
            ->get(route('sumber-keluar.index', ['per_page' => 0]))
            ->assertOk()
            ->assertViewHas('Bills', fn ($b) => $b->perPage() === 5);

        $this->actingAs($keuangan)
            ->get(route('sumber-keluar.index', ['per_page' => 10]))
            ->assertOk()
            ->assertViewHas('Bills', fn ($b) => $b->perPage() === 10 && $b->count() === 7)
            ->assertSee('data-ajax-per-page', false);
    }
}
