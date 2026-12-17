<?php

declare(strict_types=1);

namespace RayTracer\Scene;

use RayTracer\Camera;
use RayTracer\Material\Diffuse;
use RayTracer\Material\Glass;
use RayTracer\Material\Metal;
use RayTracer\Random;
use RayTracer\Sphere;
use RayTracer\Vec3;
use RayTracer\World;

final class BaubleScene
{
    /** @return array{Camera, World} */
    public static function build(int $width, int $samples, int $depth): array
    {
        $camera = new Camera(
            width: $width,
            aspectRatio: 16 / 9,
            lookFrom: new Vec3(0, 2.2, 9),
            lookAt: new Vec3(0, 0.8, 0),
            verticalFov: 28,
            defocusAngle: 0.4,
            focusDistance: 9.0,
            samples: $samples,
            maxDepth: $depth,
        );

        return [$camera, self::world()];
    }

    public static function world(): World
    {
        mt_srand(2026);
        $world = new World;

        // Snow: a huge, slightly blue-white sphere acting as the ground.
        $world->add(new Sphere(new Vec3(0, -1000, 0), 1000, new Diffuse(new Vec3(0.9, 0.92, 0.95))));

        // Three hero baubles.
        $world->add(new Sphere(new Vec3(0, 1, 0), 1.0, new Glass(1.5)));
        $world->add(new Sphere(new Vec3(-2.2, 1, 0.3), 1.0, new Metal(new Vec3(0.8, 0.15, 0.15), 0.05)));
        $world->add(new Sphere(new Vec3(2.2, 1, -0.3), 1.0, new Metal(new Vec3(0.85, 0.7, 0.2), 0.0)));

        // A scattering of small baubles.
        $palette = [
            new Vec3(0.75, 0.1, 0.1),
            new Vec3(0.1, 0.45, 0.2),
            new Vec3(0.85, 0.7, 0.2),
            new Vec3(0.75, 0.75, 0.8),
        ];

        for ($a = -6; $a < 6; $a++) {
            for ($b = -6; $b < 6; $b++) {
                $centre = new Vec3($a + 0.8 * Random::float(), 0.2, $b + 0.8 * Random::float());
                if ($centre->sub(new Vec3(0, 0.2, 0))->length() < 1.4
                    || $centre->sub(new Vec3(-2.2, 0.2, 0.3))->length() < 1.4
                    || $centre->sub(new Vec3(2.2, 0.2, -0.3))->length() < 1.4
                ) {
                    continue;
                }

                $roll = Random::float();
                $material = match (true) {
                    $roll < 0.6 => new Metal($palette[mt_rand(0, 3)], Random::float(0.0, 0.2)),
                    $roll < 0.85 => new Diffuse($palette[mt_rand(0, 3)]),
                    default => new Glass(1.5),
                };
                $world->add(new Sphere($centre, 0.2, $material));
            }
        }

        return $world;
    }
}
