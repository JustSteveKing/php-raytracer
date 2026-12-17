<?php

declare(strict_types=1);

namespace RayTracer;

final readonly class Renderer
{
    public function __construct(
        private Camera $camera,
        private World $world,
    ) {}

    /** Render rows [$from, $to) and return them as raw RGB bytes. */
    public function rows(int $from, int $to): string
    {
        $bytes = '';
        $samples = $this->camera->samples;

        for ($y = $from; $y < $to; $y++) {
            for ($x = 0; $x < $this->camera->width; $x++) {
                $colour = new Vec3;
                for ($s = 0; $s < $samples; $s++) {
                    $colour = $colour->add($this->colour($this->camera->rayFor($x, $y), $this->camera->maxDepth));
                }
                $bytes .= $this->toBytes($colour->scale(1.0 / $samples));
            }
        }

        return $bytes;
    }

    private function colour(Ray $ray, int $depth): Vec3
    {
        if ($depth <= 0) {
            return new Vec3;
        }

        $hit = $this->world->hit($ray, 0.001, INF);
        if ($hit !== null) {
            $scatter = $hit->material->scatter($ray, $hit);

            return $scatter === null
                ? new Vec3
                : $scatter->attenuation->mul($this->colour($scatter->ray, $depth - 1));
        }

        $t = 0.5 * ($ray->direction->unit()->y + 1.0);

        return (new Vec3(1.0, 1.0, 1.0))->scale(1.0 - $t)->add((new Vec3(0.5, 0.7, 1.0))->scale($t));
    }

    private function toBytes(Vec3 $c): string
    {
        $channel = static fn (float $v): int => (int) (256 * min(0.999, max(0.0, sqrt(max(0.0, $v)))));

        return chr($channel($c->x)).chr($channel($c->y)).chr($channel($c->z));
    }
}
