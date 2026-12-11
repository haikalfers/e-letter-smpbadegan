<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Services\LetterRenderService;
use App\Services\RequestWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LetterLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $admin;

    private LetterType $type;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->student = User::factory()->create();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->type = LetterType::create(['name' => 'Keterangan aktif', 'slug' => 'aktif', 'code' => 'SA', 'target_role' => 'siswa', 'is_active' => true,
            'template' => "Nomor {{nomor_surat}}\n{{nama}} · {{keperluan}} · {{tanggal_surat}}",
            'fields_schema' => [['key' => 'keperluan', 'type' => 'select', 'label' => 'Keperluan', 'options' => ['Beasiswa', 'Lomba'], 'required' => true],
                ['key' => 'bukti', 'type' => 'file', 'label' => 'Bukti', 'required' => true]]]);
    }

    private function submit(): LetterRequest
    {
        $this->actingAs($this->student)->post(route('requests.store'), ['letter_type_id' => $this->type->id,
            'data' => ['keperluan' => 'Beasiswa'], 'uploads' => ['bukti' => UploadedFile::fake()->image('bukti.jpg')]])->assertSessionHasNoErrors();

        return LetterRequest::latest('id')->firstOrFail();
    }

    public function test_letterhead_versions_are_resized_retained_and_resolved_for_output(): void
    {
        $letter = $this->submit();
        $settings = ['school_name' => 'Sekolah', 'school_code' => 'SMP', 'number_format' => '{urut}/{tahun}'];
        $this->actingAs($this->admin)->put(route('settings.update'), $settings + [
            'letterhead' => UploadedFile::fake()->image('kop.png', 2000, 400),
        ])->assertSessionHasNoErrors();
        $path = app(LetterRenderService::class)->settings()['letterhead_path'];
        $bytes = Storage::disk('local')->get($path);
        [$width, $height, $format] = getimagesizefromstring($bytes);
        $this->assertSame([1400, 280, IMAGETYPE_JPEG], [$width, $height, $format]);
        $this->get(route('letters.preview', $letter))->assertSee('data:image/jpeg;base64,', false);
        $this->post(route('letters.issue', $letter), ['confirmed'=>1])->assertSessionHasNoErrors();
        $snapshot = $letter->refresh()->rendered_content;
        $this->assertStringContainsString($path, $snapshot);
        $this->assertStringNotContainsString('base64,', $snapshot);
        $this->put(route('settings.update'), $settings + ['letterhead' => UploadedFile::fake()->image('baru.jpg')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists($path);
        $this->post(route('letters.reissue', $letter))->assertSessionHasNoErrors();
        $legacy = str_replace('letterhead:'.$path, 'data:image/jpeg;base64,'.base64_encode($bytes), $snapshot);
        LetterRequest::whereKey($letter->id)->update(['rendered_content' => $legacy]);
        $this->post(route('letters.reissue', $letter))->assertRedirect();
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($letter->fresh()->pdf_path));
    }

    public function test_dynamic_validation_role_scope_and_attachment_access(): void
    {
        $this->actingAs($this->student)->post(route('requests.store'), ['letter_type_id' => $this->type->id, 'data' => ['keperluan' => 'Lain']])
            ->assertSessionHasErrors(['data.keperluan', 'uploads.bukti']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $this->actingAs($teacher)->post(route('requests.store'), ['letter_type_id' => $this->type->id])->assertForbidden();
        $letter = $this->submit();
        $file = $letter->attachments()->firstOrFail();
        $this->get(route('attachments.show', $file))->assertDownload('bukti.jpg');
        $this->get(route('letters.download', $letter))->assertForbidden();
        $this->actingAs($teacher)->get(route('requests.show', $letter))->assertForbidden();
        $this->get(route('attachments.show', $file))->assertForbidden();
        $this->get(route('requests.index'))->assertOk()->assertDontSee($letter->ticket_code);
        $this->actingAs($this->admin)->get(route('attachments.show', $file))->assertDownload();
    }

    public function test_outgoing_and_issued_letters_share_numbers_and_skip_manual_reservations(): void
    {
        $letter = $this->submit();
        $this->travelTo(Carbon::parse('2026-12-11'));
        $this->actingAs($this->admin);
        $data = ['letter_date'=>'2026-12-11','subject'=>'Agenda','destination'=>'Sekolah'];
        $this->post(route('outgoing.store'), $data + ['automatic_number'=>1,'classification_code'=>'SA'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('outgoing_letters',['letter_number'=>'SA/001//XII/2026']);
        $this->post(route('outgoing.store'), $data + ['letter_number'=>'SA/002//XII/2026'])->assertSessionHasNoErrors();
        $this->post(route('letters.issue',$letter),['confirmed'=>1])->assertSessionHasNoErrors();
        $this->assertSame('SA/003//XII/2026', $letter->fresh()->letter_number);
        $this->post(route('outgoing.store'), $data + ['letter_number'=>$letter->fresh()->letter_number])->assertSessionHasErrors('letter_number');
    }

    public function test_report_csv_has_a_utf8_bom_and_semicolon_separated_rows(): void
    {
        $this->submit();
        $this->type->update(['name'=>"Surat; Kelas \u{00C9}"]);
        $response = $this->actingAs($this->admin)->get(route('reports.csv'))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lines = explode("\n", trim(substr($csv, 3)));
        $this->assertSame(['Tanggal','Jenis surat','Status','Jumlah'], str_getcsv($lines[0], ';', '"', ''));
        $this->assertSame([now()->toDateString(),$this->type->name,'diajukan','1'], str_getcsv($lines[1], ';', '"', ''));
    }

    public function test_revisions_transitions_and_terminal_states(): void
    {
        $letter = $this->submit();
        $this->actingAs($this->admin)->post(route('requests.process', $letter), ['status' => 'perlu_revisi'])->assertSessionHasErrors('note');
        $this->post(route('requests.process', $letter), ['status' => 'perlu_revisi', 'note' => 'Periksa tujuan'])->assertSessionHasNoErrors();
        $this->actingAs($this->student)->get(route('requests.edit', $letter))->assertOk();
        $this->put(route('requests.update', $letter), ['data' => ['keperluan' => 'Lomba']])->assertSessionHasNoErrors();
        $this->assertEquals('Lomba', $letter->fresh()->form_data['keperluan']);
        $this->post(route('requests.cancel', $letter))->assertSessionHasNoErrors();
        $this->assertEquals(4, $letter->logs()->count());
        $this->expectException(ValidationException::class);
        app(RequestWorkflowService::class)->transition($letter, RequestStatus::Diproses, $this->admin);
    }

    public function test_issue_sequences_reset_yearly_and_reissue_preserves_snapshot(): void
    {
        foreach ([['2026-12-11', 1], ['2026-12-12', 2], ['2027-01-01', 1]] as [$date,$sequence]) {
            $this->travelTo(Carbon::parse($date));
            $letter = $this->submit();
            $this->assertNull($letter->letter_number);
            $this->actingAs($this->admin)->get(route('letters.preview', $letter))->assertOk()->assertSee('Nomor saat terbit');
            $this->post(route('letters.issue', $letter), ['confirmed' => 1])->assertSessionHasNoErrors();
            $letter->refresh();
            $this->assertEquals($sequence, $letter->letter_sequence);
            $this->assertEquals(RequestStatus::Selesai, $letter->status);
            $this->assertStringContainsString(substr($date, 0, 4), $letter->letter_number);
            $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($letter->pdf_path));
            $this->post(route('letters.issue', $letter), ['confirmed' => 1])->assertSessionHasErrors('status');
        }
        $this->assertEquals(3, LetterRequest::distinct()->count('letter_number'));
        $this->type->update(['template' => 'Isi baru']);
        $this->post(route('letters.reissue', $letter))->assertRedirect();
        $updated = $letter->fresh();
        $this->assertEquals($letter->rendered_content, $updated->rendered_content);
        $this->assertEquals($letter->letter_number, $updated->letter_number);
        Storage::disk('local')->assertMissing($letter->pdf_path);
        $this->actingAs($this->student)->get(route('letters.download', $updated))->assertDownload();
        $this->assertDatabaseHas('activity_logs', ['action' => 'letter.reissued', 'subject_id' => $letter->id]);
    }

    public function test_preview_formats_submitted_dates_and_only_interprets_template_tags(): void
    {
        $letter = $this->submit();
        $letter->update(['submitted_fields'=>[['key'=>'day','type'=>'date'], ['key'=>'text','type'=>'text']],
            'form_data'=>['day'=>'2026-12-11','text'=>'<script>x</script><b>v</b>[i]v[/i]']]);
        $this->type->update(['template'=>'[tengah][b]{{day}}[/b][/tengah][i]i[/i][u]u[/u]<script>a</script><b>b</b>{{text}}']);
        $this->actingAs($this->admin)->get(route('letters.preview',$letter))->assertOk()
            ->assertSee('<div style="text-align:center"><b>11 Desember 2026</b></div><i>i</i><u>u</u>', false)
            ->assertSee('&lt;script&gt;a&lt;/script&gt;&lt;b&gt;b&lt;/b&gt;', false)
            ->assertSee('&lt;script&gt;x&lt;/script&gt;&lt;b&gt;v&lt;/b&gt;[i]v[/i]', false);
        $this->get(route('types.edit',$this->type))->assertSee('{{tanggal_surat}}')->assertSee('[tengah]');
    }

    public function test_template_values_are_escaped_and_unknown_keys_logged(): void
    {
        Log::shouldReceive('notice')->once()->with('Unknown letter placeholder', ['key' => 'missing']);
        $html = app(LetterRenderService::class)->body('{{nama}} {{missing}}',['nama' => '<b>Rani</b>']);
        $this->assertEquals('&lt;b&gt;Rani&lt;/b&gt; ',$html);
    }
}
