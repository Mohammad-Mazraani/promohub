<?php

namespace App\Console\Commands;

use App\Enums\PromotionStatus;
use App\Models\Promotion;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class ExpirePromotions extends Command
{
    protected $signature = 'promotions:expire';

    protected $description = 'Mark ended or sold-out promotions as expired';

    public function handle(): int
    {
        $count = Promotion::query()
            ->whereIn('status', [PromotionStatus::Active, PromotionStatus::Inactive])
            ->where(function (Builder $query) {
                $query->where('end_date', '<=', now())
                    ->orWhere('stock_quantity', 0);
            })
            ->update(['status' => PromotionStatus::Expired]);

        $this->info(__(':count promotion(s) expired.', ['count' => $count]));

        return self::SUCCESS;
    }
}