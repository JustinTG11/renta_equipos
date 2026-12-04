<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** RF-42: fotos de los equipos. */
class ImagenEquipoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_el_admin_sube_y_reemplaza_la_foto_por_la_api(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $equipo = Equipo::factory()->create();

        $primera = $this->postJson("/api/equipos/{$equipo->id}/imagen", ['imagen' => $this->foto()])
            ->assertOk()->json('data');
        $this->assertStringContainsString('/storage/equipos/', $primera['imagen_url']);
        $rutaAnterior = $equipo->fresh()->imagen;
        Storage::disk('public')->assertExists($rutaAnterior);

        // Reemplazar borra la foto anterior para no dejar archivos huérfanos
        $this->travel(1)->seconds();
        $this->postJson("/api/equipos/{$equipo->id}/imagen", ['imagen' => $this->foto('otra.png')])->assertOk();
        Storage::disk('public')->assertMissing($rutaAnterior);
        Storage::disk('public')->assertExists($equipo->fresh()->imagen);

        // Quitar la foto
        $this->deleteJson("/api/equipos/{$equipo->id}/imagen")->assertOk()->assertJsonPath('data.imagen_url', null);
        $this->assertCount(0, Storage::disk('public')->allFiles('equipos'));
    }

    public function test_solo_acepta_imagenes_y_solo_el_admin_puede_subirlas(): void
    {
        $equipo = Equipo::factory()->create();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/equipos/{$equipo->id}/imagen", ['imagen' => $this->foto()])->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson("/api/equipos/{$equipo->id}/imagen", [
            'imagen' => UploadedFile::fake()->createWithContent('virus.php', '<?php echo 1;'),
        ])->assertUnprocessable()->assertJsonValidationErrors('imagen');
    }

    public function test_el_admin_sube_la_foto_desde_la_web_y_el_catalogo_la_muestra(): void
    {
        $equipo = Equipo::factory()->create(['nombre' => 'Cámara de prueba']);

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/equipos/{$equipo->id}/imagen", ['imagen' => $this->foto()])
            ->assertSessionHas('ok');

        $this->get('/catalogo')->assertOk()->assertSee($equipo->fresh()->imagenUrl());
    }

    public function test_el_comando_carga_fotos_por_numero_de_serie(): void
    {
        $equipo = Equipo::factory()->create(['numero_serie' => 'RE-7777']);
        $carpeta = storage_path('framework/testing/fotos-'.uniqid());
        File::ensureDirectoryExists($carpeta);
        File::put("{$carpeta}/RE-7777.png", $this->png());
        File::put("{$carpeta}/RE-0000.png", $this->png());   // no existe ese equipo
        File::put("{$carpeta}/notas.txt", 'se ignora');

        $this->artisan('equipos:cargar-fotos', ['carpeta' => $carpeta])
            ->expectsOutputToContain('1 foto(s) cargada(s)')
            ->assertSuccessful();

        Storage::disk('public')->assertExists($equipo->fresh()->imagen);
        File::deleteDirectory($carpeta);
    }

    /** PNG real de 1×1 píxel (no necesita la extensión GD). */
    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
    }

    private function foto(string $nombre = 'foto.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nombre, $this->png());
    }
}
