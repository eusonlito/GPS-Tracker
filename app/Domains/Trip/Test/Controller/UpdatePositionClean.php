<?php declare(strict_types=1);

namespace App\Domains\Trip\Test\Controller;

use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use App\Domains\AlarmNotification\Model\AlarmNotification as AlarmNotificationModel;
use App\Domains\Position\Model\Position as PositionModel;
use App\Domains\Refuel\Model\Refuel as RefuelModel;
use App\Domains\Trip\Model\Trip as Model;
use App\Exceptions\ValidatorException;

class UpdatePositionClean extends ControllerAbstract
{
    public function testDetectUsesUtcNeighborsAndReportsMetrics(): void
    {
        $trip = Model::factory()->create();
        $spike = $this->createPosition($trip, 60, 1);

        $this->createPosition($trip, 120, 0.01);
        $this->createPosition($trip, 0, 0);

        $data = [
            'start_at' => $spike->date_utc_at,
            'end_at' => $spike->date_utc_at,
        ];

        $found = $this->factory(row: $trip)->action($data)->updatePositionDetect();

        $this->assertCount(1, $found);
        $this->assertSame(['id', 'distance', 'seconds', 'speed', 'return_distance'], array_keys($found[0]));
        $this->assertSame($spike->id, $found[0]['id']);
        $this->assertSame(60, $found[0]['seconds']);
        $this->assertEqualsWithDelta(111319, $found[0]['distance'], 2);
        $this->assertEqualsWithDelta(1113, $found[0]['return_distance'], 2);

        $after = ['start_at' => '2025-01-01 00:01:01'];

        $this->assertSame([], $this->factory(row: $trip)->action($after)->updatePositionDetect());
    }

    public function testAdjacentCandidatesDisqualifyEachOtherAcrossEitherBoundary(): void
    {
        $trip = Model::factory()->create();

        $this->createPosition($trip, 0, 0);
        $second = $this->createPosition($trip, 60, 1);
        $third = $this->createPosition($trip, 120, 0);
        $this->createPosition($trip, 180, 1);

        $ranges = [
            [],
            ['end_at' => $second->date_utc_at],
            ['start_at' => $third->date_utc_at],
        ];

        foreach ($ranges as $data) {
            $this->assertSame([], $this->factory(row: $trip)->action($data)->updatePositionDetect());
        }
    }

    public static function tracks(): array
    {
        return [
            'distance alone' => [[0, 3600, 7200], [0, 1, 0], [], true],
            'speed alone' => [[0, 60, 120], [0, 0.1, 0], [], true],
            'custom speed allows both legs' => [[0, 60, 120], [0, 0.1, 0], ['max_speed' => 1000], false],
            'custom distance flags both legs' => [[0, 3600, 7200], [0, 0.1, 0], ['max_distance' => 10], true],
            'onward leg is ordinary' => [[0, 60, 7200], [0, 0.1, 0], [], false],
            'direct leg is too far' => [[0, 3600, 7200], [0, 5, 0.5], [], false],
            'direct leg is too fast' => [[0, 1, 2], [0, 1, 0.01], [], false],
            'direct leg exceeds ten percent' => [[0, 3600, 7200], [0, 1, 0.25], [], false],
            'equal times' => [[0, 60, 60], [0, 1, 0], [], false],
        ];
    }

    #[DataProvider('tracks')]
    public function testLegLimits(array $times, array $longitudes, array $data, bool $expected): void
    {
        $trip = Model::factory()->create();
        $positions = [];

        foreach ($times as $index => $time) {
            $positions[] = $this->createPosition($trip, $time, $longitudes[$index]);
        }

        $found = $this->factory(row: $trip)->action($data)->updatePositionDetect();

        $this->assertSame($expected ? [$positions[1]->id] : [], array_column($found, 'id'));
    }

    public function testCommandReportsLinkedRecordsAndDeleteHonorsScope(): void
    {
        $trip = Model::factory()->create();
        $other = Model::factory()->create(['device_id' => $this->createDevice()->id]);
        $spikes = [];

        foreach ([$trip, $other] as $row) {
            $this->createPosition($row, 0, 0);
            $spikes[] = $this->createPosition($row, 60, 1);
            $this->createPosition($row, 120, 0);
        }

        RefuelModel::factory()->create(['position_id' => $spikes[0]->id]);
        AlarmNotificationModel::factory()->create([
            'position_id' => $spikes[0]->id,
            'trip_id' => $trip->id,
        ]);

        $this->assertSame(0, Artisan::call('trip:update:position:clean'));

        $output = Artisan::output();

        $this->assertStringContainsString('Position '.$spikes[0]->id.': jump', $output);
        $this->assertStringContainsString('Position '.$spikes[1]->id.': jump', $output);
        $this->assertStringContainsString('refuels=1, notifications=1', $output);
        $this->assertSame(3, $trip->positions()->count());

        $this->assertSame(0, Artisan::call('trip:update:position:clean', [
            '--device_id' => $trip->device_id,
            '--delete' => true,
        ]));

        $this->assertNull($spikes[0]->fresh());
        $this->assertSame(2, $trip->positions()->count());
        $this->assertSame(3, $other->positions()->count());
    }

    public function testCommandFiltersByDateRange(): void
    {
        $old_trip = Model::factory()->create();
        $recent_trip = Model::factory()->create();

        $this->createPosition($old_trip, 0, 0, 1704067200);
        $old_spike = $this->createPosition($old_trip, 60, 1, 1704067200);
        $this->createPosition($old_trip, 120, 0, 1704067200);

        $this->createPosition($recent_trip, 0, 0, 1735689600);
        $recent_spike = $this->createPosition($recent_trip, 60, 1, 1735689600);
        $this->createPosition($recent_trip, 120, 0, 1735689600);

        $this->assertSame(0, Artisan::call('trip:update:position:clean', [
            '--start_at' => '2025-01-01',
            '--end_at' => '2025-01-01',
        ]));

        $output = Artisan::output();

        $this->assertStringNotContainsString('Position '.$old_spike->id.': jump', $output);
        $this->assertStringContainsString('Position '.$recent_spike->id.': jump', $output);
    }

    public static function invalidOptions(): array
    {
        return [
            [['--delete' => true]],
            [['--id' => '0', '--delete' => true]],
            [['--device_id' => 'invalid']],
            [['--id' => 999999, '--max_speed' => 0]],
            [['--id' => 999999, '--max_distance' => -1]],
            [['--id' => 999999, '--max_speed' => '1e-500']],
            [['--id' => 999999, '--max_distance' => '1e500']],
            [['--id' => 999999, '--start_at' => '2025-02-31']],
            [['--id' => 999999, '--start_at' => '2025-02-02', '--end_at' => '2025-02-01']],
        ];
    }

    #[DataProvider('invalidOptions')]
    public function testInvalidOptionsFail(array $options): void
    {
        $this->expectException(ValidatorException::class);

        Artisan::call('trip:update:position:clean', $options);
    }

    protected function createPosition(Model $trip, int $seconds, float $longitude, int $base = 1735689600): PositionModel
    {
        return PositionModel::factory()->create([
            'trip_id' => $trip->id,
            'device_id' => $trip->device_id,
            'point' => PositionModel::pointFromLatitudeLongitude(0, $longitude),
            'date_utc_at' => gmdate('Y-m-d H:i:s', $base + $seconds),
        ]);
    }
}
