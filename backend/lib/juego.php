<?php

declare(strict_types=1);

/**
 * Filtra el catálogo según zona (emotion_slug) y categorías (theme_slug).
 * Si no se pasan categorías, acepta cualquier categoría válida.
 *
 * @param array<int, array<string, mixed>> $catalogo
 * @param array<int, string> $themes
 * @return array<int, array<string, mixed>>
 */
function filtrar_catalogo_juego(array $catalogo, string $emotion, array $themes = []): array
{
    $permitidos = array_values(array_unique($themes));

    return array_values(array_filter(
        $catalogo,
        static function (mixed $item) use ($emotion, $permitidos): bool {
            if (!is_array($item)) {
                return false;
            }
            if (($item['emotion_slug'] ?? null) !== $emotion) {
                return false;
            }
            if ($permitidos !== [] && !in_array($item['theme_slug'] ?? null, $permitidos, true)) {
                return false;
            }
            return true;
        }
    ));
}

/**
 * Genera un cartón de 9 equipos únicos (tablero 3x3).
 * Si $candidatos tiene menos de 9 equipos, completa hasta 9 con $respaldo.
 * Lanza ErrorApi(422) si entre ambos no se llega a 9 equipos únicos.
 *
 * @param array<int, array<string, mixed>> $candidatos
 * @param array<int, array<string, mixed>> $respaldo
 * @return array<int, array<string, mixed>>
 */
function generar_carton(array $candidatos, array $respaldo = []): array
{
    $unicos = [];
    $vistos = [];

    foreach ($candidatos as $equipo) {
        if (!is_array($equipo) || !isset($equipo['id'])) {
            continue;
        }
        $id = (int) $equipo['id'];
        if (isset($vistos[$id])) {
            continue;
        }
        $vistos[$id] = true;
        $unicos[] = $equipo;
    }

    shuffle($unicos);
    $seleccion = array_slice($unicos, 0, 9);

    if (count($seleccion) < 9 && $respaldo !== []) {
        $extras = [];
        foreach ($respaldo as $equipo) {
            if (!is_array($equipo) || !isset($equipo['id'])) {
                continue;
            }
            $id = (int) $equipo['id'];
            if (isset($vistos[$id])) {
                continue;
            }
            $vistos[$id] = true;
            $extras[] = $equipo;
        }
        shuffle($extras);
        $faltan = 9 - count($seleccion);
        $seleccion = array_merge($seleccion, array_slice($extras, 0, $faltan));
    }

    if (count($seleccion) < 9) {
        throw new ErrorApi(
            422,
            'insufficient_teams',
            'No hay suficientes equipos para formar un cartón de 9 con ese filtro'
        );
    }

    shuffle($seleccion);
    return $seleccion;
}

/**
 * Extrae una bola (equipo) que aún no haya salido en $extraidos.
 * Devuelve ['bola' => array|null, 'extraidos' => array<int, int>].
 *
 * @param array<int, array<string, mixed>> $bombo
 * @param array<int, int> $extraidos
 * @return array{bola: ?array<string, mixed>, extraidos: array<int, int>}
 */
function extraer_bola(array $bombo, array $extraidos): array
{
    $yaSalieron = array_flip($extraidos);
    $disponibles = [];

    foreach ($bombo as $equipo) {
        if (!is_array($equipo) || !isset($equipo['id'])) {
            continue;
        }
        $id = (int) $equipo['id'];
        if (!isset($yaSalieron[$id])) {
            $disponibles[] = $equipo;
        }
    }

    if ($disponibles === []) {
        return [
            'bola' => null,
            'extraidos' => array_values($extraidos),
        ];
    }

    $indice = random_int(0, count($disponibles) - 1);
    $bola = $disponibles[$indice];
    $nuevaLista = array_values($extraidos);
    $nuevaLista[] = (int) $bola['id'];

    return [
        'bola' => $bola,
        'extraidos' => $nuevaLista,
    ];
}

/**
 * Devuelve los índices (0..8) del cartón que están marcados según los IDs extraídos.
 *
 * @param array<int, array<string, mixed>> $carton
 * @param array<int, int> $extraidos
 * @return array<int, int>
 */
function indices_marcados(array $carton, array $extraidos): array
{
    $salidos = array_flip(array_map('intval', $extraidos));
    $marcados = [];

    foreach (array_values($carton) as $idx => $casilla) {
        $id = (int) ($casilla['id'] ?? -1);
        if (isset($salidos[$id])) {
            $marcados[] = $idx;
        }
    }

    return $marcados;
}

/**
 * Comprueba si hay línea completa (3 filas, 3 columnas o 2 diagonales en un 3x3).
 *
 * @param array<int, array<string, mixed>> $carton
 * @param array<int, int> $extraidos
 */
function comprobar_linea(array $carton, array $extraidos): bool
{
    $marcados = array_flip(indices_marcados($carton, $extraidos));

    $lineasGanadoras = [
        // Filas
        [0, 1, 2],
        [3, 4, 5],
        [6, 7, 8],
        // Columnas
        [0, 3, 6],
        [1, 4, 7],
        [2, 5, 8],
        // Diagonales
        [0, 4, 8],
        [2, 4, 6],
    ];

    foreach ($lineasGanadoras as $linea) {
        if (isset($marcados[$linea[0]], $marcados[$linea[1]], $marcados[$linea[2]])) {
            return true;
        }
    }

    return false;
}

/**
 * Comprueba si se han completado las 9 casillas del cartón (Bingo).
 *
 * @param array<int, array<string, mixed>> $carton
 * @param array<int, int> $extraidos
 */
function comprobar_bingo(array $carton, array $extraidos): bool
{
    if (count($carton) < 9) {
        return false;
    }

    return count(indices_marcados($carton, $extraidos)) >= 9;
}