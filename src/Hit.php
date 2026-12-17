<?php

declare(strict_types=1);

namespace RayTracer;

use RayTracer\Material\Material;

final readonly class Hit
{
    public function __construct(
        public float $t,
        public Vec3 $point,
        public Vec3 $normal,
        public bool $frontFace,
        public Material $material,
    ) {}
}
