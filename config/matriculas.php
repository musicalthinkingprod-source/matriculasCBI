<?php

/*
|--------------------------------------------------------------------------
| Configuración del proceso de matrícula
|--------------------------------------------------------------------------
| Los nombres de campo (APELLIDO1, CC_MADRE, INS_5...) son los mismos de las
| tablas ESTUDIANTES / INFO_PADRES / INFO_ACADEM del portal, para que al
| aprobar una solicitud se copien sin traducción. Los campos marcados con
| 'nuevo' => true no existen todavía en el portal (solo viven en mat_*).
*/

return [

    'anio' => (int) env('MATRICULA_ANIO', 2027),

    // demo = datos de prueba en la sesión | portal = base cbicole_portal + Google Drive
    'fuente' => env('MATRICULA_FUENTE', 'demo'),

    // Cita para firmar, que ve la familia cuando secretaría autoriza la matrícula
    'firma' => [
        'fechas'  => env('MATRICULA_FIRMA_FECHAS', 'entre el 14 y el 18 de diciembre'),
        'horario' => env('MATRICULA_FIRMA_HORARIO', 'de 8:00 a. m. a 3:30 p. m.'),
    ],

    // Google Drive (misma cuenta de servicio y carpeta raíz que el portal)
    'drive' => [
        'credenciales' => env('MATRICULA_DRIVE_CREDENCIALES', 'storage/app/google/credentials.json'),
        'suplantar'    => env('MATRICULA_DRIVE_SUPLANTAR'),
        'carpeta'      => env('MATRICULA_DRIVE_CARPETA'),
    ],

    'colegio' => [
        'nombre'   => 'Colegio Bilingüe Integral',
        'sigla'    => 'CBI',
        'telefono' => env('COLEGIO_TELEFONO', ''),
        'correo'   => env('COLEGIO_CORREO', ''),
    ],

    'grados' => [
        -2 => 'Pre-Jardín', -1 => 'Jardín', 0 => 'Transición',
        1 => 'Primero', 2 => 'Segundo', 3 => 'Tercero', 4 => 'Cuarto', 5 => 'Quinto',
        6 => 'Sexto', 7 => 'Séptimo', 8 => 'Octavo', 9 => 'Noveno', 10 => 'Décimo', 11 => 'Undécimo',
    ],

    'catalogos' => [
        'tipo_documento' => ['REGISTRO CIVIL', 'TARJETA DE IDENTIDAD', 'CÉDULA DE CIUDADANÍA', 'CÉDULA DE EXTRANJERÍA', 'PEP / PPT', 'PASAPORTE'],
        'rh'        => ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'],
        'eps'       => ['COMPENSAR', 'SANITAS', 'FAMISANAR', 'SALUD TOTAL', 'SURA', 'NUEVA EPS', 'ALIANSALUD',
                        'COOSALUD', 'MEDIMÁS', 'CAPITAL SALUD', 'POLICÍA NACIONAL', 'FUERZAS MILITARES',
                        'MEDICINA PREPAGADA', 'OTRA'],
        'gafas'     => ['NO', 'SI, PERMANENTES', 'SI, DE DESCANSO'],
        'estrato'   => ['1', '2', '3', '4', '5', '6'],
        'acudiente' => ['MAMÁ', 'PAPÁ', 'MAMÁ Y PAPÁ', 'OTRO'],
        'firmante'  => ['MADRE', 'PADRE', 'ACUDIENTE'],
        'vinculacion' => ['EMPLEADO', 'INDEPENDIENTE'],
        'si_no'       => ['NO', 'SÍ'],
        'registro_madre' => ['SÍ', 'NO — FALLECIDA', 'NO — SIN CONTACTO O DESCONOCIDO', 'NO — OTRO MOTIVO'],
        'registro_padre' => ['SÍ', 'NO — FALLECIDO', 'NO — SIN CONTACTO O DESCONOCIDO', 'NO — OTRO MOTIVO'],
        'parentesco'  => ['ABUELA', 'ABUELO', 'TÍA', 'TÍO', 'HERMANO(A) MAYOR', 'PADRASTRO', 'MADRASTRA',
                          'PADRINO / MADRINA', 'CUIDADOR(A)', 'OTRO'],
    ],

    /*
    | Pasos del formulario. Tipos: text, email, tel, digits, date, select, textarea.
    | 'mostrar_si' => [CAMPO => valor | [valores], ...]: el campo se muestra si se
    | cumple alguna de las condiciones (se evalúa con lo que la familia va eligiendo).
    | 'req_si' => [CAMPO, valor]: obligatorio solo cuando CAMPO tiene ese valor.
    */
    // Orden en que se recorren los pasos (historial y documentos tienen pantalla propia)
    'orden' => ['estudiante', 'salud', 'historial', 'madre', 'padre', 'acudiente', 'documentos'],

    'pasos' => [

        'estudiante' => [
            'titulo' => 'Datos del estudiante',
            'ayuda'  => 'Verifique que los nombres coincidan exactamente con el documento de identidad.',
            'campos' => [
                'APELLIDO1'       => ['label' => 'Primer apellido',  'req' => true,  'max' => 50],
                'APELLIDO2'       => ['label' => 'Segundo apellido', 'req' => false, 'max' => 50],
                'NOMBRE1'         => ['label' => 'Primer nombre',    'req' => true,  'max' => 50],
                'NOMBRE2'         => ['label' => 'Segundo nombre',   'req' => false, 'max' => 50],
                'FECH_NACIMIENTO' => ['label' => 'Fecha de nacimiento', 'tipo' => 'date', 'req' => true],
                'LUG_NACIMIENTO'  => ['label' => 'Lugar de nacimiento', 'req' => true, 'max' => 60],
                // Tipo y número de documento (al pasar a ESTUDIANTES se reparte en TAR_ID / REG_CIVIL)
                'TIPO_DOC'        => ['label' => 'Tipo de documento', 'tipo' => 'select', 'opciones' => 'tipo_documento', 'req' => true, 'nuevo' => true,
                                      'ayuda' => 'Desde los 7 años debe tener tarjeta de identidad.'],
                'NUM_DOC'         => ['label' => 'Número de documento', 'req' => true, 'max' => 15, 'nuevo' => true,
                                      'ayuda' => 'Con este número se ingresa a la matrícula en línea.'],
                'LUG_EXPED'       => ['label' => 'Lugar de expedición del documento', 'req' => false, 'max' => 40],
                'DIRECCION'       => ['label' => 'Dirección de residencia', 'req' => true, 'max' => 80, 'ancho' => 2],
                'BARRIO'          => ['label' => 'Barrio', 'req' => true, 'max' => 44],
                'ESTRATO'         => ['label' => 'Estrato', 'tipo' => 'select', 'opciones' => 'estrato', 'req' => true],
                'ACUDIENTE'       => ['label' => '¿Quién es el acudiente?', 'tipo' => 'select', 'opciones' => 'acudiente', 'req' => true],
            ],
        ],

        'salud' => [
            'titulo' => 'Salud',
            'ayuda'  => 'Esta información es confidencial y se usa solo en caso de emergencia.',
            'campos' => [
                'RH'    => ['label' => 'Grupo sanguíneo y RH', 'tipo' => 'select', 'opciones' => 'rh', 'req' => true],
                'EPS'   => ['label' => 'EPS', 'tipo' => 'select', 'opciones' => 'eps', 'req' => true],
                'GAFAS' => ['label' => '¿Usa anteojos?', 'tipo' => 'select', 'opciones' => 'gafas', 'req' => true],
                'ALERG' => ['label' => 'Alergias', 'tipo' => 'textarea', 'req' => false, 'max' => 200,
                            'ayuda' => 'Escriba "Ninguna" si no aplica.'],
                'ENFER' => ['label' => 'Enfermedades o condiciones médicas', 'tipo' => 'textarea', 'req' => false, 'max' => 200],
            ],
        ],

        'madre' => [
            'titulo' => 'Madre',
            'ayuda'  => 'Debe registrar al menos a la madre o al padre.',
            'campos' => [
                'REG_MADRE'      => ['label' => '¿Registrará los datos de la madre?', 'tipo' => 'select', 'opciones' => 'registro_madre',
                                  'req' => true, 'nuevo' => true, 'ancho' => 2],
                'OBS_MADRE'      => ['mostrar_si' => ['REG_MADRE' => ['NO — FALLECIDA', 'NO — SIN CONTACTO O DESCONOCIDO', 'NO — OTRO MOTIVO']],
                                  'label' => 'Observación (opcional)', 'tipo' => 'textarea', 'req' => false, 'max' => 200, 'nuevo' => true, 'ancho' => 2,
                                  'ayuda' => 'Información que el colegio deba conocer. Es confidencial.'],
                'MADRE'        => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'Nombre completo', 'req' => false, 'req_si' => ['REG_MADRE', 'SÍ'], 'max' => 80, 'ancho' => 2],
                'CC_MADRE'     => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'N.º de cédula', 'tipo' => 'digits', 'req' => false, 'req_si' => ['REG_MADRE', 'SÍ'], 'max' => 12],
                'CEL_MADRE'    => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'Celular', 'tipo' => 'tel', 'req' => false, 'req_si' => ['REG_MADRE', 'SÍ'], 'max' => 15],
                'EMAIL_MADRE'  => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'Correo electrónico', 'tipo' => 'email', 'req' => false, 'req_si' => ['REG_MADRE', 'SÍ'], 'max' => 100, 'ancho' => 2],
                'CASA_MADRE'   => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'Dirección de residencia', 'req' => false, 'max' => 80, 'ancho' => 2],
                'TEL_MADRE'    => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'Teléfono fijo', 'tipo' => 'tel', 'req' => false, 'max' => 18],
                'EMP_MADRE'    => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'Empresa donde trabaja', 'req' => false, 'max' => 80],
                'DIREMP_MADRE' => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'Dirección de la empresa', 'req' => false, 'max' => 85],
                'TELEMP_MADRE' => ['mostrar_si' => ['REG_MADRE' => 'SÍ'], 'label' => 'Teléfono de la empresa', 'tipo' => 'tel', 'req' => false, 'max' => 21],
            ],
        ],

        'padre' => [
            'titulo' => 'Padre',
            'ayuda'  => 'Debe registrar al menos a la madre o al padre.',
            'campos' => [
                'REG_PADRE'      => ['label' => '¿Registrará los datos del padre?', 'tipo' => 'select', 'opciones' => 'registro_padre',
                                  'req' => true, 'nuevo' => true, 'ancho' => 2],
                'OBS_PADRE'      => ['mostrar_si' => ['REG_PADRE' => ['NO — FALLECIDO', 'NO — SIN CONTACTO O DESCONOCIDO', 'NO — OTRO MOTIVO']],
                                  'label' => 'Observación (opcional)', 'tipo' => 'textarea', 'req' => false, 'max' => 200, 'nuevo' => true, 'ancho' => 2,
                                  'ayuda' => 'Información que el colegio deba conocer. Es confidencial.'],
                'PADRE'        => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'Nombre completo', 'req' => false, 'req_si' => ['REG_PADRE', 'SÍ'], 'max' => 80, 'ancho' => 2],
                'CC_PADRE'     => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'N.º de cédula', 'tipo' => 'digits', 'req' => false, 'req_si' => ['REG_PADRE', 'SÍ'], 'max' => 12],
                'CEL_PADRE'    => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'Celular', 'tipo' => 'tel', 'req' => false, 'req_si' => ['REG_PADRE', 'SÍ'], 'max' => 15],
                'EMAIL_PADRE'  => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'Correo electrónico', 'tipo' => 'email', 'req' => false, 'req_si' => ['REG_PADRE', 'SÍ'], 'max' => 100, 'ancho' => 2],
                'CASA_PADRE'   => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'Dirección de residencia', 'req' => false, 'max' => 80, 'ancho' => 2],
                'TEL_PADRE'    => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'Teléfono fijo', 'tipo' => 'tel', 'req' => false, 'max' => 18],
                'EMP_PADRE'    => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'Empresa donde trabaja', 'req' => false, 'max' => 80],
                'DIREMP_PADRE' => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'Dirección de la empresa', 'req' => false, 'max' => 85],
                'TELEMP_PADRE' => ['mostrar_si' => ['REG_PADRE' => 'SÍ'], 'label' => 'Teléfono de la empresa', 'tipo' => 'tel', 'req' => false, 'max' => 21],
            ],
        ],

        'acudiente' => [
            'titulo' => 'Tercer acudiente',
            'ayuda'  => 'Opcional: persona de confianza que cuida o está pendiente del estudiante (abuelo/a, tío/a, cuidador/a…).',
            'campos' => [
                'REGISTRA_ACUD'     => ['label' => '¿Desea registrar un tercer acudiente (abuelo/a, tío/a, cuidador/a…)?', 'tipo' => 'select',
                                        'opciones' => 'si_no', 'req' => true, 'nuevo' => true, 'ancho' => 2,
                                        'ayuda' => 'Debe registrarlo si esta persona va a firmar el pagaré.'],
                'ACUD'            => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Nombre completo', 'req' => false, 'req_si' => ['REGISTRA_ACUD', 'SÍ'], 'max' => 80],
                'PARENTESCO_ACUD' => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Parentesco o relación con el estudiante', 'tipo' => 'select', 'opciones' => 'parentesco',
                                      'req' => false, 'req_si' => ['REGISTRA_ACUD', 'SÍ'], 'nuevo' => true],
                'CC_ACUD'         => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'N.º de cédula', 'tipo' => 'digits', 'req' => false, 'req_si' => ['REGISTRA_ACUD', 'SÍ'], 'max' => 12],
                'CEL_ACUD'        => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Celular', 'tipo' => 'tel', 'req' => false, 'req_si' => ['REGISTRA_ACUD', 'SÍ'], 'max' => 15],
                'EMAIL_ACUD'      => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Correo electrónico', 'tipo' => 'email', 'req' => false, 'max' => 100, 'ancho' => 2],
                'CASA_ACUD'       => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Dirección de residencia', 'req' => false, 'max' => 80, 'ancho' => 2],
                'TEL_ACUD'        => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Teléfono fijo', 'tipo' => 'tel', 'req' => false, 'max' => 18],
                'EMP_ACUD'        => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Empresa donde trabaja', 'req' => false, 'max' => 80],
                'DIREMP_ACUD'     => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Dirección de la empresa', 'req' => false, 'max' => 85],
                'TELEMP_ACUD'     => ['mostrar_si' => ['REGISTRA_ACUD' => 'SÍ'], 'label' => 'Teléfono de la empresa', 'tipo' => 'tel', 'req' => false, 'max' => 21],
            ],
        ],

    ],

    // Historial académico (INFO_ACADEM): INS_x / ANO_x por cada nivel
    'historial' => [
        'PJ' => 'Pre-Jardín', 'J' => 'Jardín', 'T' => 'Transición',
        '1' => 'Primero', '2' => 'Segundo', '3' => 'Tercero', '4' => 'Cuarto', '5' => 'Quinto',
        '6' => 'Sexto', '7' => 'Séptimo', '8' => 'Octavo', '9' => 'Noveno', '10' => 'Décimo', '11' => 'Undécimo',
    ],

    /*
    | Documentos. Reglas (todas opcionales, se combinan):
    |   aplica    => tipos de estudiante: nuevo / antiguo
    |   grado_min => se pide desde este grado de matrícula (-2 PJ, -1 J, 0 T, 1..11)
    |   grado_max => se pide hasta este grado de matrícula
    |   edad_min  => se pide si el estudiante tiene al menos esta edad
    |   edad_max  => se pide si el estudiante tiene como máximo esta edad
    |   si        => condición sobre una respuesta del formulario, p. ej. ['FIRMA_VINCULACION' => 'EMPLEADO']
    |   grupo     => Estudiante (por defecto) | Padres
    |   req       => true (obligatorio), false (opcional) o lista de tipos, p. ej. ['nuevo']
    |   formatos  => extensiones permitidas solo para ese documento (por defecto formatos_documento)
    | Lista provisional: reemplazar por la lista oficial del colegio.
    */
    'documentos' => [
        // Según el «Listado de documentos para la formalización de matrícula» de la orden oficial (CBI-FPSYOM001)
        'registro_civil'  => ['nombre' => 'Registro civil de nacimiento', 'aplica' => ['nuevo', 'antiguo'], 'edad_max' => 6, 'req' => true,
                              'ayuda' => 'Menores de 7 años.'],
        'tarjeta_id'      => ['nombre' => 'Tarjeta de identidad', 'aplica' => ['nuevo', 'antiguo'], 'edad_min' => 7, 'req' => true,
                              'ayuda' => 'Mayores de 7 años.'],
        // Solo imagen: se imprime en la ficha de matrícula
        'foto'            => ['nombre' => 'Foto reciente 3 × 4, fondo azul', 'aplica' => ['nuevo', 'antiguo'], 'req' => true,
                              'formatos' => ['jpg', 'jpeg', 'png'], 'ayuda' => 'Imagen JPG o PNG (no PDF): se imprime en la ficha de matrícula.'],
        'eps'             => ['nombre' => 'Certificado de afiliación al Sistema General de Seguridad Social en Salud vigente (no mayor a 30 días)',
                              'aplica' => ['nuevo', 'antiguo'], 'req' => true],
        'vacunas'         => ['nombre' => 'Carné de vacunas al día y/o reporte del PAI (Programa Ampliado de Inmunización)', 'aplica' => ['nuevo', 'antiguo'], 'req' => true],
        'cert_medico'     => ['nombre' => 'Certificado médico reciente (no mayor a 30 días)', 'aplica' => ['nuevo', 'antiguo'], 'req' => true],
        'audiometria'     => ['nombre' => 'Certificado de examen de audiometría expedido por especialista (no mayor a 30 días)', 'aplica' => ['nuevo', 'antiguo'], 'req' => true],
        'visual'          => ['nombre' => 'Certificado de examen visual expedido por especialista (no mayor a 30 días)', 'aplica' => ['nuevo', 'antiguo'], 'req' => true],
        // Pre-Jardín es el grado de entrada: no hay colegio anterior que certifique
        'boletin'         => ['nombre' => 'Último boletín de calificaciones, en el que se indique el grado al cual fue promovido', 'aplica' => ['nuevo', 'antiguo'], 'grado_min' => -1, 'req' => true],
        'paz_salvo_ant'   => ['nombre' => 'Paz y salvo del colegio anterior', 'aplica' => ['nuevo'], 'grado_min' => -1, 'req' => true],
        'retiro_simat'    => ['nombre' => 'Retiro del SIMAT del colegio anterior', 'aplica' => ['nuevo'], 'grado_min' => -1, 'req' => true],
        'consignacion'    => ['nombre' => 'Soporte de consignación por el valor total de la matrícula', 'aplica' => ['nuevo', 'antiguo'], 'req' => true],
        // Certificado que expide el colegio; incluye el bibliobanco (que no está en ninguna plataforma)
        'paz_salvo_biblio' => ['nombre' => 'Paz y salvo por todo concepto, incluido el bibliobanco', 'aplica' => ['antiguo'], 'req' => true,
                               'ayuda' => 'Lo expide el colegio.'],
        // Cédula de cada padre registrado
        'cc_madre'        => ['nombre' => 'Cédula de ciudadanía de la madre', 'grupo' => 'Padres', 'si' => ['REG_MADRE' => 'SÍ'], 'req' => true],
        'cc_padre'        => ['nombre' => 'Cédula de ciudadanía del padre', 'grupo' => 'Padres', 'si' => ['REG_PADRE' => 'SÍ'], 'req' => true],
    ],

    /*
    | Documentos de quien firma el contrato y el pagaré (FIRMA_CONTRATO),
    | según su situación laboral (FIRMA_VINCULACION). Todos obligatorios.
    */
    'documentos_firmante' => [
        // Si firma la madre o el padre, su cédula ya se pide en los documentos de los padres
        'cc'               => ['nombre' => 'Cédula de ciudadanía', 'si' => ['FIRMA_CONTRATO' => 'ACUDIENTE'], 'req' => true],
        'cert_laboral'     => ['nombre' => 'Certificado laboral que indique salario, antigüedad y tipo de contrato',
                               'si' => ['FIRMA_VINCULACION' => 'EMPLEADO'], 'req' => true],
        'extractos'        => ['nombre' => 'Extractos bancarios de los últimos tres meses',
                               'si' => ['FIRMA_VINCULACION' => 'INDEPENDIENTE'], 'req' => true],
        'camara_comercio'  => ['nombre' => 'Cámara de comercio (no mayor a 30 días)',
                               'si' => ['FIRMA_VINCULACION' => 'INDEPENDIENTE'], 'req' => true],
        'rut'              => ['nombre' => 'RUT',
                               'si' => ['FIRMA_VINCULACION' => 'INDEPENDIENTE'], 'req' => true],
        'cert_ingresos'    => ['nombre' => 'Certificado de ingresos firmado por contador (no mayor a 30 días)',
                               'si' => ['FIRMA_VINCULACION' => 'INDEPENDIENTE'], 'req' => true],
        'docs_contador'    => ['nombre' => 'Cédula y tarjeta profesional del contador',
                               'si' => ['FIRMA_VINCULACION' => 'INDEPENDIENTE'], 'req' => true],
    ],

    // Compromisos que se ofrecen al preparar la orden de matrícula (también se puede escribir otro)
    'compromisos_sugeridos' => [
        'COMPROMISO ACADÉMICO',
        'COMPROMISO ACADÉMICO EN: ',
        'COMPROMISO DE CONVIVENCIA',
        'CURSO DE NIVELACIÓN DE INGLÉS',
        'NIVELACIÓN DE ÁREAS CON DESEMPEÑO BAJO',
        'SEGUIMIENTO POR ORIENTACIÓN ESCOLAR',
        'APOYO PEDAGÓGICO / PIAR',
        'MATRÍCULA EN OBSERVACIÓN',
    ],

    // Tipo de documento (como se elige en el formulario) → código corto
    'tipo_documento_codigo' => [
        'REGISTRO CIVIL' => 'RC', 'TARJETA DE IDENTIDAD' => 'TI', 'CÉDULA DE CIUDADANÍA' => 'CC',
        'CÉDULA DE EXTRANJERÍA' => 'CE', 'PEP / PPT' => 'PEP', 'PASAPORTE' => 'PAS',
    ],

    'formatos_documento' => ['pdf', 'jpg', 'jpeg', 'png'],
    'max_mb_documento'   => 5,
];
