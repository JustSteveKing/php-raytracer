<?php

declare(strict_types=1);

namespace RayTracer\Scene;

use RayTracer\Camera;
use RayTracer\Vec3;

final class CoverScene
{
    /**
     * Portrait framing of the bauble scene for a printed cover.
     * The baubles sit in the lower half, leaving sky at the top for the masthead.
     *
     * @return array{Camera, RayTracer\World}
     */
    public static function build(int $width, int $samples, int $depth): array
    {
        $camera = new Camera(
            width: $width,
            aspectRatio: 8.5 / 11,
            lookFrom: new Vec3(0, 3.0, 14),
            lookAt: new Vec3(0, 2.0, 0),
            verticalFov: 36,
            defocusAngle: 0.3,
            focusDistance: 14.0,
            samples: $samples,
            maxDepth: $depth,
        );

        return [$camera, BaubleScene::world()];
    }
}
