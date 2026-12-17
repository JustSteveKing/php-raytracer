<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use RayTracer\Renderer;
use RayTracer\Scene\BaubleScene;
use RayTracer\Scene\CoverScene;

// Worker mode: render one band of rows into a file, then exit.
// Usage (internal): render.php --band <from> <to> <file> <width> <samples> <depth> <scene>
if (($argv[1] ?? null) === '--band') {
    [, , $from, $to, $file, $width, $samples, $depth, $scene] = $argv;

    [$camera, $world] = scene($scene, (int) $width, (int) $samples, (int) $depth);
    mt_srand(random_int(0, PHP_INT_MAX));

    $bytes = (new Renderer($camera, $world))->rows((int) $from, (int) $to);
    exit(file_put_contents($file, $bytes) === false ? 1 : 0);
}

[$script, $width, $samples, $depth, $workers, $output, $scene] = $argv + [1 => 400, 20, 10, 1, 'out.ppm', 'bauble'];

[$camera, $world] = scene($scene, (int) $width, (int) $samples, (int) $depth);

$start = hrtime(true);
$pixels = (int) $workers > 1
    ? renderInParallel($camera->width, $camera->height, (int) $workers, [(int) $width, (int) $samples, (int) $depth, $scene])
    : (new Renderer($camera, $world))->rows(0, $camera->height);
$seconds = (hrtime(true) - $start) / 1e9;

file_put_contents($output, "P6\n{$camera->width} {$camera->height}\n255\n" . $pixels);
printf("%dx%d, %d spp, depth %d, %d worker(s): %.1fs\n", $camera->width, $camera->height, $samples, $depth, $workers, $seconds);

/** @return array{\RayTracer\Camera, \RayTracer\World} */
function scene(string $name, int $width, int $samples, int $depth): array
{
    return match ($name) {
        'bauble' => BaubleScene::build($width, $samples, $depth),
        'cover' => CoverScene::build($width, $samples, $depth),
        default => throw new \InvalidArgumentException("Unknown scene [{$name}], use bauble or cover"),
    };
}

/**
 * Split the image into bands and render each one in its own PHP process.
 * Separate processes (rather than pcntl_fork) mean each worker gets its own
 * OPcache and JIT buffer, so nothing is shared between them.
 *
 * @param array{int, int, int, string} $settings
 */
function renderInParallel(int $width, int $height, int $workers, array $settings): string
{
    $workers = max(1, min($workers, $height));
    $chunk = (int) ceil($height / $workers);

    // Pass the parent's JIT settings on to every worker.
    $ini = [];
    foreach (['opcache.enable_cli', 'opcache.jit', 'opcache.jit_buffer_size'] as $key) {
        $value = ini_get($key);
        if ($value !== false && $value !== '') {
            array_push($ini, '-d', "{$key}={$value}");
        }
    }

    $children = [];
    for ($i = 0; $i < $workers; $i++) {
        $from = $i * $chunk;
        $to = min($height, $from + $chunk);
        if ($from >= $to) {
            break;
        }

        $file = tempnam(sys_get_temp_dir(), 'tile-');
        if ($file === false) {
            throw new \RuntimeException('Could not create a temporary file');
        }

        $command = [PHP_BINARY, ...$ini, __FILE__, '--band', (string) $from, (string) $to, $file, ...array_map('strval', $settings)];
        $process = proc_open($command, [], $pipes);
        if ($process === false) {
            throw new \RuntimeException('Could not start a worker process');
        }

        $children[] = ['process' => $process, 'file' => $file, 'from' => $from, 'to' => $to, 'status' => null];
    }

    // Wait for every worker, keeping the first status we see once it stops.
    do {
        $running = false;
        foreach ($children as &$child) {
            if ($child['status'] === null) {
                $status = proc_get_status($child['process']);
                if ($status['running']) {
                    $running = true;
                } else {
                    $child['status'] = $status;
                    proc_close($child['process']);
                }
            }
        }
        unset($child);

        if ($running) {
            usleep(50_000);
        }
    } while ($running);

    $failures = [];
    $pixels = '';
    /** @var array{process: resource, file: string, from: int, to: int, status: ?array} $child */
    foreach ($children as $child) {
        $status = $child['status'];
        if ($status['signaled']) {
            $failures[] = sprintf('rows %d to %d were killed by signal %d', $child['from'], $child['to'], $status['termsig']);
        } elseif ($status['exitcode'] !== 0) {
            $failures[] = sprintf('rows %d to %d exited with code %d', $child['from'], $child['to'], $status['exitcode']);
        }

        $bytes = (string) @file_get_contents($child['file']);
        @unlink($child['file']);

        $expected = 3 * $width * ($child['to'] - $child['from']);
        if (strlen($bytes) !== $expected && $failures === []) {
            $failures[] = sprintf('rows %d to %d wrote %d bytes, expected %d', $child['from'], $child['to'], strlen($bytes), $expected);
        }

        $pixels .= $bytes;
    }

    if ($failures !== []) {
        throw new \RuntimeException("Parallel render failed:\n  " . implode("\n  ", $failures));
    }

    return $pixels;
}