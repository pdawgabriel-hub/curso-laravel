<?php

namespace Tests\Feature;

use App\Models\Obra;
use App\Models\ParteTrabajo;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** 7.10: Gates. PHP-CRUD-API solo para el administrador, y cada uno modifica sus partes. */
class RA7_10_GatesTest extends FeatureTestCase
{
    public function test_el_administrador_se_identifica_por_su_correo()
    {
        $admin = User::factory()->create(['email' => config('app.admin.email')]);
        $jefe = User::factory()->create(['rol' => 'jefe']);

        $this->assertTrue($admin->esAdmin());
        $this->assertFalse($jefe->esAdmin());
    }

    public function test_php_crud_api_solo_para_el_administrador()
    {
        $this->assertTrue(Gate::has('usar-crud-api'), 'Falta el Gate usar-crud-api');
        $this->assertTrue(Gate::forUser(User::factory()->create(['email' => config('app.admin.email')]))->allows('usar-crud-api'));
        $this->assertFalse(Gate::forUser(User::factory()->create(['rol' => 'jefe']))->allows('usar-crud-api'));

        $this->actuarComo('jefe');
        $this->getJson('/api/records/clientes')->assertForbidden();
    }

    public function test_cada_uno_modifica_sus_partes()
    {
        $obra = Obra::factory()->create();
        $yo = $this->actuarComo('administrativa');
        $mio = ParteTrabajo::factory()->create(['obra_id' => $obra->id, 'user_id' => $yo->id]);
        $ajeno = ParteTrabajo::factory()->create(['obra_id' => $obra->id, 'user_id' => User::factory()->create()->id, 'descripcion' => 'Original']);

        $this->putJson("/api/v1/obras/{$obra->id}/partes-trabajo/{$mio->id}", ['descripcion' => 'Cambiada'])->assertOk();
        $this->putJson("/api/v1/obras/{$obra->id}/partes-trabajo/{$ajeno->id}", ['descripcion' => 'Cambiada'])->assertForbidden();
        $this->assertDatabaseHas('partes_trabajo', ['id' => $ajeno->id, 'descripcion' => 'Original']);
    }
}
