<?php

namespace App\Support;

class Icon
{
    protected static array $cache = [];

    public static function svg(string $name, string $class = 'size-5', ?float $strokeWidth = null): string
    {
        $raw = self::$cache[$name] ??= self::load($name);

        if ($raw === '') {
            return '';
        }

        $attributes = 'class="'.e($class).'" aria-hidden="true" focusable="false"';

        if ($strokeWidth !== null) {
            $raw = preg_replace('/stroke-width="[^"]*"/', 'stroke-width="'.$strokeWidth.'"', $raw, 1);
        }

        return preg_replace('/<svg\b/', '<svg '.$attributes, $raw, 1);
    }

    protected static function load(string $name): string
    {
        $path = resource_path('svg/'.basename($name).'.svg');

        if (! is_file($path)) {
            return '';
        }

        $svg = file_get_contents($path);
        $svg = preg_replace('/<!--.*?-->/s', '', $svg);
        $svg = preg_replace_callback(
            '/<svg\b[^>]*>/',
            fn (array $m) => preg_replace('/\s(class|width|height)="[^"]*"/', '', $m[0]),
            $svg,
            1
        );

        return trim($svg);
    }
}
