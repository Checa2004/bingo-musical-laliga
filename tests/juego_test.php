<?php

declare(strict_types=1);

$bootstrap = file_exists(__DIR__ . '/../backend/lib/bootstrap.php')
    ? __DIR__ . '/../backend/lib/bootstrap.php'
    : '/var/www/lib/bootstrap.php';
require $bootstrap;

function afirmar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        fwrite(STDERR, "FALLO: $mensaje\n");
        exit(1);
    }
}

$muestra = [];
for ($i = 1; $i <= 12; $i++) {
    $muestra[] = [
        'id' => $i,
        'title' => "Equipo $i",
        'artist' => "Estadio $i",
        'audio_path' => null,
        'theme_slug' => $i <= 6 ? 'primera' : 'segunda',
        'emotion_slug' => 'cataluna',
    ];
}

$filtrados = filtrar_catalogo_juego($muestra, 'cataluna', ['primera']);
afirmar(count($filtrados) === 6, 'Debe filtrar 6 equipos de cataluna + primera');


$carton = generar_carton($muestra);
afirmar(count($carton) === 9, 'El cartón debe tener exactamente 9 casillas');
$idsCarton = array_map(static fn(array $c): int => (int) $c['id'], $carton);
afirmar(count(array_unique($idsCarton)) === 9, 'Las 9 casillas del cartón deben ser únicas');


$extraidos = [];
for ($turno = 1; $turno <= 12; $turno++) {
    $res = extraer_bola($muestra, $extraidos);
    afirmar($res['bola'] !== null, "Turno $turno debe extraer una bola");
    $extraidos = $res['extraidos'];
}
afirmar(count(array_unique($extraidos)) === 12, 'No debe repetir ninguna bola en 12 extracciones');
$agotado = extraer_bola($muestra, $extraidos);
afirmar($agotado['bola'] === null, 'Debe devolver bola null cuando se agota el bombo');


$idsFila1 = [
    (int) $carton[0]['id'],
    (int) $carton[1]['id'],
    (int) $carton[2]['id'],
];
afirmar(comprobar_linea($carton, $idsFila1) === true, 'Debe detectar línea en la primera fila');
afirmar(comprobar_bingo($carton, $idsFila1) === false, 'Con 3 casillas no debe ser bingo');

afirmar(comprobar_bingo($carton, $idsCarton) === true, 'Debe detectar bingo con las 9 casillas marcadas');

$lanzoExcepcion = false;
try {
    generar_carton($filtrados); // Solo tiene 6
} catch (Throwable $e) {
    $codigo = (int) $e->getCode();
    if ($codigo === 0 && isset($e->status)) {
        $codigo = (int) $e->status;
    }
    $lanzoExcepcion = ($e instanceof ErrorApi) && ($codigo === 422 || $codigo === 0);
}
afirmar($lanzoExcepcion, 'Debe lanzar ErrorApi 422 si hay menos de 9 equipos');

echo "Todas las pruebas del Hito 6 pasaron correctamente.\n";