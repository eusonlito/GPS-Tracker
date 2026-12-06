<?php declare(strict_types=1);

namespace App\Domains\Trip\Action;

use Illuminate\Support\LazyCollection;
use App\Domains\Position\Model\Position as PositionModel;

class UpdatePositionDetect extends ActionAbstract
{
    protected array $candidates = [];

    protected ?int $lastCandidate = null;

    protected ?PositionModel $first = null;

    protected ?PositionModel $second = null;

    public function handle(): array
    {
        $this->iterate();

        return array_values($this->candidates);
    }

    protected function iterate(): void
    {
        foreach ($this->positions() as $index => $position) {
            $this->process($index, $position);
        }
    }

    protected function positions(): LazyCollection
    {
        return PositionModel::query()
            ->byTripId($this->row->id)
            ->selectRelated()
            ->orderByFirst()
            ->cursor();
    }

    protected function process(int $index, PositionModel $position): void
    {
        if ($this->first && $this->second) {
            $this->evaluate($index, $this->first, $this->second, $position);
        }

        $this->first = $this->second;
        $this->second = $position;
    }

    protected function evaluate(int $index, PositionModel $first, PositionModel $second, PositionModel $third): void
    {
        $candidate = $this->candidate($first, $second, $third);

        if (empty($candidate)) {
            return;
        }

        if ($this->lastCandidate === ($index - 1)) {
            unset($this->candidates[$this->lastCandidate]);
        } elseif ($this->inRange($second->date_utc_at)) {
            $this->candidates[$index] = $candidate;
        }

        $this->lastCandidate = $index;
    }

    protected function candidate(PositionModel $first, PositionModel $second, PositionModel $third): ?array
    {
        $start = $this->timestamp($first->date_utc_at);
        $middle = $this->timestamp($second->date_utc_at);
        $end = $this->timestamp($third->date_utc_at);

        if ($this->timestampsInvalid($start, $middle, $end)) {
            return null;
        }

        $seconds = $middle - $start;
        $distance = $this->distance($first, $second);

        if ($this->exceeds($distance, $seconds) === false) {
            return null;
        }

        $onward = $this->distance($second, $third);

        if ($this->exceeds($onward, $end - $middle) === false) {
            return null;
        }

        $direct = $this->distance($first, $third);

        if ($this->directInvalid($direct, $distance, $onward, $end - $start)) {
            return null;
        }

        return $this->candidateData($second, $distance, $seconds, $direct);
    }

    protected function timestampsInvalid(?int $start, ?int $middle, ?int $end): bool
    {
        return is_null($start)
            || is_null($middle)
            || is_null($end)
            || ($start >= $middle)
            || ($middle >= $end);
    }

    protected function directInvalid(float $direct, float $distance, float $onward, int $seconds): bool
    {
        return (is_finite($direct) === false)
            || $this->exceeds($direct, $seconds)
            || ($direct > ($distance + $onward) * 0.1);
    }

    protected function candidateData(PositionModel $position, float $distance, int $seconds, float $return_distance): array
    {
        return [
            'id' => $position->id,
            'distance' => $distance,
            'seconds' => $seconds,
            'speed' => $distance * 3.6 / $seconds,
            'return_distance' => $return_distance,
        ];
    }

    protected function timestamp(?string $date): ?int
    {
        if (empty($date)) {
            return null;
        }

        $time = strtotime($date.' UTC');

        return ($time === false) ? null : $time;
    }

    protected function distance(PositionModel $from, PositionModel $to): float
    {
        return helper()->coordinatesDistance($from->latitude, $from->longitude, $to->latitude, $to->longitude);
    }

    protected function exceeds(float $distance, int $seconds): bool
    {
        return ($distance > ($this->data['max_distance'] * 1000))
            || (($distance * 3.6) > ($this->data['max_speed'] * $seconds));
    }

    protected function inRange(string $date): bool
    {
        return (is_null($this->data['start_at']) || ($date >= $this->data['start_at']))
            && (is_null($this->data['end_at']) || ($date <= $this->data['end_at']));
    }
}
