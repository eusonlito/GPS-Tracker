<?php declare(strict_types=1);

namespace App\Domains\Trip\Test\Controller;

use App\Domains\AlarmNotification\Model\AlarmNotification as AlarmNotificationModel;
use App\Domains\Position\Model\Position as PositionModel;
use App\Domains\Refuel\Model\Refuel as RefuelModel;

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

    /**
     * @return void
     */
    public function testUpdatePositionDetectAndLiveUpdates(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);
        $url = $this->route(null, $trip->id);

        foreach ([0, 5, 0] as $i => $longitude) {
            $positions[] = $this->factoryCreate(PositionModel::class, [
                'trip_id' => $trip->id,
                'point' => PositionModel::pointFromLatitudeLongitude(40, $longitude),
                'date_utc_at' => '2026-01-01 10:0'.$i.':00',
            ]);
        }

        $this->postJson($url, $this->action('updatePositionDetect'))
            ->assertOk()->assertJsonCount(1, 'candidates')
            ->assertJsonPath('candidates.0.id', $positions[1]->id)
            ->assertJsonStructure(['candidates' => [['evidence']]]);
        $this->getJson($url.'?id_from='.$positions[1]->id)
            ->assertOk()->assertJsonCount(1, 'positions')
            ->assertJsonPath('positions.0.id', $positions[2]->id);

        [$other] = $this->createUserVehicleDeviceRow();
        $this->auth($other);
        $this->postJson($url, $this->action('updatePositionDetect'))->assertNotFound();
        $this->postJson($url, $this->action('updatePositionPreview') + ['position_ids' => [$positions[1]->id]])->assertNotFound();
    }

    /**
     * @return void
     */
    public function testPreviewAndDeleteSelection(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);
        $url = $this->route(null, $trip->id);
        $positions = [];

        foreach ([1, 5, 6, 2] as $i => $longitude) {
            $positions[] = $this->factoryCreate(PositionModel::class, [
                'trip_id' => $trip->id,
                'point' => PositionModel::pointFromLatitudeLongitude(40, $longitude),
                'date_at' => '2026-01-01 10:0'.$i.':00',
                'date_utc_at' => '2026-01-01 10:0'.$i.':00',
            ]);
        }

        $ids = [$positions[1]->id, $positions[2]->id];
        $selection = ['position_ids' => $ids];
        $refuel = $this->factoryCreate(RefuelModel::class, ['position_id' => $ids[0]]);
        $notification = $this->factoryCreate(AlarmNotificationModel::class, ['position_id' => $ids[1], 'trip_id' => $trip->id]);
        $preview = $this->postJson($url, $this->action('updatePositionPreview') + $selection)
            ->assertOk()->assertJsonPath('refuels', 1)->assertJsonPath('notifications', 1)->json();

        $this->assertSame(4, $trip->positions()->count());
        $this->post($url, $this->action('updatePositionDelete') + $selection + ['review' => $preview['review']])
            ->assertRedirect($url);
        $this->assertSame(2, $trip->positions()->count());
        $this->assertSame($preview['after'], helper()->unitDistanceHuman($trip->refresh()->distance));
        $this->assertSame(180, $trip->time);
        $this->assertNull($refuel->refresh()->position_id);
        $this->assertNull($notification->refresh()->position_id);

        $this->post($url, $this->action('updatePositionDelete') + ['position_ids' => [$positions[0]->id, $positions[3]->id]])
            ->assertRedirect($url);
        $this->assertSame(0, $trip->refresh()->distance);
        $this->assertSame(0, $trip->time);
    }

    /**
     * @return void
     */
    public function testPreviewChangedAndForeignSelection(): void
    {
        [$user, , , $trip] = $this->createUserVehicleDeviceRow();
        $this->auth($user);
        $url = $this->route(null, $trip->id);
        $position = $this->factoryCreate(PositionModel::class, ['trip_id' => $trip->id]);
        $selection = ['position_ids' => [$position->id]];
        $review = $this->postJson($url, $this->action('updatePositionPreview') + $selection)->assertOk()->json('review');

        $this->factoryCreate(PositionModel::class, ['trip_id' => $trip->id]);
        $this->post($url, $this->action('updatePositionDelete') + $selection + ['review' => $review]);
        $this->assertSame(2, $trip->positions()->count());

        $other = $this->factoryCreate();
        $foreign = $this->factoryCreate(PositionModel::class, ['trip_id' => $other->id]);
        $this->postJson($url, $this->action('updatePositionPreview') + ['position_ids' => [$foreign->id]])->assertStatus(422);
    }

    /**
     * @return string
     */
    protected function routeToController(): string
    {
        return $this->routeFactoryCreateModel();
    }
}
