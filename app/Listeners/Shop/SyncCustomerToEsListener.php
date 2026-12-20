<?php
namespace App\Listeners\Shop;

use App\Business\Shop\CustomerEsBusiness;
use App\Events\Shop\CustomerRegisteredEvent;
use Illuminate\Support\Facades\Log;

class SyncCustomerToEsListener
{
    // 构造注入，Laravel 自动从容器里拿 CustomerEsBusiness
    public function __construct(private CustomerEsBusiness $customerEsBusiness) {}

    public function handle(CustomerRegisteredEvent $event): void
    {
        try {
            // 同步刚注册的用户到 ES
            $this->customerEsBusiness->syncOne($event->customer);
        } catch (\Throwable $e) {
            // 保持你现在的语义：ES 故障不阻断注册，只记日志
            Log::error('注册后同步 ES 失败', [
                'id' => $event->customer->id,
                'email' => $event->customer->email,
                'msg' => $e->getMessage(),
            ]);
        }
    }
}
