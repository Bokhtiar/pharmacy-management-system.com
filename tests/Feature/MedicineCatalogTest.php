<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineUnit;
use App\Models\Rack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsStaff;
use Tests\TestCase;

class MedicineCatalogTest extends TestCase
{
    use ActsAsStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
    }

    public function test_the_catalog_needs_permission(): void
    {
        $this->actingAsCashier();

        $this->get(route('medicines.index'))->assertForbidden();
        $this->get(route('masters.index', 'racks'))->assertForbidden();
        $this->get(route('medicines.search', ['q' => 'x']))->assertForbidden();
        $this->post(route('medicines.store'), $this->input())->assertForbidden();
    }

    public function test_master_lists_can_be_managed(): void
    {
        $this->actingAsAdmin();

        $this->post(route('masters.store', 'racks'), ['code' => 'A-01', 'description' => 'Front'])->assertSessionHasNoErrors();
        $this->post(route('masters.store', 'racks'), ['code' => 'A-01'])->assertSessionHasErrors('code');
        $rack = Rack::sole();
        $this->get(route('masters.index', 'racks'))->assertOk()->assertSee('A-01');
        $this->get(route('masters.edit', ['racks', $rack->id]))->assertOk();
        $this->put(route('masters.update', ['racks', $rack->id]), ['code' => 'A-02'])->assertSessionHasNoErrors();
        $this->assertSame('A-02', $rack->fresh()->code);

        $medicine = Medicine::factory()->create(['rack_id' => $rack->id]);
        $medicine->delete();
        $this->delete(route('masters.destroy', ['racks', $rack->id]))->assertSessionHasErrors('delete');

        $medicine->forceFill(['rack_id' => null])->save();
        $this->delete(route('masters.destroy', ['racks', $rack->id]))->assertSessionHasNoErrors();
        $this->assertSame(0, Rack::count());
    }

    public function test_a_medicine_can_be_created_with_box_strip_and_piece(): void
    {
        $this->actingAsAdmin();

        $this->get(route('medicines.create'))->assertOk();
        $this->post(route('medicines.store'), $this->input())->assertRedirect(route('medicines.index'))->assertSessionHasNoErrors();

        $medicine = Medicine::sole();
        $this->assertSame('A-01', $medicine->rack->code);
        $this->assertSame('Piece', $medicine->base_unit_name);
        $this->assertSame(['Box' => 100, 'Strip' => 10, 'Piece' => 1], $medicine->units->pluck('conversion_factor', 'unit_name')->all());
        $this->assertSame('Piece', $medicine->baseUnit->unit_name);
        $this->assertSame('Strip', $medicine->units->firstWhere('is_default_sale_unit', true)->unit_name);
        $this->get(route('medicines.index', ['q' => 'napa']))->assertOk()->assertSee('Napa 500mg');
        $this->get(route('medicines.edit', $medicine))->assertOk()->assertSee('Strip');
    }

    public function test_exactly_one_base_unit_is_required(): void
    {
        $this->actingAsAdmin();

        $none = $this->input(['units' => [['unit_name' => 'Strip', 'conversion_factor' => 10]], 'default_sale_unit' => 0, 'default_purchase_unit' => 0]);
        $two = $this->input(['units' => [['unit_name' => 'Piece', 'conversion_factor' => 1], ['unit_name' => 'Tablet', 'conversion_factor' => 1]], 'default_sale_unit' => 0, 'default_purchase_unit' => 0]);

        $this->post(route('medicines.store'), $none)->assertSessionHasErrors('units');
        $this->post(route('medicines.store'), $two)->assertSessionHasErrors('units');
        $this->assertSame(0, Medicine::count());
        $this->assertSame(0, MedicineUnit::count());
    }

    public function test_a_medicine_can_be_updated_and_deleted(): void
    {
        $this->actingAsAdmin();
        $this->post(route('medicines.store'), $this->input());
        $medicine = Medicine::sole();
        $units = $medicine->units->where('unit_name', '!=', 'Box')->values()->map->only(['id', 'unit_name', 'conversion_factor'])->all();

        $this->put(route('medicines.update', $medicine), $this->input(['brand_name' => 'Napa Extra', 'units' => $units, 'default_sale_unit' => 0, 'default_purchase_unit' => 1]))->assertSessionHasNoErrors();

        $this->assertSame('Napa Extra', $medicine->fresh()->brand_name);
        $this->assertSame(['Strip', 'Piece'], $medicine->units()->pluck('unit_name')->all());
        $this->assertSame(['brand_name' => 'Napa'], AuditLog::sole()->old_values);

        $this->delete(route('medicines.destroy', $medicine));
        $this->assertSoftDeleted($medicine);
    }

    public function test_search_finds_brand_generic_and_barcode(): void
    {
        $this->actingAsAdmin();
        $napa = Medicine::factory()->create(['brand_name' => 'Napa', 'generic_name' => 'Paracetamol', 'barcode' => '890123']);
        Medicine::factory()->create(['brand_name' => '100% Pure']);

        foreach (['nap', 'paraceta', '890123'] as $term) {
            $this->getJson(route('medicines.search', ['q' => $term]))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $napa->id);
        }

        $this->getJson(route('medicines.search', ['q' => '%']))->assertJsonCount(1, 'data');
        $this->getJson(route('medicines.search'))->assertUnprocessable();
    }

    public function test_alternatives_share_generic_and_strength(): void
    {
        $this->actingAsAdmin();
        $napa = Medicine::factory()->create(['brand_name' => 'Napa', 'generic_name' => 'Paracetamol']);
        $ace = Medicine::factory()->create(['brand_name' => 'Ace', 'generic_name' => 'Paracetamol']);
        Medicine::factory()->create(['brand_name' => 'Ace Kid', 'generic_name' => 'Paracetamol', 'strength' => '120mg']);
        Medicine::factory()->create(['brand_name' => 'Old', 'generic_name' => 'Paracetamol', 'is_active' => false]);

        $this->getJson(route('medicines.alternatives', $napa))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ace->id);
    }

    public function test_bulk_import_adds_valid_rows_and_reports_invalid_ones(): void
    {
        $this->actingAsAdmin();
        $csv = <<<'CSV'
            brand_name,generic_name,strength,dosage_form,barcode,manufacturer,category,rack,units,reorder_level_base
            Napa,Paracetamol,500mg,TABLET,111,Beximco,Painkiller,A-01,Piece:1|Strip:10|Box:100,50
            Seclo,Omeprazole,20mg,capsule,,Square,Gastric,,Piece:1|Strip:10,
            Napa,Paracetamol,500mg,TABLET,,Beximco,Painkiller,,Piece:1,
            NoBase,Generic,5mg,TABLET,,Square,Gastric,,Strip:10,
            BadForm,Generic,5mg,PILL,,Square,Gastric,,Piece:1,
            ,Generic,5mg,TABLET,,Square,Gastric,,,
            SameBarcode,Generic,5mg,TABLET,111,Square,Gastric,,Piece:1,
            CSV;

        $this->post(route('medicines.import.store'), ['file' => UploadedFile::fake()->createWithContent('list.csv', $csv)])
            ->assertOk()->assertSee('2 medicines added. 5 rows rejected.')->assertSee('This medicine already exists.');

        $this->assertSame(['Napa', 'Seclo'], Medicine::orderBy('id')->pluck('brand_name')->all());
        $this->assertSame(5, MedicineUnit::count());
        $this->assertSame(2, Manufacturer::count());
        $this->assertSame(50, Medicine::firstWhere('brand_name', 'Napa')->reorder_level_base);
    }

    public function test_a_file_without_the_right_columns_or_type_is_rejected(): void
    {
        $this->actingAsAdmin();

        $this->post(route('medicines.import.store'), ['file' => UploadedFile::fake()->createWithContent('a.csv', "name,price\nNapa,5")])->assertOk()->assertSee('Missing columns');
        $this->post(route('medicines.import.store'), ['file' => UploadedFile::fake()->createWithContent('a.php', '<?php')])->assertSessionHasErrors('file');
        $this->assertSame(0, Medicine::count());
    }

    public function test_an_excel_export_can_be_imported_again(): void
    {
        $this->actingAsAdmin();
        $this->post(route('medicines.store'), $this->input(['brand_name' => '=1+1']));

        $xlsx = $this->get(route('medicines.export', ['format' => 'xlsx']))->assertOk()->streamedContent();
        MedicineUnit::query()->delete();
        Medicine::query()->forceDelete();
        $this->assertStringStartsWith('PK', $xlsx);
        $this->assertSame(0, Medicine::count());

        $this->post(route('medicines.import.store'), ['file' => UploadedFile::fake()->createWithContent('a.xlsx', $xlsx)])->assertSee('1 medicines added. 0 rows rejected.');
        $this->assertSame('=1+1', Medicine::sole()->brand_name);
        $this->assertStringContainsString("'=1+1", $this->get(route('medicines.export', ['format' => 'csv']))->streamedContent());
        $this->get(route('medicines.import.template'))->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'brand_name' => 'Napa', 'generic_name' => 'Paracetamol', 'strength' => '500mg', 'dosage_form' => 'TABLET',
            'manufacturer_id' => Manufacturer::firstOrCreate(['name' => 'Beximco'])->id,
            'category_id' => MedicineCategory::firstOrCreate(['name' => 'Painkiller'])->id,
            'rack_id' => Rack::firstOrCreate(['code' => 'A-01'])->id,
            'reorder_level_base' => 20, 'is_controlled_drug' => '0', 'is_active' => '1',
            'units' => [
                ['unit_name' => 'Box', 'conversion_factor' => 100],
                ['unit_name' => 'Strip', 'conversion_factor' => 10],
                ['unit_name' => 'Piece', 'conversion_factor' => 1],
            ],
            'default_sale_unit' => 1, 'default_purchase_unit' => 0,
            ...$overrides,
        ];
    }
}
