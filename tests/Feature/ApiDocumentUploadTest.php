<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiDocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_lab_can_upload_a_pdf_for_a_linked_patient_and_download_it_by_qr_url(): void
    {
        [$user, $laboratorio, $persona] = $this->createLabAndPatient();
        $laboratorio->personas()->attach($persona);
        Sanctum::actingAs($user);

        $code = Str::random(21);
        $response = $this->postJson('/api/subir-documento', [
            'file' => 'data:application/pdf;base64,'.base64_encode("%PDF-1.4\nfixture"),
            'persona_id' => $persona->id,
            'url_code' => $code,
            'url_simbol' => "http://localhost/documentos/{$code}",
        ]);

        $response->assertCreated();
        $filename = $response->json('data.nombreArchivo');
        Storage::disk('local')->assertExists($filename);

        $this->app['auth']->forgetGuards();
        $download = $this->get("/documentos/{$code}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');
        $this->assertStringContainsString('attachment', $download->headers->get('content-disposition'));
    }

    public function test_lab_can_upload_for_an_unlinked_patient_and_links_them(): void
    {
        [$user, $laboratorio, $persona] = $this->createLabAndPatient();
        Sanctum::actingAs($user);

        $code = Str::random(21);
        $this->postJson('/api/subir-documento', [
            'file' => 'data:application/pdf;base64,'.base64_encode("%PDF-1.4\nfixture"),
            'persona_id' => $persona->id,
            'url_code' => $code,
            'url_simbol' => "http://localhost/documentos/{$code}",
        ])->assertCreated();

        $this->assertDatabaseHas('laboratorio_persona', [
            'laboratorio_id' => $laboratorio->id,
            'persona_id' => $persona->id,
        ]);
    }

    public function test_upload_rejects_non_pdf_content(): void
    {
        [$user, $laboratorio, $persona] = $this->createLabAndPatient();
        $laboratorio->personas()->attach($persona);
        Sanctum::actingAs($user);

        $code = Str::random(21);
        $this->postJson('/api/subir-documento', [
            'file' => 'data:application/pdf;base64,'.base64_encode('<script>alert(1)</script>'),
            'persona_id' => $persona->id,
            'url_code' => $code,
            'url_simbol' => "http://localhost/documentos/{$code}",
        ])->assertUnprocessable();
    }

    public function test_existing_patient_can_be_linked_to_a_second_lab(): void
    {
        [, $firstLab, $persona] = $this->createLabAndPatient();
        $firstLab->personas()->attach($persona);

        $secondUser = User::factory()->create();
        $secondLab = $secondUser->laboratorio()->create([
            'rif' => 'J-98765432-1',
            'nombre' => 'Segundo laboratorio',
        ]);
        Sanctum::actingAs($secondUser);

        $this->postJson('/api/registrar-perfil', [
            'nacionalidad' => $persona->nacionalidad,
            'cedula' => $persona->cedula,
            'nombres' => $persona->nombres,
            'apellidos' => $persona->apellidos,
            'sexo' => $persona->sexo,
            'codigo_internacional' => '058',
            'codigo_operador' => '412',
            'nrotelefono' => '1234567',
            'whatsapp' => false,
        ])->assertCreated();

        $this->assertDatabaseHas('laboratorio_persona', [
            'laboratorio_id' => $secondLab->id,
            'persona_id' => $persona->id,
        ]);
        $this->assertDatabaseHas('laboratorio_persona', [
            'laboratorio_id' => $firstLab->id,
            'persona_id' => $persona->id,
        ]);
    }

    private function createLabAndPatient(): array
    {
        $user = User::factory()->create();
        $laboratorio = $user->laboratorio()->create([
            'rif' => 'J-12345678-9',
            'nombre' => 'Laboratorio de prueba',
        ]);
        $persona = Persona::create([
            'nacionalidad' => 'V',
            'cedula' => 'V12345678',
            'nombres' => 'Paciente',
            'apellidos' => 'Prueba',
            'sexo' => 'Femenino',
        ]);

        return [$user, $laboratorio, $persona];
    }
}
