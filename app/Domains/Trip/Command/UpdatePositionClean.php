<?php declare(strict_types=1);

namespace App\Domains\Trip\Command;

use App\Domains\Trip\Validate\UpdatePositionDetect;

class UpdatePositionClean extends CommandAbstract
{
    protected $signature = 'trip:update:position:clean
        {--id= : Trip ID}
        {--device_id= : Device ID}
        {--start_at= : First candidate date or timestamp (UTC, inclusive)}
        {--end_at= : Last candidate date or timestamp (UTC, inclusive)}
        {--max_speed='.UpdatePositionDetect::MAX_SPEED.' : Maximum speed in km/h}
        {--max_distance='.UpdatePositionDetect::MAX_DISTANCE.' : Maximum distance in km}
        {--delete : Delete detected outlier positions}';

    protected $description = 'Detect and optionally remove isolated GPS outlier positions from trips';

    public function handle(): void
    {
        $this->info('[START]');

        $this->request = $this->requestWithOptions();

        $this->outputReport($this->factory()->action()->updatePositionClean());

        $this->info('[END]');
    }

    protected function outputReport(array $report): void
    {
        $total = 0;

        foreach ($report as $entry) {
            $total += $this->outputTrip($entry);
        }

        $this->info(sprintf('Reported %d candidates', $total));
    }

    protected function outputTrip(array $entry): int
    {
        $count = count($entry['candidates']);

        $this->info(sprintf(
            'Trip %d: %d candidates, refuels=%d, notifications=%d',
            $entry['trip_id'],
            $count,
            $entry['refuels'],
            $entry['notifications'],
        ));

        foreach ($entry['candidates'] as $candidate) {
            $this->outputCandidate($candidate);
        }

        if ($entry['deleted']) {
            $this->info(sprintf('Trip %d: deleted %d positions', $entry['trip_id'], $entry['deleted']));
        }

        return $count;
    }

    protected function outputCandidate(array $candidate): void
    {
        $this->info(sprintf(
            'Position %d: jump %.1f m in %d s, A-C %.1f m',
            $candidate['id'],
            $candidate['distance'],
            $candidate['seconds'],
            $candidate['return_distance'],
        ));
    }
}
