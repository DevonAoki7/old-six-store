<?php

namespace App\Auth;

use App\Repositories\Shop\CustomerRepository;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

class CustomerProvider implements UserProvider
{
    protected CustomerRepository $customerRepository;
    public function __construct(CustomerRepository $customerRepository)
    {
        $this->customerRepository = $customerRepository;
    }

    public function retrieveById($id):? Authenticatable
    {
        return $this->customerRepository->findById($id);
    }
    
    public function retrieveByToken($id, $token) {}
    public function updateRememberToken(Authenticatable $user, $token) {}
    public function retrieveByCredentials(array $credentials) {}
    public function validateCredentials(Authenticatable $user, array $credentials) {}
}
