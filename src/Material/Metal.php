<?php

declare(strict_types=1);

namespace RayTracer\Material;

use RayTracer\Hit;
use RayTracer\Ray;
use RayTracer\Vec3;

final readonly class Metal implements Material
{
    public function __construct(
        public Vec3 $albedo,
        public float $fuzz = 0.0,
    ) {}

    public function scatter(Ray $in, Hit $hit): ?Scatter
    {
        $reflected = $in->direction->unit()->reflect($hit->normal)
            ->add(Vec3::randomUnit()->scale($this->fuzz));

        if ($reflected->dot($hit->normal) <= 0) {
            return null;
        }

        return new Scatter(new Ray($hit->point, $reflected), $this->albedo);
    }
}
