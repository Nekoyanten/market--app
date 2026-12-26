<?php

declare(strict_types=1);

namespace Market;

/** Texto seguro para poner dentro del HTML. */
function e(string|int|null $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int $pesos): string
{
    return '$ ' . number_format($pesos, 0, ',', '.');
}

function icon(string $name): string
{
    return '<svg class="icono" aria-hidden="true"><use href="/img/iconos.svg#' . e($name) . '"/></svg>';
}

function asset(string $path): string
{
    return $path . '?v=' . filemtime(__DIR__ . '/../public' . $path);
}

/** Solo acepta rutas de esta misma página, para no enviar a nadie a otro sitio. */
function safe_path(?string $path, string $default = '/'): string
{
    return $path !== null && preg_match('~^/(?![/\\\\])[^\x00-\x20\\\\]*$~', $path) ? $path : $default;
}
