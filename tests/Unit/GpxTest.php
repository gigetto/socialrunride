<?php

namespace Tests\Unit;

use App\Support\Gpx;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GpxTest extends TestCase
{
    public function test_reads_track_points_and_distance(): void
    {
        $parsed = Gpx::parse(file_get_contents(__DIR__.'/../fixtures/loop.gpx'));

        $this->assertCount(4, $parsed['points']);
        $this->assertSame([51.5, -0.12], $parsed['points'][0]);
        // 1 km north + ~1 km east + 1 km south.
        $this->assertEqualsWithDelta(3.0, $parsed['distance_km'], 0.05);
    }

    public function test_reads_route_points_without_namespace(): void
    {
        $xml = '<gpx><rte><rtept lat="1" lon="1"/><rtept lat="1.01" lon="1"/></rte></gpx>';

        $this->assertCount(2, Gpx::parse($xml)['points']);
    }

    public function test_rejects_non_gpx(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Gpx::parse('not xml at all');
    }

    public function test_rejects_doctype_entities(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Gpx::parse('<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><gpx><trk><trkseg><trkpt lat="1" lon="1"/></trkseg></trk></gpx>');
    }

    public function test_thins_long_tracks(): void
    {
        $points = array_map(fn ($i) => [$i / 1000, 0.0], range(0, 4999));
        $thin = Gpx::thin($points, 800);

        $this->assertCount(800, $thin);
        $this->assertSame($points[0], $thin[0]);
        $this->assertSame($points[4999], $thin[799]);
    }
}
