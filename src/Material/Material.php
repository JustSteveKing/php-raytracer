<?php

declare(strict_types=1);

namespace RayTracer\Material;

use RayTracer\Hit;
use RayTracer\Ray;

interface Material
{
    public function scatter(Ray $in, Hit $hit): ?Scatter;
}
