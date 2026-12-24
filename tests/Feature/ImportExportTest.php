<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Services\Register;
use App\Services\RegisterImport;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->installDemo();
    }

    /** A sheet the way people keep it: a title row above the headers, Greek "not needed" texts, several values per cell. */
    private function file(): UploadedFile
    {
        app(Settings::class)->set('import', [
            'columns' => ['number' => 'Α/Α', 'name' => 'Ονοματεπώνυμο', 'department' => 'Τμήμα', 'username' => 'Domain Username', 'card' => 'Κάρτα', 'doors' => 'Χώροι', 'started_on' => 'Καταχώρηση', 'left_on' => 'Αποχώρηση'],
            'lists' => ['Groups' => 'domain_groups'],
            'flags' => ['VPN Access' => ['category' => 'vpn', 'item' => 'VPN']],
        ]);
        app(Settings::class)->flush();
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([
            ['ΠΛΗΡΟΦΟΡΙΕΣ ΧΡΗΣΤΗ'],
            ['Α/Α', 'Ονοματεπώνυμο', 'Τμήμα', 'Domain Username', 'VPN Access', 'Groups', 'Κάρτα', 'Χώροι', 'Καταχώρηση', 'Αποχώρηση'],
            ['-', 'Backup account', '-', 'backup@helios-foods.example', 'Όχι', 'Domain Admins', '', 'Δ/Α (Δεν Απαιτείται)', '10/11/2026', ''],
            ['1', 'Νέο Πρόσωπο', 'Παραγωγή', '', 'Ναι', 'Domain Users, Night shift', '0001234', 'SERVERROOM, Offices, New Gate', '10/11/2026', ''],
            ['2', '', 'Παραγωγή', '', 'Όχι', '', '', '', '', ''],
        ], null, 'A1', true);
        $book->getActiveSheet()->setCellValueExplicit('G4', '0001234', 's');
        $path = tempnam(sys_get_temp_dir(), 'imp');
        (new Xlsx($book))->save($path);

        return new UploadedFile($path, 'register.xlsx', null, null, true);
    }

    public function test_preview_changes_nothing_and_apply_fills_the_register(): void
    {
        $admin = $this->person('admin');
        $before = Person::count();
        $response = $this->actingAs($admin)->post('/admin/import', ['file' => $this->file()])->assertOk();
        $report = $response->viewData('report');
        $this->assertSame(2, $report['people_new']);
        $this->assertSame([5], $report['skipped']);
        $this->assertSame(['New Gate'], $report['doors']);
        $this->assertSame($before, Person::count());

        $this->actingAs($admin)->post('/admin/import/apply', ['token' => $response->viewData('token')])->assertRedirect();
        $new = Person::where('name', 'ΝΕΟ ΠΡΟΣΩΠΟ')->firstOrFail();
        $this->assertSame('0001234', $new->card_number);
        $this->assertSame('2026-11-10', $new->started_on->toDateString());
        $this->assertSame($this->department('production')->id, $new->department_id);
        $held = app(Register::class)->held($new);
        foreach ([$this->item('VPN'), $this->item('Domain Users'), $this->item('Night shift'), $this->door('Server room'), $this->group('Offices'), $this->door('New Gate')] as $key) {
            $this->assertContains($key, $held);
        }
        $this->assertSame('service', Person::where('name', 'BACKUP ACCOUNT')->value('kind'));

        // A second run finds nothing to add.
        $again = app(RegisterImport::class)->preview($this->file()->getRealPath(), $admin);
        $this->assertSame(0, $again['grants']);
        $this->assertSame(0, $again['people_new']);
    }

    public function test_real_excel_dates_and_the_word_revoked(): void
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->fromArray([['Name', 'Card number', 'Doors', 'Registered', 'Left'], ['Gone Person', 'Revoked', 'Revoked', '1/2/2026', '']], null, 'A1', true);
        // A date cell the way Excel stores it, displayed month first.
        $sheet->setCellValue('E2', Date::PHPToExcel(new \DateTime('2026-12-04')));
        $sheet->getStyle('E2')->getNumberFormat()->setFormatCode('mm-dd-yy');
        $path = tempnam(sys_get_temp_dir(), 'imp');
        (new Xlsx($book))->save($path);

        app(RegisterImport::class)->apply($path, $this->person('admin'));

        $person = Person::where('name', 'GONE PERSON')->firstOrFail();
        $this->assertSame('2026-02-01', $person->started_on->toDateString());
        $this->assertSame('2026-12-04', $person->left_on->toDateString());
        $this->assertNull($person->card_number);
        $this->assertSame(0, $person->grants()->count());
    }

    public function test_the_excel_export_opens_and_does_not_run_formulas(): void
    {
        $this->worker(['name' => '=HYPERLINK("http://x")']);
        $response = $this->actingAs($this->person('auditor'))->get('/register/export.xlsx')->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'exp');
        file_put_contents($path, $response->streamedContent());
        $book = IOFactory::load($path);

        $this->assertSame(3, $book->getSheetCount());
        foreach ($book->getSheet(0)->toArray(null, false) as $row) {
            $this->assertStringStartsNotWith('=', (string) $row[1]);
        }
        $this->actingAs($this->person('operator'))->get('/register/export.xlsx')->assertForbidden();
    }
}
