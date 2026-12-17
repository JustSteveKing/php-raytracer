<?php

declare(strict_types=1);

namespace RayTracer\Material;

use RayTracer\Ray;
use RayTracer\Vec3;

final readonly class Scatter
{
    public function __construct(
        public Ray $ray,
        public Vec3 $attenuation,
    ) {}
}
