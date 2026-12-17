<?php

declare(strict_types=1);

namespace RayTracer;

final readonly class Ray
{
    public function __construct(
        public Vec3 $origin,
        public Vec3 $direction,
    ) {}

    public function at(float $t): Vec3
    {
        return $this->origin->add($this->direction->scale($t));
    }
}
