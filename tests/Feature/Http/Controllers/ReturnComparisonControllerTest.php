<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\ScanType;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class ReturnComparisonControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function upload(string $csv, ?string $column = null): TestResponse
    {
        return $this->post(route('compare.store'), [
            'platform' => 'daraz',
            'sheet' => UploadedFile::fake()->createWithContent('returns.csv', $csv),
            'id_column' => $column,
        ]);
    }

    private function returned(string $id): void
    {
        Scan::factory()->create(['qr_id' => $id, 'type' => ScanType::Return, 'return_condition' => 'good']);
    }

    public function test_lists_the_sheet_rows_that_were_never_returned(): void
    {
        $this->returned('DZ-1');

        $response = $this->upload("\xEF\xBB\xBFProduct,Tracking Number\nMug,dz-1\nPhone Case,DZ-2\nPhone Case,DZ-2\n");

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertViewHas('result', fn (array $result): bool => $result['total'] === 2
                && $result['matched'] === 1
                && $result['missing'] === [['Phone Case', 'DZ-2']])
            ->assertSee('Phone Case');
    }

    public function test_the_missing_rows_can_be_downloaded(): void
    {
        $location = $this->upload("Order ID;Product\nDZ-9;Lamp\n")->headers->get('Location');

        $content = $this->get($location.'/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('DZ-9,Lamp', $content);
    }

    public function test_the_column_can_be_named_by_its_heading(): void
    {
        $this->upload("Name,Code\nMug,X1\n", 'Barcode')->assertSessionHasErrors('id_column');
        $this->upload("Name,Code\nMug,X1\n", 'code')->assertSessionHasNoErrors();
    }

    private function zipped(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sheet');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function assertMissing(string $content, array $expected): void
    {
        $location = $this->upload($content)->assertSessionHasNoErrors()->headers->get('Location');

        $this->get($location)->assertViewHas('result', fn (array $result): bool => $result['missing'] === $expected);
    }

    public function test_reads_an_excel_workbook_with_a_title_row_and_a_long_number(): void
    {
        $this->returned('DZ-1');
        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row><c r="A1" t="inlineStr"><is><t>Return report</t></is></c></row>'
            .'<row><c r="A2" t="s"><v>0</v></c><c r="B2" t="inlineStr"><is><t>Product</t></is></c></row>'
            .'<row><c r="A3" t="inlineStr"><is><t>DZ-1</t></is></c><c r="B3" t="inlineStr"><is><t>Mug</t></is></c></row>'
            .'<row><c r="A4"><v>1.23456789012E+14</v></c><c r="B4" t="inlineStr"><is><t>Lamp</t></is></c></row>'
            .'</sheetData></worksheet>';

        $this->assertMissing($this->zipped([
            'xl/workbook.xml' => '<workbook/>',
            'xl/sharedStrings.xml' => '<sst><si><t>Tracking Number</t></si></sst>',
            'xl/worksheets/sheet1.xml' => $sheet,
        ]), [['123456789012000', 'Lamp']]);
    }

    public function test_reads_an_open_document_sheet(): void
    {
        $cell = fn (string $text): string => "<table:table-cell><text:p>{$text}</text:p></table:table-cell>";
        $content = '<office:document-content xmlns:office="o" xmlns:table="t" xmlns:text="x"><table:table>'
            .'<table:table-row>'.$cell('Tracking').$cell('Product').'</table:table-row>'
            .'<table:table-row>'.$cell('DZ-7').$cell('Fan').'<table:table-cell table:number-columns-repeated="16000"/></table:table-row>'
            .'</table:table></office:document-content>';

        $location = $this->upload($this->zipped(['content.xml' => $content]))->headers->get('Location');

        $this->get($location)->assertViewHas('result', fn (array $result): bool => $result['missing'][0][0] === 'DZ-7');
    }

    public function test_reads_an_html_table_and_tab_separated_text(): void
    {
        $this->assertMissing('<table><tr><th>Tracking</th><th>Product</th></tr><tr><td>DZ-3</td><td>Pen</td></tr></table>', [['DZ-3', 'Pen']]);
        $this->assertMissing("Tracking\tProduct\nDZ-4\tCup\n", [['DZ-4', 'Cup']]);
    }

    public function test_guesses_the_id_column_when_no_heading_is_known(): void
    {
        $this->assertMissing("Item,Ref\nMug,AB12345\n", [['Mug', 'AB12345']]);
    }

    public function test_explains_why_a_file_cannot_be_read(): void
    {
        foreach (["\xD0\xCF\x11\xE0old", '%PDF-1.7', "\x89PNG\0\0", "Tracking Number\n"] as $content) {
            $this->upload($content)->assertSessionHasErrors('sheet');
        }
    }

    public function test_an_expired_comparison_is_not_found(): void
    {
        $this->get(route('compare.show', 'gone'))->assertNotFound();
    }
}
