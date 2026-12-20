<?php
namespace App\Events\Shop;

use App\Models\Shop\CustomerModel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CustomerRegisteredEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public CustomerModel $customer,
        public string $shopName
    ) {}
}