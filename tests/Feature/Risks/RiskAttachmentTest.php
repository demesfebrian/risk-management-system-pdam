<?php

declare(strict_types=1);

use App\Domain\Attachments\Actions\StoreAttachmentAction;
use App\Domain\Attachments\Models\Attachment;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\MasterData\Models\OrgUnit;
use App\Domain\Risks\Actions\DeleteRiskAction;
use App\Domain\Risks\Enums\RiskStatus;
use App\Domain\Risks\Models\Risk;
use App\Domain\Users\Enums\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    Storage::fake('attachments');

    $this->unit = OrgUnit::factory()->create(['code' => 'DST']);
    $this->officer = userWithRole(Role::RiskOfficer);
    $this->officer->orgUnits()->attach($this->unit);
    $this->risk = Risk::factory()->create(['org_unit_id' => $this->unit->id, 'created_by' => $this->officer->id]);
});

function uploadTo(object $test, UploadedFile $file): \Illuminate\Testing\TestResponse
{
    return $test->actingAs($test->officer)
        ->from(route('risks.show', $test->risk))
        ->post(route('attachments.store', ['type' => 'risk', 'id' => $test->risk->id]), ['file' => $file]);
}

function fakePdf(string $name, int $kilobytes = 10): UploadedFile
{
    $header = "%PDF-1.4\n";

    return UploadedFile::fake()->createWithContent($name, $header.str_repeat('0', $kilobytes * 1024 - strlen($header)));
}

function fakeDocx(string $name): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'rms');
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"/>');
    $zip->close();

    $content = (string) file_get_contents($path);
    @unlink($path);

    return UploadedFile::fake()->createWithContent($name, $content);
}

function fakeXlsx(string $name): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'rms').'.xlsx';
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getActiveSheet()->setCellValue('A1', 'NRW');
    (new Xlsx($spreadsheet))->save($path);

    $content = (string) file_get_contents($path);
    @unlink($path);

    return UploadedFile::fake()->createWithContent($name, $content);
}

it('stores an allowed file outside public with its metadata and hash (FR-RR-06)', function () {
    $file = fakePdf('Laporan Survei Jaringan.pdf', 300);

    uploadTo($this, $file)->assertSessionHasNoErrors()->assertRedirect(route('risks.show', $this->risk));

    $attachment = Attachment::sole();
    expect($attachment->attachable_type)->toBe('risk')
        ->and($attachment->attachable_id)->toBe($this->risk->id)
        ->and($attachment->original_name)->toBe('Laporan Survei Jaringan.pdf')
        ->and($attachment->disk)->toBe('attachments')
        ->and($attachment->uploaded_by)->toBe($this->officer->id)
        ->and($attachment->size)->toBe(300 * 1024)
        ->and($attachment->sha256)->toHaveLength(64)
        ->and($attachment->path)->toStartWith('risk/'.$this->risk->id.'/')
        ->and($attachment->path)->not->toContain('Laporan');

    Storage::disk('attachments')->assertExists($attachment->path);
    expect(config('filesystems.disks.attachments.root'))->not->toStartWith(public_path());
});

