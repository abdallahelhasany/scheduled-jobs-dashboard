<?php

namespace App\Services;

use App\Support\ExecutionResult;
use App\Support\TaskDefinition;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Runs a scheduled task on demand and captures its exit code, output and duration.
 */
class TaskExecutor
{
    public function execute(TaskDefinition $definition): ExecutionResult
    {
        $start = hrtime(true);

        [$exitCode, $output] = $definition->isCallback()
            ? $this->runCallback($definition)
            : $this->runCommand($definition);

        return new ExecutionResult($exitCode, $output, (int) round((hrtime(true) - $start) / 1_000_000));
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function runCommand(TaskDefinition $definition): array
    {
        $limit = (int) config('jobs-dashboard.output_limit_bytes');
        $output = '';

        $process = Process::fromShellCommandline($definition->event->command, base_path());
        $process->setTimeout((float) config('jobs-dashboard.process_timeout'));

        try {
            $exitCode = $process->run(function (string $type, string $buffer) use (&$output, $limit) {
                if (strlen($output) <= $limit) {
                    $output .= $buffer;
                }
            });
        } catch (ProcessTimedOutException) {
            $exitCode = 124;
            $output .= "\nKilled after ".config('jobs-dashboard.process_timeout').' seconds.';
        }

        return [(int) $exitCode, $output];
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function runCallback(TaskDefinition $definition): array
    {
        $level = ob_get_level();
        ob_start();

        try {
            $definition->event->run(app());
            $exitCode = (int) $definition->event->exitCode;
            $extra = '';
        } catch (Throwable $e) {
            $exitCode = 1;
            $extra = get_class($e).': '.$e->getMessage();
        }

        $output = '';

        while (ob_get_level() > $level) {
            $output = ob_get_clean().$output;
        }

        return [$exitCode, trim($output."\n".$extra)];
    }
}
