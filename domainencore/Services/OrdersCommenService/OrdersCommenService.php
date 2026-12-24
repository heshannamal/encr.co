<?php

namespace domainencore\Services\OrdersCommenService;

use App\Models\Organization;

class OrdersCommenService
{
    protected $organization;

    public function __construct()
    {
        $this->organization = new Organization();
    }

    public function getEncoreOrgIds()
    {
        return $this->organization->where('organization_name', 'LIKE', '%Encore%')->get()->pluck('id');
    }
}