it('accepts each allowed type by its content', function (Closure $make, string $mime) {
    uploadTo($this, $make())->assertSessionHasNoErrors();

    expect(Attachment::sole()->mime_type)->toBe($mime);
})->with([
    'pdf' => [fn () => fakePdf('bukti.pdf'), 'application/pdf'],
    'docx' => [fn () => fakeDocx('notulen.docx'), 'application/zip'],
    'xlsx' => [fn () => fakeXlsx('data.xlsx'), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    'jpg' => [fn () => UploadedFile::fake()->image('foto.jpg'), 'image/jpeg'],
    'png' => [fn () => UploadedFile::fake()->image('peta.png'), 'image/png'],
]);

it('rejects disallowed types and files over 10 MB', function (UploadedFile $file, string $message) {
    uploadTo($this, $file)->assertSessionHasErrors(['file' => $message]);

    expect(Attachment::count())->toBe(0);
})->with([
    'executable' => fn () => [UploadedFile::fake()->create('alat.exe', 10, 'application/x-msdownload'), __('risks.attachments.invalid_type')],
    'old office format' => fn () => [UploadedFile::fake()->create('lama.doc', 10, 'application/msword'), __('risks.attachments.invalid_type')],
    'over 10 MB' => fn () => [fakePdf('besar.pdf', 10241), __('risks.attachments.too_large')],
]);

it('rejects content that does not match the extension', function (UploadedFile $file) {
    uploadTo($this, $file)->assertSessionHasErrors('file');

    expect(Attachment::count())->toBe(0);
    expect(Storage::disk('attachments')->allFiles())->toBe([]);
})->with([
    'script named as pdf' => fn () => UploadedFile::fake()->createWithContent('bukti.pdf', "<?php echo 'x';\n"),
    'pdf named as png' => fn () => fakePdf('foto.png'),
    'empty file' => fn () => UploadedFile::fake()->create('kosong.pdf', 0),
]);

it('caps the number of attachments per risk', function () {
    config(['rms.attachments.max_per_record' => 2]);
    uploadTo($this, fakePdf('a.pdf', 10));
    uploadTo($this, fakePdf('b.pdf', 10));

    uploadTo($this, fakePdf('c.pdf', 10))->assertSessionHasErrors(['file' => __('risks.attachments.limit', ['max' => 2])]);
    expect(Attachment::count())->toBe(2);
});

it('only lets the maker add or delete attachments while the risk is a draft (BR-04)', function () {
    $attachment = app(StoreAttachmentAction::class)->execute($this->risk, fakePdf('a.pdf', 10), $this->officer);
    $this->risk->forceFill(['status' => RiskStatus::Submitted])->save();

    uploadTo($this, fakePdf('b.pdf', 10))->assertForbidden();

    $this->actingAs($this->officer)->delete(route('attachments.destroy', $attachment))->assertForbidden();

    $owner = userWithRole(Role::RiskOwner);
    $owner->orgUnits()->attach($this->unit);
    expect($owner->can('delete', $attachment->fresh()))->toBeFalse();
});

it('deletes an attachment and its file', function () {
    $attachment = app(StoreAttachmentAction::class)->execute($this->risk, fakePdf('a.pdf', 10), $this->officer);

    $this->actingAs($this->officer)->delete(route('attachments.destroy', $attachment))
        ->assertSessionHas('status');

    expect(Attachment::count())->toBe(0)
        ->and(AuditLog::where('auditable_type', 'attachment')->where('event', AuditEvent::Deleted)->exists())->toBeTrue();
    Storage::disk('attachments')->assertMissing($attachment->path);
});

it('downloads only for users who can view the risk (FR-UM-06)', function () {
    $attachment = app(StoreAttachmentAction::class)->execute($this->risk, fakePdf('bukti.pdf', 10), $this->officer);

    $this->actingAs($this->officer)->get(route('attachments.download', $attachment))
        ->assertOk()
        ->assertDownload('bukti.pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs(userWithRole(Role::Spi))->get(route('attachments.download', $attachment))->assertOk();

    $outsider = userWithRole(Role::RiskOfficer);
    $outsider->orgUnits()->attach(OrgUnit::factory()->create());
    $this->actingAs($outsider)->get(route('attachments.download', $attachment))->assertForbidden();
    $this->actingAs(userWithRole(Role::SuperAdmin))->get(route('attachments.download', $attachment))->assertForbidden();
});

it('removes attachments when a draft risk is deleted', function () {
    $attachment = app(StoreAttachmentAction::class)->execute($this->risk, fakePdf('a.pdf', 10), $this->officer);

    app(DeleteRiskAction::class)->execute($this->risk);

    expect(Attachment::count())->toBe(0);
    Storage::disk('attachments')->assertMissing($attachment->path);
});

it('strips path separators and control characters from the original name', function () {
    $attachment = app(StoreAttachmentAction::class)->execute(
        $this->risk,
        fakePdf("..\\..\\rahasia\x07.pdf"),
        $this->officer,
    );

    expect($attachment->original_name)->not->toContain('\\')
        ->and($attachment->original_name)->not->toContain("\x07");
});
