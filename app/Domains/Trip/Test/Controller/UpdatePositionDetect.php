<?php declare(strict_types=1);

namespace App\Domains\Trip\Test\Controller;

use App\Domains\AlarmNotification\Model\AlarmNotification as AlarmNotificationModel;
use App\Domains\Position\Model\Position as PositionModel;
use App\Domains\Refuel\Model\Refuel as RefuelModel;
use App\Domains\Trip\Model\Trip as Model;

class UpdatePositionDetect extends ControllerAbstract
{
    protected string $route = 'trip.update.position.detect';

    protected string $action = 'updatePositionDelete';

    public function testGetGuestUnauthorizedFail(): void
    {
        $this->getGuestUnauthorizedFail();
    }

    public function testPostGuestUnauthorizedFail(): void
    {
        $this->postGuestUnauthorizedFail();
    }

    public function testGetAuthSuccess(): void
    {
        $this->getAuthSuccess();
    }

    public function testDetectListsCandidatesAndHonorsThresholds(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);

        $url = $this->route(null, $trip->id);
        $positions = $this->createPositions($trip, [0, 5, 0]);

        $this->get($url)
            ->assertOk()
            ->assertSee('value="'.$positions[1]->id.'"', false)
            ->assertDontSee('value="'.$positions[0]->id.'"', false)
            ->assertDontSee('value="'.$positions[2]->id.'"', false);

        $this->get($url.'?max_speed=50000&max_distance=1000')
            ->assertOk()
            ->assertDontSee('value="'.$positions[1]->id.'"', false)
            ->assertSee(__('trip-update-position-detect.empty'));
    }

    public function testDetectPermissions(): void
    {
        [$owner, , , $trip] = $this->createUserVehicleDeviceRow();
        $positions = $this->createPositions($trip, [0, 5, 0]);
        $url = $this->route(null, $trip->id);

        [$other_user] = $this->createUserVehicleDeviceRow();
        $this->auth($other_user);

        $this->get($url)
            ->assertNotFound();

        $other_user->fill([
            'admin' => true,
            'admin_mode' => true,
            'manager' => false,
            'manager_mode' => false,
        ]);
        $other_user->save();
        $this->auth($other_user);

        $this->get($url)
            ->assertNotFound();

        $other_user->fill([
            'manager' => true,
            'manager_mode' => true,
        ]);
        $other_user->save();
        $this->auth($other_user);

        $this->get($url)
            ->assertOk()
            ->assertSee('value="'.$positions[1]->id.'"', false);

        $this->assertNotSame($owner->id, $other_user->id);
    }

    public function testPostDeletesCandidatesAndRecalculatesTrip(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);

        $url = $this->route(null, $trip->id);
        $positions = $this->createPositions($trip, [0, 5, 0]);
        $spike = $positions[1];

        $refuel = $this->factoryCreate(RefuelModel::class, ['position_id' => $spike->id]);
        $notification = $this->factoryCreate(AlarmNotificationModel::class, [
            'position_id' => $spike->id,
            'trip_id' => $trip->id,
        ]);

        $this->post($url, $this->action('updatePositionDelete') + ['position_ids' => [$spike->id]])
            ->assertRedirect($url);

        $this->assertNull($spike->fresh());
        $this->assertSame(2, $trip->positions()->count());
        $this->assertSame(120, $trip->refresh()->time);
        $this->assertSame(0, $trip->distance);
        $this->assertNull($refuel->refresh()->position_id);
        $this->assertNull($notification->refresh()->position_id);
    }

    public function testPostRejectsForeignPositionIds(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);

        $url = $this->route(null, $trip->id);
        $other_trip = $this->factoryCreate();
        $foreign = $this->factoryCreate(PositionModel::class, ['trip_id' => $other_trip->id]);

        $this->post($url, $this->action('updatePositionDelete') + ['position_ids' => [$foreign->id]])
            ->assertStatus(422);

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

    protected function routeToController(): string
    {
        return $this->routeFactoryCreateModel();
    }
}
