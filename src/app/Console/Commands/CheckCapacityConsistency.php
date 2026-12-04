<?php

namespace App\Console\Commands;

use App\Services\CapacityService;
use Illuminate\Console\Command;

class CheckCapacityConsistency extends Command
{
    protected $signature = 'capacity:check';

    protected $description = 'Verify capacities and customer_limits against capacity_requests (read-only)';

    public function handle(CapacityService $capacities): int
    {
        $report = $capacities->audit();

        if ($report['stale_held_count'] > 0) {
            $this->warn("Warning: {$report['stale_held_count']} held request(s) have expires_at more than 2 minutes in the past.");
        }

        if ($report['mismatches'] !== []) {
            $rows = array_map(
                fn(array $mismatch): array => [
                    $mismatch['scope'],
                    $mismatch['target'],
                    $mismatch['resource'],
                    $mismatch['field'],
                    (string)$mismatch['expected'],
                    (string)$mismatch['stored'],
                ],
                $report['mismatches'],
            );

            $this->table(['Scope', 'Target', 'Resource', 'Field', 'Expected', 'Stored'], $rows);

            return self::FAILURE;
        }

        $this->info('OK');

        return self::SUCCESS;
    }
}
