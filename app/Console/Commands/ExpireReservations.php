<?php

namespace App\Console\Commands;

use App\Models\InventoryLevel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireReservations extends Command
{
    protected $signature = 'ym:expire-reservations';
    protected $description = 'Release expired unpaid checkout stock reservations exactly once inside InnoDB transactions.';

    public function handle(): int
    {
        $expired = DB::table('reservations')
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->orderBy('variant_id')
            ->limit(100)
            ->get();

        $count = 0;
        foreach ($expired as $res) {
            DB::transaction(function () use ($res, &$count) {
                $lockedRes = DB::table('reservations')->where('id', $res->id)->lockForUpdate()->first();
                if (!$lockedRes || $lockedRes->status !== 'active') {
                    return;
                }
                $lvl = InventoryLevel::where('variant_id', $lockedRes->variant_id)
                    ->where('location_id', $lockedRes->location_id)
                    ->lockForUpdate()
                    ->first();
                if ($lvl) {
                    $newReserved = max(0, $lvl->reserved_qty - $lockedRes->quantity);
                    $lvl->update([
                        'reserved_qty' => $newReserved,
                        'available_qty' => max(0, $lvl->on_hand_qty - $newReserved),
                    ]);
                }
                DB::table('reservations')->where('id', $lockedRes->id)->update([
                    'status' => 'expired',
                    'updated_at' => now(),
                ]);
                $count++;
            });
        }

        $this->info("Released {$count} expired reservation(s).");
        return self::SUCCESS;
    }
}
