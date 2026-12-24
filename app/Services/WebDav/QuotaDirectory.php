<?php

namespace App\Services\WebDav;

/** Quota belongs to personal storage; shared media is not charged to this user. */
class QuotaDirectory extends Directory implements \Sabre\DAV\IQuota
{
    private $quotaStorage;

    public function __construct(Storage $storage, $path = '')
    {
        parent::__construct($storage, $path);
        $this->quotaStorage = $storage;
    }

    public function getQuotaInfo()
    {
        return $this->quotaStorage->personalQuota();
    }
}
