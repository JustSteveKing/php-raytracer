<?php

declare(strict_types=1);

namespace RayTracer;

use RayTracer\Material\Material;

final readonly class Sphere
{
    private float $cx;

    private float $cy;

    private float $cz;

    private float $radiusSquared;

    public function __construct(
        public Vec3 $centre,
        public float $radius,
        public Material $material,
    ) {
        $this->cx = $centre->x;
        $this->cy = $centre->y;
        $this->cz = $centre->z;
        $this->radiusSquared = $radius * $radius;
    }

    public function hit(Ray $ray, float $tMin, float $tMax): ?Hit
    {
        $d = $ray->direction;
        $o = $ray->origin;

        $ocx = $this->cx - $o->x;
        $ocy = $this->cy - $o->y;
        $ocz = $this->cz - $o->z;

        $a = $d->x * $d->x + $d->y * $d->y + $d->z * $d->z;
        $h = $d->x * $ocx + $d->y * $ocy + $d->z * $ocz;
        $c = $ocx * $ocx + $ocy * $ocy + $ocz * $ocz - $this->radiusSquared;

        $discriminant = $h * $h - $a * $c;
        if ($discriminant < 0) {
            return null;
        }

        $sqrtd = sqrt($discriminant);
        $root = ($h - $sqrtd) / $a;
        if ($root <= $tMin || $root >= $tMax) {
            $root = ($h + $sqrtd) / $a;
            if ($root <= $tMin || $root >= $tMax) {
                return null;
            }
        }

        $point = $ray->at($root);
        $outward = $point->sub($this->centre)->scale(1.0 / $this->radius);
        $frontFace = $d->dot($outward) < 0;

        return new Hit(
            t: $root,
            point: $point,
            normal: $frontFace ? $outward : $outward->scale(-1.0),
            frontFace: $frontFace,
            material: $this->material,
        );
    }
}
