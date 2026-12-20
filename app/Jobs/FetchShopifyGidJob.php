<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Repositories\Manage\ShopRepository;
use App\Repositories\Shop\CustomerRepository;
use App\Helpers\ShopHelper;
use App\Services\External\Shopify\Services\CustomerServices\GetShopifyCustomerByEmail;
use Illuminate\Support\Facades\Log;

class FetchShopifyGidJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private string $shopName,
        private int    $customerId,
        private string $email,
    ){}

    /**
     * Execute the job.
     */
    public function handle(
        ShopRepository $shopRepository,
        CustomerRepository $customerRepository
    ): void
    {
        $shop = $shopRepository->find(['shop_name' => $this->shopName]);
        if (! $shop) { return; }   // 店铺没了/停用，重试也没用
        ShopHelper::init($shop);

        $customer = $customerRepository->findById($this->customerId);
        if (! $customer || $customer->shopify_gid) { return; }

        $service = new GetShopifyCustomerByEmail($this->shopName);
        $gid = $service->getGid($this->email);

        if (! $gid) {
            Log::info('Shopify 无此邮箱客户', [
                'shop'  => $this->shopName,
                'email' => $this->email,
            ]);
            return;
        }

        $customer->shopify_gid         = $gid;
        $customer->shopify_customer_id = (int) basename($gid);
        $customer->save();
    }
}
