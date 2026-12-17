<?php

declare(strict_types=1);

namespace RayTracer;

final readonly class Vec3
{
    public function __construct(
        public float $x = 0.0,
        public float $y = 0.0,
        public float $z = 0.0,
    ) {}

    public function add(Vec3 $o): Vec3
    {
        return new Vec3($this->x + $o->x, $this->y + $o->y, $this->z + $o->z);
    }

    public function sub(Vec3 $o): Vec3
    {
        return new Vec3($this->x - $o->x, $this->y - $o->y, $this->z - $o->z);
    }

    public function mul(Vec3 $o): Vec3
    {
        return new Vec3($this->x * $o->x, $this->y * $o->y, $this->z * $o->z);
    }

    public function scale(float $t): Vec3
    {
        return new Vec3($this->x * $t, $this->y * $t, $this->z * $t);
    }

    public function dot(Vec3 $o): float
    {
        return $this->x * $o->x + $this->y * $o->y + $this->z * $o->z;
    }

    public function cross(Vec3 $o): Vec3
    {
        return new Vec3(
            $this->y * $o->z - $this->z * $o->y,
            $this->z * $o->x - $this->x * $o->z,
            $this->x * $o->y - $this->y * $o->x,
        );
    }

    public function length(): float
    {
        return sqrt($this->dot($this));
    }

    public function unit(): Vec3
    {
        return $this->scale(1.0 / $this->length());
    }

    public function reflect(Vec3 $normal): Vec3
    {
        return $this->sub($normal->scale(2.0 * $this->dot($normal)));
    }

    public function refract(Vec3 $normal, float $ratio, float $cosTheta): Vec3
    {
        $perpendicular = $this->add($normal->scale($cosTheta))->scale($ratio);
        $parallel = $normal->scale(-sqrt(abs(1.0 - $perpendicular->dot($perpendicular))));

        return $perpendicular->add($parallel);
    }

    public function nearZero(): bool
    {
        $e = 1e-8;

        return abs($this->x) < $e && abs($this->y) < $e && abs($this->z) < $e;
    }

    public static function random(float $min = 0.0, float $max = 1.0): Vec3
    {
        return new Vec3(Random::float($min, $max), Random::float($min, $max), Random::float($min, $max));
    }

    public static function randomUnit(): Vec3
    {
        while (true) {
            $p = self::random(-1.0, 1.0);
            $lenSq = $p->dot($p);
            if ($lenSq > 1e-160 && $lenSq <= 1.0) {
                return $p->scale(1.0 / sqrt($lenSq));
            }
        }
    }

    public static function randomInUnitDisk(): Vec3
    {
        while (true) {
            $p = new Vec3(Random::float(-1.0, 1.0), Random::float(-1.0, 1.0), 0.0);
            if ($p->dot($p) < 1.0) {
                return $p;
            }
        }
    }
}
