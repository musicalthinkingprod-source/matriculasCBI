<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FlujoMatriculaTest extends TestCase
{
    private function ingresar(string $doc, string $nac)
    {
        return $this->post('/ingresar', ['documento' => $doc, 'nacimiento' => $nac]);
    }

    public function test_pagina_de_ingreso_carga(): void
    {
        $this->get('/')->assertOk()->assertSee('Documento del estudiante');
    }

    public function test_datos_incorrectos_no_ingresan(): void
    {
        $this->ingresar('1012345678', '2000-01-01')->assertSessionHas('no_encontrado');
        $this->get('/matricula')->assertRedirect('/');
    }

    public function test_antiguo_con_cartera_queda_bloqueado(): void
    {
        $this->ingresar('1023456789', '2013-08-02')->assertRedirect('/no-habilitado');
        $this->get('/no-habilitado')->assertSee('cartera');
        $this->get('/matricula')->assertRedirect('/no-habilitado');
    }

    public function test_grado_once_no_renueva(): void
    {
        $this->ingresar('1034567890', '2009-11-21')->assertRedirect('/no-habilitado');
    }

    public function test_antiguo_ve_sus_datos_y_los_cambios_se_resaltan(): void
    {
        $this->ingresar('1012345678', '2015-03-14')->assertRedirect('/matricula');
        $this->get('/matricula')->assertOk()->assertSee('Quinto');
        $this->get('/matricula/estudiante')->assertOk()->assertSee('RODRÍGUEZ');

        $datos = app(\App\Services\FuenteDemo::class)->ficha('A-2201');
        $campos = array_keys(config('matriculas.pasos.estudiante.campos'));
        $envio = array_intersect_key($datos, array_flip($campos));
        $envio['BARRIO'] = 'usaquén';

        $this->post('/matricula/estudiante', $envio)->assertRedirect('/matricula/salud');
        $this->get('/matricula/estudiante')->assertSee('USAQUÉN')->assertSee('modificado');
        $this->get('/matricula/resumen')->assertSee('SANTA BÁRBARA');   // valor anterior tachado
    }

    private function documentosPara(string $doc, string $nac): array
    {
        $this->ingresar($doc, $nac);

        return app(\App\Services\Solicitud::class)->documentosRequeridos();
    }

    public function test_prejardin_no_pide_documentos_de_colegio_anterior(): void
    {
        $docs = $this->documentosPara('1101234567', '2023-09-10');

        $this->assertArrayNotHasKey('boletin', $docs);
        $this->assertArrayNotHasKey('paz_salvo_ant', $docs);
        $this->assertArrayNotHasKey('retiro_simat', $docs);
        $this->assertArrayNotHasKey('tarjeta_id', $docs);   // menor de 7 años
        $this->assertTrue($docs['vacunas']['req']);
        $this->get('/matricula/documentos')->assertDontSee('Paz y salvo del colegio anterior');
    }

    public function test_transicion_si_pide_documentos_de_colegio_anterior(): void
    {
        $docs = $this->documentosPara('1098765432', '2021-05-20');

        $this->assertTrue($docs['paz_salvo_ant']['req']);
        $this->assertArrayNotHasKey('tarjeta_id', $docs);
    }

    public function test_antiguo_mayor_de_7_ve_tarjeta_opcional_y_no_documentos_de_ingreso(): void
    {
        $docs = $this->documentosPara('1012345678', '2015-03-14');

        $this->assertFalse($docs['tarjeta_id']['req']);
        $this->assertArrayNotHasKey('registro_civil', $docs);
        $this->assertArrayNotHasKey('paz_salvo_ant', $docs);
    }

    public function test_tercer_acudiente_registrado_puede_firmar_el_pagare(): void
    {
        $this->ingresar('1098765432', '2021-05-20');

        $this->post('/matricula/acudiente', ['REGISTRA_ACUD' => 'SÍ'])
            ->assertSessionHasErrors(['ACUD', 'PARENTESCO_ACUD', 'CC_ACUD', 'CEL_ACUD']);
        $this->post('/matricula/acudiente', ['REGISTRA_ACUD' => 'SÍ', 'ACUD' => 'Rosa Díaz', 'PARENTESCO_ACUD' => 'ABUELA',
            'CC_ACUD' => '41222333', 'CEL_ACUD' => '3109998877'])->assertRedirect('/matricula/documentos');

        $this->post('/matricula/firmante', ['FIRMA_CONTRATO' => 'ACUDIENTE', 'FIRMA_VINCULACION' => 'EMPLEADO'])
            ->assertSessionHasNoErrors();

        $requeridos = app(\App\Services\Solicitud::class)->documentosRequeridos();
        $this->assertTrue($requeridos['firmante_cc']['req']);
        $this->assertTrue($requeridos['firmante_cert_laboral']['req']);
        $this->assertArrayNotHasKey('firmante_extractos', $requeridos);
        $this->get('/matricula/documentos')->assertSee('ROSA DÍAZ (acudiente)');

        // Si luego decide no registrarlo, hay que volver a elegir quién firma
        $this->post('/matricula/acudiente', ['REGISTRA_ACUD' => 'NO'])->assertSessionHasNoErrors();
        $this->assertSame('', app(\App\Services\Solicitud::class)->datos()['FIRMA_CONTRATO']);
    }

    public function test_sin_firmante_no_se_piden_documentos_economicos(): void
    {
        $docs = $this->documentosPara('1012345678', '2015-03-14');

        $this->assertEmpty(array_filter(array_keys($docs), fn ($k) => str_starts_with($k, 'firmante_')));
        $this->assertTrue($docs['cc_madre']['req']);   // la cédula de los padres se pide siempre
        $this->get('/matricula/documentos')->assertSee('Documentos de los padres');
        $this->get('/matricula/documentos')->assertSee('¿Quién firma el contrato y el pagaré?')->assertSee('Ver documentos');
    }

    public function test_antiguo_define_firmante_desde_documentos_y_ve_certificados(): void
    {
        $this->ingresar('1012345678', '2015-03-14');
        $this->get('/matricula/documentos')->assertSee('¿Quién firma el contrato y el pagaré?')->assertSee('LAURA GÓMEZ PÉREZ');

        $this->post('/matricula/firmante', ['FIRMA_CONTRATO' => 'MADRE', 'FIRMA_VINCULACION' => 'INDEPENDIENTE'])
            ->assertRedirect('/matricula/documentos');

        $docs = app(\App\Services\Solicitud::class)->documentosRequeridos();
        foreach (['firmante_extractos', 'firmante_camara_comercio', 'firmante_rut', 'firmante_cert_ingresos', 'firmante_docs_contador'] as $d) {
            $this->assertTrue($docs[$d]['req'], $d);
        }
        $this->assertArrayNotHasKey('firmante_cc', $docs);   // su cédula ya va en "de los padres"
        $this->get('/matricula/documentos')->assertSee('Certificados económicos')->assertSee('Extractos bancarios');
    }

    public function test_no_puede_firmar_un_tercer_acudiente_no_registrado(): void
    {
        $this->ingresar('1012345678', '2015-03-14');
        $this->get('/matricula/documentos')->assertSee('Tercer acudiente (no registrado)');
        $this->post('/matricula/firmante', ['FIRMA_CONTRATO' => 'ACUDIENTE', 'FIRMA_VINCULACION' => 'EMPLEADO'])
            ->assertSessionHasErrors('FIRMA_CONTRATO');
    }

    public function test_tercer_acudiente_es_opcional_y_no_pregunta_por_el_pagare(): void
    {
        $this->ingresar('1012345678', '2015-03-14');
        $this->get('/matricula/acudiente')->assertSee('data-mostrar-si', false)->assertDontSee('FIRMA_CONTRATO');
        $this->post('/matricula/acudiente', ['REGISTRA_ACUD' => 'NO'])->assertSessionHasNoErrors();
    }

    public function test_orden_estudiante_salud_historial_padres_acudiente_documentos(): void
    {
        $this->ingresar('1012345678', '2015-03-14');
        $this->assertSame(
            ['estudiante', 'salud', 'historial', 'madre', 'padre', 'acudiente', 'documentos'],
            array_keys(app(\App\Services\Solicitud::class)->pasos())
        );
        $this->post('/matricula/salud', ['RH' => 'O+', 'EPS' => 'SURA', 'GAFAS' => 'NO'])->assertRedirect('/matricula/historial');
        $this->post('/matricula/historial', [])->assertRedirect('/matricula/madre');
        $this->get('/matricula/madre')->assertSee(route('matricula.historial'), false);   // botón «Anterior»
    }

    public function test_si_la_madre_firmante_deja_de_registrarse_se_pide_elegir_de_nuevo(): void
    {
        $this->ingresar('1012345678', '2015-03-14');
        $this->post('/matricula/firmante', ['FIRMA_CONTRATO' => 'MADRE', 'FIRMA_VINCULACION' => 'EMPLEADO']);
        $this->post('/matricula/madre', ['REG_MADRE' => 'NO — OTRO MOTIVO'])
            ->assertSessionHasNoErrors()->assertSessionHas('ok', fn ($m) => str_contains($m, 'quién firma el pagaré'));
        $this->assertTrue(app(\App\Services\Solicitud::class)->firmantePendiente());
    }

    public function test_antiguo_con_datos_de_padres_queda_registrado_por_defecto(): void
    {
        $this->ingresar('1012345678', '2015-03-14');
        $datos = app(\App\Services\Solicitud::class)->datos();
        $this->assertSame('SÍ', $datos['REG_MADRE']);
        $this->assertSame('SÍ', $datos['REG_PADRE']);
    }

    public function test_un_padre_puede_no_registrarse_pero_no_los_dos(): void
    {
        $this->ingresar('1012345678', '2015-03-14');

        // Madre fallecida: no se piden sus datos y los anteriores se vacían
        $this->post('/matricula/madre', ['REG_MADRE' => 'NO — FALLECIDA', 'OBS_MADRE' => '', 'MADRE' => 'LAURA GÓMEZ PÉREZ', 'EMAIL_MADRE' => 'correo-malo'])
            ->assertSessionHasNoErrors();
        $solicitud = app(\App\Services\Solicitud::class);
        $this->assertSame('', $solicitud->datos()['MADRE']);
        $this->assertArrayNotHasKey('cc_madre', $solicitud->documentosRequeridos());
        $this->assertArrayHasKey('cc_padre', $solicitud->documentosRequeridos());

        // No puede firmar la madre si no está registrada
        $this->post('/matricula/firmante', ['FIRMA_CONTRATO' => 'MADRE', 'FIRMA_VINCULACION' => 'EMPLEADO'])
            ->assertSessionHasErrors('FIRMA_CONTRATO');

        // Tampoco se puede dejar sin registrar al padre
        $this->post('/matricula/padre', ['REG_PADRE' => 'NO — SIN CONTACTO O DESCONOCIDO'])
            ->assertSessionHasErrors('REG_PADRE');
        $this->get('/matricula/padre')->assertSee('al menos a la madre o al padre');
    }

    public function test_nuevo_completa_todo_y_envia(): void
    {
        $this->ingresar('1098765432', '2021-05-20')->assertRedirect('/matricula');

        $this->post('/matricula/estudiante', [
            'APELLIDO1' => 'Pineda', 'APELLIDO2' => 'Suárez', 'NOMBRE1' => 'Tomás', 'NOMBRE2' => '',
            'FECH_NACIMIENTO' => '2021-05-20', 'LUG_NACIMIENTO' => 'Bogotá', 'REG_CIVIL' => '1098765432',
            'TAR_ID' => '', 'LUG_EXPED' => '', 'DIRECCION' => 'Calle 1 # 2-3', 'BARRIO' => 'Chicó',
            'ESTRATO' => '4', 'ACUDIENTE' => 'MAMÁ',
        ])->assertSessionHasNoErrors();

        $this->post('/matricula/salud', ['RH' => 'O+', 'EPS' => 'SANITAS', 'GAFAS' => 'NO', 'ALERG' => '', 'ENFER' => ''])
            ->assertSessionHasNoErrors();

        // Validación: correo inválido y cédula con letras
        $this->post('/matricula/madre', ['MADRE' => 'Ana', 'CC_MADRE' => '12ab', 'CEL_MADRE' => '3001112233', 'EMAIL_MADRE' => 'malo', 'REG_MADRE' => 'SÍ'])
            ->assertSessionHasErrors(['CC_MADRE', 'EMAIL_MADRE']);

        $this->post('/matricula/madre', ['MADRE' => 'Ana Suárez', 'CC_MADRE' => '52111222', 'CEL_MADRE' => '3001112233', 'EMAIL_MADRE' => 'Ana@Correo.com', 'REG_MADRE' => 'SÍ'])
            ->assertSessionHasNoErrors();
        $this->post('/matricula/padre', ['PADRE' => 'Luis Pineda', 'CC_PADRE' => '80111222', 'CEL_PADRE' => '3002223344', 'EMAIL_PADRE' => 'luis@correo.com', 'REG_PADRE' => 'SÍ'])
            ->assertSessionHasNoErrors();
        $this->post('/matricula/acudiente', ['REGISTRA_ACUD' => 'NO'])->assertSessionHasNoErrors();
        $this->post('/matricula/firmante', ['FIRMA_CONTRATO' => 'PADRE', 'FIRMA_VINCULACION' => 'INDEPENDIENTE'])->assertSessionHasNoErrors();
        $this->post('/matricula/historial', [])->assertSessionHasNoErrors();

        // Aún faltan documentos: no deja enviar
        $this->post('/matricula/enviar', ['acepto' => 1])->assertSessionHas('error');

        $docs = [];
        // Firma el padre, independiente: solo a él se le piden documentos económicos
        $requeridos = app(\App\Services\Solicitud::class)->documentosRequeridos();
        $this->assertArrayHasKey('firmante_docs_contador', $requeridos);
        $this->assertArrayNotHasKey('firmante_cert_laboral', $requeridos);
        $this->assertArrayNotHasKey('firmante_cc', $requeridos);   // ya está en cc_padre

        foreach (['registro_civil', 'foto', 'eps', 'vacunas', 'boletin', 'paz_salvo_ant', 'retiro_simat',
                  'cc_madre', 'cc_padre', 'firmante_extractos', 'firmante_camara_comercio',
                  'firmante_rut', 'firmante_cert_ingresos'] as $d) {
            $docs[$d] = UploadedFile::fake()->create("$d.pdf", 200, 'application/pdf');
        }
        $this->post('/matricula/documentos', ['doc' => $docs])->assertSessionHasNoErrors();

        // Falta un documento del firmante independiente: aún no deja enviar
        $this->post('/matricula/enviar', ['acepto' => 1])->assertSessionHas('error');
        $this->post('/matricula/documentos', ['doc' => ['firmante_docs_contador' => UploadedFile::fake()->create('c.pdf', 50, 'application/pdf')]])
            ->assertSessionHasNoErrors();

        $this->post('/matricula/documentos', ['doc' => ['foto' => UploadedFile::fake()->create('x.exe', 10)]])
            ->assertSessionHasErrors('doc.foto');

        $this->post('/matricula/enviar', [])->assertSessionHasErrors('acepto');
        $this->post('/matricula/enviar', ['acepto' => 1])->assertRedirect('/matricula');
        $this->get('/matricula')->assertSee('Solicitud enviada');
        $this->get('/matricula/resumen')->assertSee('ana@correo.com');

        // Ya enviada: no se puede modificar
        $this->post('/matricula/salud', ['RH' => 'A+', 'EPS' => 'SURA', 'GAFAS' => 'NO'])->assertSessionHas('error');
    }
}
