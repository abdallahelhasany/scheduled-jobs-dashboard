<?php

namespace App\View\Components;

use App\Enums\RunStatus;
use App\Models\TaskRun;
use App\Support\Format;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Bar chart of recent run durations. Successful runs use the brand colour,
 * failed runs the danger colour, queued and running runs the mist fill.
 */
class DurationChart extends Component
{
    /** @var array<int, array<string, mixed>> */
    public array $bars = [];

    public string $maxLabel;

    /**
     * @param  Collection<int, TaskRun>  $runs
     */
    public function __construct(public Collection $runs, public int $width = 240, public int $height = 44, public bool $axis = false)
    {
        $max = max(1, (int) $runs->max('duration_ms'));
        $count = max(1, $runs->count());
        $gap = 2;
        $barWidth = max(2, ($width - $gap * ($count - 1)) / $count);

        foreach ($runs->values() as $index => $run) {
            $isOpen = ! $run->status->isFinished();
            $ratio = $isOpen || $run->duration_ms === null ? 0.12 : max(0.06, $run->duration_ms / $max);

            $this->bars[] = [
                'x' => round($index * ($barWidth + $gap), 2),
                'y' => round($height * (1 - $ratio), 2),
                'w' => round($barWidth, 2),
                'h' => round($height * $ratio, 2),
                'class' => match ($run->status) {
                    RunStatus::Success => 'bar-ok',
                    RunStatus::Failed => 'bar-failed',
                    default => 'bar-open',
                },
                'title' => '#'.$run->id.' '.$run->status->label().' '.Format::duration($run->duration_ms).' '.$run->occurred_at->format('M j H:i'),
            ];
        }

        $this->maxLabel = Format::duration($max);
    }

    public function render(): View
    {
        return view('components.duration-chart');
    }
}
