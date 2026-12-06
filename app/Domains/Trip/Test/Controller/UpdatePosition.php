<?php declare(strict_types=1);

namespace App\Domains\Trip\Test\Controller;

use App\Domains\AlarmNotification\Model\AlarmNotification as AlarmNotificationModel;
use App\Domains\Position\Model\Position as PositionModel;
use App\Domains\Refuel\Model\Refuel as RefuelModel;
use App\Domains\Trip\Model\Trip as Model;

class UpdatePosition extends ControllerAbstract
{
    /**
     * @var string
     */
    protected string $route = 'trip.update.position';

    /**
     * @var string
     */
    protected string $action = 'updatePositionCreate';

    /**
     * @return void
     */
    public function testGetGuestUnauthorizedFail(): void
    {
        $this->getGuestUnauthorizedFail();
    }

    /**
     * @return void
     */
    public function testPostGuestUnauthorizedFail(): void
    {
        $this->postGuestUnauthorizedFail();
    }

    /**
     * @return void
     */
    public function testGetAuthSuccess(): void
    {
        $this->getAuthSuccess();
    }

    /**
     * @return void
     */
    public function testPostAuthSuccess(): void
    {
        $this->postAuthSuccess();
    }

    public function testLiveUpdatesAndDetectLink(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);

        $url = $this->route(null, $trip->id);
        $positions = $this->createPositions($trip, [0, 5, 0]);

        $this->get($url)
            ->assertOk()
            ->assertSee(route('trip.update.position.detect', $trip->id));

        $this->getJson($url.'?id_from='.$positions[1]->id)
            ->assertOk()
            ->assertJsonCount(1, 'positions')
            ->assertJsonPath('positions.0.id', $positions[2]->id);
    }

    public function testDeleteSelectionUpdatesTripAndRelations(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);

        $url = $this->route(null, $trip->id);
        $positions = $this->createPositions($trip, [1, 5, 6, 2]);
        $ids = [$positions[1]->id, $positions[2]->id];

        $refuel = $this->factoryCreate(RefuelModel::class, ['position_id' => $ids[0]]);
        $notification = $this->factoryCreate(AlarmNotificationModel::class, [
            'position_id' => $ids[1],
            'trip_id' => $trip->id,
        ]);

        $this->post($url, $this->action('updatePositionDelete') + ['position_ids' => $ids])
            ->assertRedirect($url);

        $this->assertSame(2, $trip->positions()->count());
        $this->assertSame(180, $trip->refresh()->time);
        $this->assertGreaterThan(0, $trip->distance);
        $this->assertNull($refuel->refresh()->position_id);
        $this->assertNull($notification->refresh()->position_id);

        $this->post($url, $this->action('updatePositionDelete') + ['position_ids' => [$positions[0]->id, $positions[3]->id]])
            ->assertRedirect($url);

        $this->assertSame(0, $trip->positions()->count());
        $this->assertSame(0, $trip->refresh()->distance);
        $this->assertSame(0, $trip->time);
    }

    public function testDeleteRejectsForeignPositionIds(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);

        $url = $this->route(null, $trip->id);
        $own = $this->factoryCreate(PositionModel::class, ['trip_id' => $trip->id]);
        $other_trip = $this->factoryCreate();
        $foreign = $this->factoryCreate(PositionModel::class, ['trip_id' => $other_trip->id]);

        $this->post($url, $this->action('updatePositionDelete') + ['position_ids' => [$foreign->id]])
            ->assertStatus(422);

        $this->assertSame(1, $trip->positions()->count());
        $this->assertNotNull($own->fresh());
        $this->assertNotNull($foreign->fresh());
    }

    protected function createPositions(Model $trip, array $longitudes): array
    {
        $positions = [];

        foreach ($longitudes as $index => $longitude) {
            $positions[] = $this->factoryCreate(PositionModel::class, [
                'trip_id' => $trip->id,
                'point' => PositionModel::pointFromLatitudeLongitude(40, $longitude),
                'date_at' => '2026-01-01 10:0'.$index.':00',
                'date_utc_at' => '2026-01-01 10:0'.$index.':00',
            ]);
        }

        return $positions;
    }

    /**
     * @return string
     */
    protected function routeToController(): string
    {
        return $this->routeFactoryCreateModel();
    }
}
