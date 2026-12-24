<?php

namespace App\Services\WebDav;

use Sabre\DAV\Locks\Backend\AbstractBackend;
use Sabre\DAV\Locks\Backend\File;
use Sabre\DAV\Locks\LockInfo;

/** Personal locks are isolated; media locks are shared by all authenticated users. */
class Locks extends AbstractBackend
{
    private $personal;
    private $media;

    public function __construct($directory, $userId)
    {
        $this->personal = new File($directory . '/user-' . (int) $userId . '.locks');
        $this->media = new File($directory . '/media.locks');
    }

    private function backend($uri)
    {
        return explode('/', $uri)[0] === 'Encore Media' ? $this->media : $this->personal;
    }

    public function getLocks($uri, $returnChildLocks)
    {
        return $this->backend($uri)->getLocks($uri, $returnChildLocks);
    }

    public function lock($uri, LockInfo $lockInfo)
    {
        return $this->backend($uri)->lock($uri, $lockInfo);
    }

    public function unlock($uri, LockInfo $lockInfo)
    {
        return $this->backend($uri)->unlock($uri, $lockInfo);
    }
}
