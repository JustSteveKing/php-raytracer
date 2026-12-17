<?php

declare(strict_types=1);

namespace RayTracer;

final class World
{
    /** @var list<Sphere> */
    private array $spheres = [];

    public function add(Sphere $sphere): void
    {
        $this->spheres[] = $sphere;
    }

    public function hit(Ray $ray, float $tMin, float $tMax): ?Hit
    {
        $closest = null;

        foreach ($this->spheres as $sphere) {
            $hit = $sphere->hit($ray, $tMin, $closest?->t ?? $tMax);
            if ($hit !== null) {
                $closest = $hit;
            }
        }

        return $closest;
    }
}
