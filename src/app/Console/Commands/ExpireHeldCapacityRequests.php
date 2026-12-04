<?php

namespace App\Console\Commands;

use App\Services\CapacityRequestService;
use Illuminate\Console\Command;

class ExpireHeldCapacityRequests extends Command
{
    protected $signature = 'capacity:expire-held';

    protected $description = 'Expire held capacity requests whose hold window has elapsed';

    public function handle(CapacityRequestService $requests): int
    {
        $batchSize = max(1, (int)config('capacity.expire_batch', 100));
        $expired = 0;

        while (true) {
            $ids = $requests->findExpiredHeldIds($batchSize);

            if ($ids === []) {
                break;
            }

            foreach ($ids as $id) {
                if ($requests->expire($id)) {
                    $expired++;
                }
            }
        }

        $this->line("expired: {$expired}");

        return self::SUCCESS;
    }
}
