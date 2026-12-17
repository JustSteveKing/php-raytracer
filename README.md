# PHP Ray Tracer

A ray tracer written in pure PHP. No C extensions, no GPU, just vector maths and a CPU that's happy to work for a while.

![Glass, red and gold baubles on snow, rendered in pure PHP](docs/hero.png)

It started life as the code behind the PHP Architect feature "Rendering the Cover: Building a Ray Tracer in Pure PHP", and the scene it renders out of the box is a set of glass and metal baubles sitting in the snow.

## What it does

- Spheres, with diffuse, metal and glass materials
- Anti-aliasing and depth of field
- Output as binary PPM, with a small script to convert to PNG
- Parallel rendering across CPU cores using `pcntl_fork()`

The approach follows Peter Shirley's free book [Ray Tracing in One Weekend](https://raytracing.github.io/books/RayTracingInOneWeekend.html). If you want the derivations behind the maths, that's the place to go.

## Requirements

- PHP 8.2 or newer
- The `gd` extension, for PNG conversion
- The `pcntl` extension, for parallel rendering. It only works on Unix-like systems, so on Windows run it under WSL
- Composer

Check what you have with `php -m`.

## Getting started

```bash
git clone https://github.com/juststeveking/php-raytracer.git
cd php-raytracer
composer install
```

There are no dependencies to install, so `composer install` is only generating the autoloader.

## Rendering

```bash
php bin/render.php [width] [samples] [depth] [workers] [output]
```

| Argument | What it controls | Default |
| --- | --- | --- |
| `width` | Image width in pixels. Height follows from the 16:9 aspect ratio | `400` |
| `samples` | Rays per pixel. More samples means less grain and a longer wait | `20` |
| `depth` | Maximum number of bounces per ray | `10` |
| `workers` | Number of processes to render with | `1` |
| `output` | Where to write the PPM file | `out.ppm` |

A quick render to check everything works:

```bash
php bin/render.php 320 10 10 2 out.ppm
php bin/ppm2png.php out.ppm out.png
```

The script prints the size, settings and how long the render took once it's done.

## Make it faster with the JIT

This is pure number crunching, which is exactly what PHP's JIT is good at, but it's very likely switched off on your machine. OPcache isn't enabled on the CLI by default, and from PHP 8.4 the JIT itself defaults to disabled. Turn it on for the run:

```bash
php -d opcache.enable_cli=1 \
    -d opcache.jit=tracing \
    -d opcache.jit_buffer_size=64M \
    bin/render.php 320 10 10 2 out.ppm
```

Set `workers` to the number of cores you have. Each worker renders a horizontal band of the image and the bands get stitched back together at the end. Bands with glass in them take far longer than bands of empty sky, so don't expect a perfect speed-up per core.

## Project layout

```txt
bin/
  render.php       Entry point, including the parallel renderer
  ppm2png.php      Converts PPM output to PNG with GD
src/
  Vec3.php         Immutable vector, used for points, directions and colours
  Ray.php          Origin and direction
  Hit.php          Where a ray struck something
  Sphere.php       Ray and sphere intersection
  World.php        Finds the nearest hit across every object
  Camera.php       Viewport, anti-aliasing and depth of field
  Renderer.php     Follows each ray's bounces and writes pixels
  Random.php       Random floats in a range
  Material/        Diffuse, Metal and Glass, plus the Material contract
  Scene/           BaubleScene, the default scene
```

## Making your own scene

Copy `src/Scene/BaubleScene.php`, change what it adds to the `World` and where the `Camera` points, then swap it in at the top of `bin/render.php`. Every object is a `Sphere` with a position, a radius and a material:

```php
$world->add(new Sphere(new Vec3(0, 1, 0), 1.0, new Glass(1.5)));
$world->add(new Sphere(new Vec3(2, 1, 0), 1.0, new Metal(new Vec3(0.8, 0.6, 0.2), 0.1)));
$world->add(new Sphere(new Vec3(-2, 1, 0), 1.0, new Diffuse(new Vec3(0.1, 0.4, 0.8))));
```

The scene seeds the random generator with a fixed value, so the same settings always give you the same layout. Change the seed for a different arrangement of the small baubles.

## Where to take it next

Every ray still tests every sphere, which is where most of the time goes in bigger scenes. A bounding volume hierarchy would be the next big win, and it's where the second book in Shirley's series, Ray Tracing: The Next Week, picks up. Lights, textures and triangle meshes are all in there too.

If you render something with it, I'd love to see it.

## Licence

MIT. See [LICENSE](LICENSE).