<?php declare(strict_types=1);

namespace App\Domains\Trip\Test\Controller;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use App\Domains\AlarmNotification\Model\AlarmNotification as AlarmNotificationModel;
use App\Domains\Position\Model\Position as PositionModel;
use App\Domains\Refuel\Model\Refuel as RefuelModel;
use App\Domains\Trip\Model\Trip as Model;
use App\Exceptions\ValidatorException;

class UpdatePositionClean extends ControllerAbstract
{
    public function testDetectUsesUtcNeighborsAndReportsMetersAndSeconds(): void
    {
        $trip = Model::factory()->create();
        $b = $this->position($trip, 60, 1);
        $this->position($trip, 120, 0.01);
        $this->position($trip, 0, 0);

        $data = ['start_at' => $b->date_utc_at, 'end_at' => $b->date_utc_at];
        $found = $this->factory(row: $trip)->action($data)->updatePositionDetect();

        $this->assertCount(1, $found);
        $this->assertSame(['id', 'distance', 'seconds', 'return_distance'], array_keys($found[0]));
        $this->assertSame($b->id, $found[0]['id']);
        $this->assertSame(60, $found[0]['seconds']);
        $this->assertEqualsWithDelta(111319, $found[0]['distance'], 2);
        $this->assertEqualsWithDelta(1113, $found[0]['return_distance'], 2);
        $after = ['start_at' => '2025-01-01 00:01:01'];
        $this->assertSame([], $this->factory(row: $trip)->action($after)->updatePositionDetect());
    }

    public function testAdjacentCandidatesDisqualifyEachOtherAcrossEitherBoundary(): void
    {
        $trip = Model::factory()->create();
        $this->position($trip, 0, 0);
        $b = $this->position($trip, 60, 1);
        $c = $this->position($trip, 120, 0);
        $this->position($trip, 180, 1);

        foreach ([[], ['end_at' => $b->date_utc_at], ['start_at' => $c->date_utc_at]] as $data) {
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

        foreach ($times as $index => $time) {
            $positions[] = $this->position($trip, $time, $longitudes[$index]);
        }

        $found = $this->factory(row: $trip)->action($data)->updatePositionDetect();
        $this->assertSame($expected ? [$positions[1]->id] : [], array_column($found, 'id'));
    }

    public function testReportIncludesLinkedRecordsAndDeleteHonorsScope(): void
    {
        $trip = Model::factory()->create();
        $other = Model::factory()->create(['device_id' => $this->createDevice()->id]);

        foreach ([$trip, $other] as $row) {
            $this->position($row, 0, 0);
            $spikes[] = $this->position($row, 60, 1);
            $this->position($row, 120, 0);
        }

        RefuelModel::factory()->create(['position_id' => $spikes[0]->id]);
        AlarmNotificationModel::factory()->create(['position_id' => $spikes[0]->id, 'trip_id' => $trip->id]);

        $this->assertSame(0, Artisan::call('trip:update:position:clean'));
        $output = Artisan::output();
        $this->assertStringContainsString('Position '.$spikes[0]->id.': jump', $output);
        $this->assertStringContainsString('Position '.$spikes[1]->id.': jump', $output);
        $this->assertStringContainsString('refuels=1, notifications=1', $output);
        $this->assertSame(3, $trip->positions()->count());

        $this->assertSame(0, Artisan::call('trip:update:position:clean', ['--device_id' => $trip->device_id, '--delete' => true]));
        $this->assertNull($spikes[0]->fresh());
        $this->assertSame(2, $trip->positions()->count());
        $this->assertSame(3, $other->positions()->count());
    }

    /**
     * @return void
     */
    public function testCleanSkipsTripMovedToAnotherDeviceAfterReview(): void
    {
        $trip = Model::factory()->create();
        $this->position($trip, 0, 0);
        $spike = $this->position($trip, 60, 1);
        $this->position($trip, 120, 0);

        Model::query()->byId($trip->id)->update(['device_id' => $this->createDevice()->id]);
        $deleted = $this->factory(row: $trip)->action(['position_ids' => [$spike->id]])->updatePositionClean();

        $this->assertSame(0, $deleted);
        $this->assertSame(3, $trip->positions()->count());
    }

    public function testDeleteRechecksReviewedIdsUnderTripLock(): void
    {
        $trip = Model::factory()->create();

        foreach ([0, 1, 0, 0, 0, 0] as $index => $longitude) {
            $positions[] = $this->position($trip, $index * 60, $longitude);
        }

        $changed = false;
        $level = DB::transactionLevel();

        DB::listen(function (QueryExecuted $query) use ($positions, $level, &$changed) {
            if ($changed || !str_contains($query->sql, 'from `trip`') || !str_contains($query->sql, 'for update')) {
                return;
            }

            $changed = true;
            $this->assertGreaterThan($level, DB::transactionLevel());
            $positions[1]->update(['point' => PositionModel::pointFromLatitudeLongitude(0, 0)]);
            $positions[4]->update(['point' => PositionModel::pointFromLatitudeLongitude(0, 1)]);
        });

        $this->assertSame(0, Artisan::call('trip:update:position:clean', ['--id' => $trip->id, '--delete' => true]));
        $this->assertTrue($changed);
        $this->assertSame(6, $trip->positions()->count());
        $this->assertStringContainsString('deleted 0 reviewed positions', Artisan::output());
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
    public function testInvalidOptionsFailEvenWithoutMatchingTrips(array $options): void
    {
        $this->expectException(ValidatorException::class);
        Artisan::call('trip:update:position:clean', $options);
    }

    protected function position(Model $trip, int $seconds, float $longitude): PositionModel
    {
        return PositionModel::factory()->create([
            'trip_id' => $trip->id,
            'device_id' => $trip->device_id,
            'point' => PositionModel::pointFromLatitudeLongitude(0, $longitude),
            'date_utc_at' => gmdate('Y-m-d H:i:s', 1735689600 + $seconds),
        ]);
    }
}
