<?php

declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        responder_error(405, 'method_not_allowed', 'Solo se permite POST en /api/partida.php');
    }

    $raw = file_get_contents('php://input');
    $datos = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : $_POST;

    if (!is_array($datos)) {
        responder_error(400, 'invalid_json', 'El cuerpo de la petición no es un JSON válido');
    }

    $accion = (string) ($datos['action'] ?? 'nueva');

    if ($accion === 'nueva') {
        $emotion = (string) ($datos['emotion'] ?? '');
        if (!es_emocion_valida($emotion)) {
            responder_error(422, 'invalid_emotion', 'La zona o emoción indicada no es válida');
        }

        $themesInput = $datos['themes'] ?? [];
        if (!is_array($themesInput)) {
            responder_error(422, 'invalid_themes', 'El campo themes debe ser un array');
        }

        $themes = [];
        foreach ($themesInput as $tema) {
            if (!is_string($tema) || !es_tema_valido($tema)) {
                responder_error(422, 'invalid_theme', 'Alguna categoría indicada no es válida');
            }
            $themes[] = $tema;
        }

        $catalogo = obtener_catalogo();
        $candidatos = filtrar_catalogo_juego($catalogo, $emotion, $themes);
        $carton = generar_carton($candidatos, $catalogo);

        responder_json([
            'emotion'   => $emotion,
            'themes'    => array_values(array_unique($themes)),
            'carton'    => $carton,
            'extraidos' => [],
            'linea'     => false,
            'bingo'     => false,
        ]);
    }

    if ($accion === 'extraer') {
        $carton = $datos['carton'] ?? null;
        $extraidos = $datos['extraidos'] ?? [];

        if (!is_array($carton) || !is_array($extraidos)) {
            responder_error(422, 'invalid_state', 'Faltan carton o extraidos válidos');
        }

        $idsExtraidos = array_values(array_map('intval', $extraidos));
        $catalogo = obtener_catalogo();
        $resultado = extraer_bola($catalogo, $idsExtraidos);
        $nuevosExtraidos = $resultado['extraidos'];

        responder_json([
            'bola'      => $resultado['bola'],
            'extraidos' => $nuevosExtraidos,
            'linea'     => comprobar_linea($carton, $nuevosExtraidos),
            'bingo'     => comprobar_bingo($carton, $nuevosExtraidos),
        ]);
    }

    if ($accion === 'comprobar') {
        $carton = $datos['carton'] ?? null;
        $extraidos = $datos['extraidos'] ?? null;

        if (!is_array($carton) || !is_array($extraidos)) {
            responder_error(422, 'invalid_state', 'Faltan carton o extraidos válidos');
        }

        $idsExtraidos = array_values(array_map('intval', $extraidos));

        responder_json([
            'marcados' => indices_marcados($carton, $idsExtraidos),
            'linea'    => comprobar_linea($carton, $idsExtraidos),
            'bingo'    => comprobar_bingo($carton, $idsExtraidos),
        ]);
    }

    responder_error(400, 'unknown_action', 'Acción no reconocida en /api/partida.php');
} catch (ErrorApi $e) {
    $codigo = (int) $e->getCode();
    if ($codigo < 400 || $codigo > 599) {
        $codigo = 422;
    }
    $errorCode = method_exists($e, 'getErrorCode') ? (string) $e->getErrorCode() : 'game_error';
    responder_error($codigo, $errorCode, $e->getMessage());
}