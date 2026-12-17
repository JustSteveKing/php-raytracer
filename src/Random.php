<?php

declare(strict_types=1);

namespace RayTracer;

final class Random
{
    public static function float(float $min = 0.0, float $max = 1.0): float
    {
        return $min + ($max - $min) * (mt_rand() / (mt_getrandmax() + 1.0));
    }
}
