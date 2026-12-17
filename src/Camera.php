<?php

declare(strict_types=1);

namespace RayTracer;

final class Camera
{
    private Vec3 $pixel00;

    private Vec3 $deltaU;

    private Vec3 $deltaV;

    private Vec3 $defocusU;

    private Vec3 $defocusV;

    public readonly int $height;

    public function __construct(
        public readonly int $width,
        float $aspectRatio,
        private readonly Vec3 $lookFrom,
        Vec3 $lookAt,
        float $verticalFov = 20.0,
        private readonly float $defocusAngle = 0.0,
        float $focusDistance = 10.0,
        public readonly int $samples = 10,
        public readonly int $maxDepth = 10,
    ) {
        $this->height = max(1, (int) ($width / $aspectRatio));

        $h = tan(deg2rad($verticalFov) / 2);
        $viewportHeight = 2.0 * $h * $focusDistance;
        $viewportWidth = $viewportHeight * ($width / $this->height);

        $w = $lookFrom->sub($lookAt)->unit();
        $u = (new Vec3(0, 1, 0))->cross($w)->unit();
        $v = $w->cross($u);

        $viewportU = $u->scale($viewportWidth);
        $viewportV = $v->scale(-$viewportHeight);
        $this->deltaU = $viewportU->scale(1.0 / $width);
        $this->deltaV = $viewportV->scale(1.0 / $this->height);

        $upperLeft = $lookFrom
            ->sub($w->scale($focusDistance))
            ->sub($viewportU->scale(0.5))
            ->sub($viewportV->scale(0.5));
        $this->pixel00 = $upperLeft->add($this->deltaU->add($this->deltaV)->scale(0.5));

        $radius = $focusDistance * tan(deg2rad($defocusAngle / 2));
        $this->defocusU = $u->scale($radius);
        $this->defocusV = $v->scale($radius);
    }

    public function rayFor(int $x, int $y): Ray
    {
        $target = $this->pixel00
            ->add($this->deltaU->scale($x + Random::float(-0.5, 0.5)))
            ->add($this->deltaV->scale($y + Random::float(-0.5, 0.5)));

        $origin = $this->lookFrom;
        if ($this->defocusAngle > 0) {
            $d = Vec3::randomInUnitDisk();
            $origin = $origin->add($this->defocusU->scale($d->x))->add($this->defocusV->scale($d->y));
        }

        return new Ray($origin, $target->sub($origin));
    }
}
