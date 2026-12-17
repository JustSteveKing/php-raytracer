<?php

declare(strict_types=1);

namespace RayTracer\Material;

use RayTracer\Hit;
use RayTracer\Random;
use RayTracer\Ray;
use RayTracer\Vec3;

final readonly class Glass implements Material
{
    public function __construct(public float $refractiveIndex = 1.5) {}

    public function scatter(Ray $in, Hit $hit): ?Scatter
    {
        $ratio = $hit->frontFace ? 1.0 / $this->refractiveIndex : $this->refractiveIndex;
        $unit = $in->direction->unit();

        $cosTheta = min($unit->scale(-1.0)->dot($hit->normal), 1.0);
        $sinTheta = sqrt(1.0 - $cosTheta * $cosTheta);

        $cannotRefract = $ratio * $sinTheta > 1.0;
        $direction = $cannotRefract || self::schlick($cosTheta, $ratio) > Random::float()
            ? $unit->reflect($hit->normal)
            : $unit->refract($hit->normal, $ratio, $cosTheta);

        return new Scatter(new Ray($hit->point, $direction), new Vec3(1.0, 1.0, 1.0));
    }

    private static function schlick(float $cosine, float $ratio): float
    {
        $r0 = ((1.0 - $ratio) / (1.0 + $ratio)) ** 2;

        return $r0 + (1.0 - $r0) * ((1.0 - $cosine) ** 5);
    }
}
