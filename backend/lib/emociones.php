<?php

declare(strict_types=1);

/** slug => [nombre visible, color] */
const EMOCIONES = [
    'norte'        => ['Zona Norte',         '#4679BD'],
    'centro'       => ['Zona Centro',        '#E6B422'],
    'sur'          => ['Zona Sur',           '#C74440'],
    'mediterraneo' => ['Mediterráneo',       '#319B92'],
    'islas'        => ['Islas',              '#83749A'],
    'galicia'      => ['Galicia',            '#E87828'],
    'castilla'     => ['Castilla y León',    '#45965A'],
    'aragon'       => ['Aragón',             '#AB7955'],
    'pais_vasco'   => ['País Vasco',         '#C34C98'],
    'cataluna'     => ['Cataluña',           '#7051A0'],
    'andalucia'    => ['Andalucía',          '#D4829C'],
    'levante'      => ['Levante',            '#2E9EB2'],
];

const TEMAS = [
    'primera'    => 'Primera División',
    'segunda'    => 'Segunda División',
    'campeones'  => 'Campeones de Liga',
    'clasicos'   => 'Clásicos y Derbis',
    'historicos' => 'Históricos',
    'cantera'    => 'Cantera',
];

function es_emocion_valida(mixed $valor): bool
{
    return is_string($valor) && array_key_exists($valor, EMOCIONES);
}

function es_tema_valido(mixed $valor): bool
{
    return is_string($valor) && array_key_exists($valor, TEMAS);
}