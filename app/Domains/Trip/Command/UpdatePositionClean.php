<?php declare(strict_types=1);

namespace App\Domains\Trip\Command;

use App\Domains\Trip\Model\Trip as Model;
use App\Domains\Trip\Validate\UpdatePositionDetect;
use App\Exceptions\ValidatorException;

class UpdatePositionClean extends CommandAbstract
{
    /**
     * @var string
     */
    protected $signature = 'trip:update:position:clean
        {--id= : Trip ID}
        {--device_id= : Device ID}
        {--start_at= : First candidate date or timestamp (UTC, inclusive)}
        {--end_at= : Last candidate date or timestamp (UTC, inclusive)}
        {--max_speed='.UpdatePositionDetect::MAX_SPEED.' : Maximum speed in km/h}
        {--max_distance='.UpdatePositionDetect::MAX_DISTANCE.' : Maximum distance in km}
        {--delete : Delete reported positions that still qualify}';

    /**
     * @var string
     */
    protected $description = 'Report isolated GPS jumps and their linked records';

    /**
     * @return void
     */
    public function handle(): void
    {
        $this->info('[START]');
        $request = $this->requestWithOptions();

        $this->checkValues();
        $id = $this->scopeId('id');
        $device_id = $this->scopeId('device_id');
        $data = $this->factory()->validate($request->input())->updatePositionDetect();

        if ($this->option('delete') && !$id && !$device_id) {
            throw new ValidatorException('--delete requires --id or --device_id');
        }

        $trips = Model::query()->whenId($id)->whenDeviceId($device_id);
        $count = 0;

        foreach ($trips->lazyById() as $trip) {
            $count += $this->report($trip, $data);
        }

        $this->info(sprintf('Reported %d candidates', $count));
        $this->info('[END]');
    }

    /**
     * @return void
     */
    protected function checkValues(): void
    {
        foreach (['id', 'device_id', 'start_at', 'end_at', 'max_speed', 'max_distance'] as $name) {
            if ($this->input->hasParameterOption('--'.$name) && (trim((string)$this->option($name)) === '')) {
                throw new ValidatorException('Missing value for --'.$name);
            }
        }
    }

    /**
     * @param \App\Domains\Trip\Model\Trip $trip
     * @param array $data
     *
     * @return int
     */
    protected function report(Model $trip, array $data): int
    {
        $candidates = $this->action($trip, $data)->updatePositionDetect();

        if (empty($candidates)) {
            return 0;
        }

        $ids = array_column($candidates, 'id');
        $preview = $this->action($trip, ['position_ids' => $ids])->updatePositionPreview();

        $this->info(sprintf(
            'Trip %d: %d candidates, refuels=%d, notifications=%d, distance=%d -> %d m',
            $trip->id,
            count($ids),
            $preview['refuels'],
            $preview['notifications'],
            $preview['before'],
            $preview['after']
        ));

        foreach ($candidates as $candidate) {
            $this->info(sprintf(
                'Position %d: jump %.1f m in %d s, A-C %.1f m',
                $candidate['id'],
                $candidate['distance'],
                $candidate['seconds'],
                $candidate['return_distance']
            ));
        }

        if ($this->option('delete')) {
            $deleted = $this->action($trip, $data + ['position_ids' => $ids])->updatePositionClean();
            $this->info(sprintf('Trip %d: deleted %d reviewed positions', $trip->id, $deleted));
        }

        return count($ids);
    }

    /**
     * @param string $name
     *
     * @return ?int
     */
    protected function scopeId(string $name): ?int
    {
        $value = $this->option($name);

        if ($value === null) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false) {
            throw new ValidatorException('--'.$name.' requires a positive integer');
        }

        return $id;
    }
}
