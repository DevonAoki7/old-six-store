<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Business\Shop\CustomerEsBusiness;
use App\Repositories\Manage\ShopRepository;
use App\Helpers\ShopHelper;
use Illuminate\Support\Facades\Cache;

class SyncCustomerToEs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'es:sync-customers {shopName : shop name, e.g. justfab-us}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Full rebuild the customer ES index for a shop';

    /**
     * Execute the console command.
     */
    public function handle(
        ShopRepository $shopRepository,
        CustomerEsBusiness $customerEsBusiness
    )
    {
        $shopName = $this->argument('shopName');

        $shop = $shopRepository->getPlainShopList()->first(fn($s) => $s->shop_name === $shopName);
        if (empty($shop)) {
            $this->error("Shop not found: {$shopName}");
            return self::FAILURE;
        }

        // 按店加锁
        $lock = Cache::lock("es:sync-customers:{$shopName}", 7200);
        if (!$lock->get()) {
            $this->error("该店铺正在同步中：{$shopName}（锁未释放，或另一次同步尚未结束）");
            return self::FAILURE;
        }

        ShopHelper::init($shop);

        try {
            $stats = $customerEsBusiness->reSync($shopName);
        } catch (\Throwable $e) {
            $this->error("ES sync failed: {$e->getMessage()}");
            return self::FAILURE;
        } finally {
            $lock->release();
        }

        $this->info("ES sync done: success={$stats['success']}, fail={$stats['fail']}");
        return self::SUCCESS;
    }
}
