<?php

namespace Tests\Feature;

use App\Exports\WarehouseExport;
use App\Models\DispenseRequest;
use App\Models\Satker;
use App\Models\Setting;
use App\Models\User;
use App\Models\WarehouseItem;
use App\Models\WarehouseOutflow;
use Database\Seeders\SatkerSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WarehouseVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(SatkerSeeder::class);

        $satkerId = Satker::where('code', 'RES-MTR')->value('id');
        $samples = [
            ['DEMO - Sepatu Olahraga', 'Stok', '40', 56, 14, 'Penerima Demo 001'],
            ['DEMO - Topi Lapangan', 'Stok', 'M', 44, 0, null],
            ['DEMO - Seragam PDH', 'Luar Stok', 'L', 18, 4, 'Penerima Demo 002'],
        ];

        foreach ($samples as [$name, $category, $sizeLabel, $stock, $quantity, $recipient]) {
            $item = WarehouseItem::create(['name' => $name, 'kategori_stok' => $category]);
            $size = $item->sizes()->create(['size_label' => $sizeLabel, 'stock' => $stock]);

            if ($recipient !== null) {
                WarehouseOutflow::create([
                    'warehouse_item_size_id' => $size->id,
                    'satker_id' => $satkerId,
                    'quantity' => $quantity,
                    'outflow_date' => now()->toDateString(),
                    'recipient_name' => $recipient,
                    'reference_note' => $category === 'Stok' ? 'Sudah Ada' : 'Belum Ada',
                ]);
            }
        }
    }

    public function test_only_the_warehouse_head_can_manage_visibility_for_the_three_warehouse_roles(): void
    {
        $superadmin = $this->createUser('superadmin');
        $head = $this->createUser('kepala_gudang');
        $warehouseAdmin = $this->createUser('admin_gudang');
        $settings = route('admin.warehouse-items.visibility.update');
        $profile = route('profile');
        $index = route('admin.warehouse-items.index');
        $outsideStockTab = route('admin.warehouse-items.index', ['kategori_stok' => 'Luar Stok']);

        $this->actingAs($superadmin)->get(route('superadmin.settings.index'))
            ->assertOk()->assertDontSeeText('Visibilitas Gudang');
        $this->put('/superadmin/settings/warehouse-visibility', ['warehouse_show_outside_stock' => 'off'])
            ->assertNotFound();
        foreach ([$superadmin, $warehouseAdmin] as $user) {
            $this->actingAs($user)->get($index)->assertOk()
                ->assertSeeText('DEMO - Seragam PDH')->assertDontSeeText('Visibilitas Gudang');
            $this->get($profile)->assertOk()->assertDontSeeText('Visibilitas Gudang');
            $this->put($settings, ['warehouse_show_outside_stock' => 'off'])->assertForbidden();
        }
        $this->assertTrue(WarehouseItem::showsOutsideStock());

        $this->actingAs($head)->get($index)->assertOk()->assertDontSeeText('Visibilitas Gudang');
        $page = $this->get($profile)->assertOk()
            ->assertSee('aria-controls="warehouse-visibility-dialog"', false);
        $html = new DOMDocument;
        $html->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($html);
        $this->assertSame(1, $xpath->query('//dialog[@id="warehouse-visibility-dialog" and not(@open)]')->length);
        $this->assertSame(1, $xpath->query('//dialog[@id="warehouse-visibility-dialog"]//input[@value="on" and @checked]')->length);
        $this->put($settings, ['warehouse_show_outside_stock' => 'off'])
            ->assertRedirect($profile.'#visibilitas-gudang')
            ->assertSessionHas('warehouse_visibility_success');
        $this->assertDatabaseHas('audit_logs', ['action' => 'UPDATE_WAREHOUSE_VISIBILITY', 'user_id' => $head->id]);

        foreach ([$superadmin, $head, $warehouseAdmin] as $user) {
            $this->actingAs($user)->get($index)
                ->assertOk()->assertSeeText('DEMO - Sepatu Olahraga')->assertDontSeeText('DEMO - Seragam PDH')
                ->assertViewHas('stats', ['total_items' => 2, 'total_stock' => 100])
                ->assertViewHas('showOutsideStock', false);
            $this->get($index, ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()->assertDontSeeText('DEMO - Seragam PDH');
            $this->get($outsideStockTab)->assertRedirect($index);
        }

        $this->actingAs($this->createUser('kabak_bekum'))->get($outsideStockTab)
            ->assertOk()->assertSeeText('DEMO - Seragam PDH');
        $this->actingAs($warehouseAdmin)->get(route('dashboard'))
            ->assertOk()->assertDontSeeText('DEMO - Seragam PDH')->assertViewHas('totalStock', 100);

        $page = $this->actingAs($head)->get($profile)->assertOk();
        $html->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertSame(1, (new DOMXPath($html))->query('//dialog[@id="warehouse-visibility-dialog"]//input[@value="off" and @checked]')->length);
        $this->put($settings, ['warehouse_show_outside_stock' => 'on'])->assertRedirect($profile.'#visibilitas-gudang');
        $this->get($outsideStockTab)->assertOk()->assertSeeText('DEMO - Seragam PDH');
        $this->assertDatabaseCount('warehouse_items', 3);
    }

    public function test_a_superadmin_with_the_warehouse_head_role_cannot_manage_visibility(): void
    {
        Role::findOrCreate('kepala_gudang');
        $user = $this->createUser('superadmin')->assignRole('kepala_gudang');

        $this->actingAs($user)->get(route('profile'))->assertOk()
            ->assertDontSeeText('Visibilitas Gudang');
        $this->put(route('admin.warehouse-items.visibility.update'), ['warehouse_show_outside_stock' => 'off'])
            ->assertForbidden();
    }

    public function test_hidden_stock_is_excluded_from_reports_downloads_and_direct_item_routes(): void
    {
        Setting::setValue(WarehouseItem::SHOW_OUTSIDE_STOCK_SETTING, 'off');
        $outsideItem = WarehouseItem::where('name', 'DEMO - Seragam PDH')->firstOrFail();
        $outsideItem->update(['kategori_stok' => 'LUAR STOK']);
        $outsideOutflow = WarehouseOutflow::where('recipient_name', 'Penerima Demo 002')->firstOrFail();
        $outsideOutflow->update(['reference_note' => 'Sudah Ada']);

        $user = $this->createUser('kepala_gudang');
        $this->actingAs($user)->get(route('admin.warehouse-items.dispense-form'))
            ->assertOk()->assertSeeText('DEMO - Sepatu Olahraga')->assertDontSeeText('DEMO - Seragam PDH');
        $this->get(route('admin.warehouse-items.sizes.index', $outsideItem))->assertNotFound();
        $this->get(route('admin.warehouse-items.api.item-sizes', $outsideItem))->assertNotFound();
        $this->get(route('admin.warehouse-items.reports'))
            ->assertOk()->assertSeeText('Penerima Demo 001')->assertDontSeeText('Penerima Demo 002')
            ->assertViewHas('totalItemsOut', 14);
        $this->get(route('admin.warehouse-items.sppm'))
            ->assertOk()->assertSeeText('Penerima Demo 001')->assertDontSeeText('Penerima Demo 002');
        $this->get(route('admin.warehouse-items.reports.download-sppm', $outsideOutflow))->assertNotFound();
        $this->assertSame(
            ['DEMO - Sepatu Olahraga', 'DEMO - Topi Lapangan'],
            (new WarehouseExport)->view()->getData()['items']->pluck('name')->all(),
        );

        $outsideOutflow->delete();
        $this->get(route('admin.warehouse-items.deletion-history', ['search' => 'Penerima Demo 002']))
            ->assertOk()->assertViewHas('outflows', fn ($outflows) => $outflows->isEmpty());
    }

    public function test_existing_mixed_dispense_requests_are_hidden_until_visibility_is_restored(): void
    {
        $warehouseAdmin = $this->createUser('admin_gudang');
        $head = $this->createUser('kepala_gudang');
        $stockItem = WarehouseItem::where('name', 'DEMO - Sepatu Olahraga')->firstOrFail();
        $outsideItem = WarehouseItem::where('name', 'DEMO - Seragam PDH')->firstOrFail();
        $size = $outsideItem->sizes()->where('size_label', 'L')->firstOrFail();
        $payload = [
            'dispense_method' => 'method_1',
            'satker_id' => $warehouseAdmin->satker_id,
            'recipient_name' => 'Penerima Uji',
            'outflow_date' => '2026-12-14',
            'items' => [['sizes' => [
                ['warehouse_item_size_id' => $stockItem->sizes()->firstOrFail()->id, 'quantity' => 1],
                ['warehouse_item_size_id' => $size->id, 'quantity' => 1],
            ]]],
        ];
        $request = DispenseRequest::create(['user_id' => $warehouseAdmin->id, 'status' => 'pending', 'payload' => $payload]);
        $requests = route('admin.warehouse-items.edit-requests.index');

        Setting::setValue(WarehouseItem::SHOW_OUTSIDE_STOCK_SETTING, 'off');
        $this->actingAs($warehouseAdmin)->post(route('admin.warehouse-items.dispense'), $payload)->assertNotFound();
        $this->actingAs($head)->get($requests)
            ->assertOk()->assertViewHas('dispenseRequests', fn ($requests) => $requests->isEmpty());
        $this->post(route('admin.warehouse-items.dispense-requests.approve', $request))->assertNotFound();

        Setting::setValue(WarehouseItem::SHOW_OUTSIDE_STOCK_SETTING, 'on');
        $this->get($requests)->assertOk()->assertSeeText('DEMO - Seragam PDH');
    }

    private function createUser(string $role): User
    {
        Role::findOrCreate($role);

        return User::factory()->create(['satker_id' => Satker::where('code', 'RES-MTR')->value('id')])
            ->assignRole($role);
    }
}
