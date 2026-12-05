<?php declare(strict_types=1);

namespace App\Domains\Trip\Action;

use App\Domains\Position\Model\Position as PositionModel;

class UpdatePositionDetect extends ActionAbstract
{
    /**
     * @return list<array{id: int, distance: float, seconds: int, return_distance: float}>
     */
    public function handle(): array
    {
        $positions = $this->row->positions()->selectRelated()->orderBy('id')->cursor();
        $candidates = [];
        $lastCandidate = null;
        $a = $b = null;

        foreach ($positions as $index => $c) {
            if ($a && ($candidate = $this->candidate($a, $b, $c))) {
                // Even a candidate outside the requested dates disqualifies its neighbor.
                if ($lastCandidate === $index - 1) {
                    unset($candidates[$lastCandidate]);
                } elseif ($this->inRange($b->date_utc_at)) {
                    $candidates[$index] = $candidate;
                }

                $lastCandidate = $index;
            }

            $a = $b;
            $b = $c;
        }

        return array_values($candidates);
    }

    /**
     * @param \App\Domains\Position\Model\Position $a
     * @param \App\Domains\Position\Model\Position $b
     * @param \App\Domains\Position\Model\Position $c
     *
     * @return ?array
     */
    protected function candidate(PositionModel $a, PositionModel $b, PositionModel $c): ?array
    {
        $start = $this->timestamp($a->date_utc_at);
        $middle = $this->timestamp($b->date_utc_at);
        $end = $this->timestamp($c->date_utc_at);

        if (($start === null) || ($middle === null) || ($end === null) || ($start >= $middle) || ($middle >= $end)) {
            return null;
        }

        $seconds = $middle - $start;
        $distance = $this->distance($a, $b);

        if (!$this->exceeds($distance, $seconds)) {
            return null;
        }

        $onward = $this->distance($b, $c);

        if (!$this->exceeds($onward, $end - $middle)) {
            return null;
        }

        $direct = $this->distance($a, $c);

        if (!is_finite($direct) || $this->exceeds($direct, $end - $start) || ($direct > ($distance + $onward) * 0.1)) {
            return null;
        }

        return ['id' => $b->id, 'distance' => $distance, 'seconds' => $seconds, 'return_distance' => $direct];
    }

    /**
     * @param ?string $date
     *
     * @return ?int
     */
    protected function timestamp(?string $date): ?int
    {
        $time = strtotime($date.' UTC');

        return (($time !== false) && (gmdate('Y-m-d H:i:s', $time) === $date)) ? $time : null;
    }

    /**
     * @param \App\Domains\Position\Model\Position $from
     * @param \App\Domains\Position\Model\Position $to
     *
     * @return float
     */
    protected function distance(PositionModel $from, PositionModel $to): float
    {
        return helper()->coordinatesDistance($from->latitude, $from->longitude, $to->latitude, $to->longitude);
    }

    /**
     * @param float $distance
     * @param int $seconds
     *
     * @return bool
     */
    protected function exceeds(float $distance, int $seconds): bool
    {
        return ($distance > $this->data['max_distance'] * 1000)
            || ($distance * 3.6 > $this->data['max_speed'] * $seconds);
    }

    /**
     * @param string $date
     *
     * @return bool
     */
    protected function inRange(string $date): bool
    {
        return (($this->data['start_at'] === null) || ($date >= $this->data['start_at']))
            && (($this->data['end_at'] === null) || ($date <= $this->data['end_at']));
    }
}
