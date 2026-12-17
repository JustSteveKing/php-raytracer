<?php

declare(strict_types=1);

namespace RayTracer\Material;

use RayTracer\Hit;
use RayTracer\Ray;
use RayTracer\Vec3;

final readonly class Diffuse implements Material
{
    public function __construct(public Vec3 $albedo) {}

    public function scatter(Ray $in, Hit $hit): ?Scatter
    {
        $direction = $hit->normal->add(Vec3::randomUnit());
        if ($direction->nearZero()) {
            $direction = $hit->normal;
        }

        return new Scatter(new Ray($hit->point, $direction), $this->albedo);
    }
}
