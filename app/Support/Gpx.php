<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Minimal GPX reader: pulls track or route points out of a GPX file,
 * measures the distance and thins the line so it stays light to store and draw.
 */
class Gpx
{
    public const MAX_POINTS = 800;

    /**
     * @return array{points: list<array{0: float, 1: float}>, distance_km: float}
     */
    public static function parse(string $xml): array
    {
        if (trim($xml) === '' || stripos($xml, '<!DOCTYPE') !== false) {
            throw new InvalidArgumentException('That file is not a valid GPX file.');
        }

        $previous = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, options: LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($doc === false) {
            throw new InvalidArgumentException('That file is not a valid GPX file.');
        }

        // local-name() so files with or without the GPX namespace both work.
        $nodes = $doc->xpath('//*[local-name()="trkpt"]') ?: [];
        if ($nodes === []) {
            $nodes = $doc->xpath('//*[local-name()="rtept"]') ?: [];
        }

        $points = [];
        foreach ($nodes as $node) {
            $lat = (float) $node['lat'];
            $lng = (float) $node['lon'];
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ((string) $node['lat'] === '')) {
                continue;
            }
            $points[] = [round($lat, 6), round($lng, 6)];
        }

        if (count($points) < 2) {
            throw new InvalidArgumentException('That GPX file has no route or track points.');
        }

        $distance = 0.0;
        for ($i = 1, $n = count($points); $i < $n; $i++) {
            $distance += Geo::distanceKm($points[$i - 1][0], $points[$i - 1][1], $points[$i][0], $points[$i][1]);
        }

        return [
            'points' => self::thin($points, self::MAX_POINTS),
            'distance_km' => round($distance, 2),
        ];
    }

    /**
     * Keep every Nth point (plus the last) so the line has at most $max points.
     *
     * @param  list<array{0: float, 1: float}>  $points
     * @return list<array{0: float, 1: float}>
     */
    public static function thin(array $points, int $max): array
    {
        $n = count($points);
        if ($n <= $max) {
            return $points;
        }

        $step = $n / ($max - 1);
        $out = [];
        for ($i = 0; $i < $max - 1; $i++) {
            $out[] = $points[(int) floor($i * $step)];
        }
        $out[] = $points[$n - 1];

        return $out;
    }
}
