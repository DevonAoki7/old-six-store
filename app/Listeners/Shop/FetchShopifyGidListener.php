<?php
namespace App\Listeners\Shop;

use App\Events\Shop\CustomerRegisteredEvent;
use App\Jobs\FetchShopifyGidJob;

class FetchShopifyGidListener
{
    public function handle(CustomerRegisteredEvent $event): void
    {
        // 传标量，不传 CustomerModel：避免 SerializesModels 序列化模型、异步时状态过期
        FetchShopifyGidJob::dispatch(
            $event->shopName,
            $event->customer->id,
            $event->customer->email,
        )->onQueue('low');
    }
}
