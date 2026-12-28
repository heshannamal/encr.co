<?php

namespace App\Services\WebDav;

class Tree extends \Sabre\DAV\Tree
{
    private $storage;

    public function __construct(Storage $storage)
    {
        $this->storage = $storage;
        parent::__construct(new QuotaDirectory($storage));
    }

    public function move($sourcePath, $destinationPath)
    {
        $this->storage->move($sourcePath, $destinationPath);
        $this->markDirty('');
    }

    public function copy($sourcePath, $destinationPath, int $depth = \Sabre\DAV\Server::DEPTH_INFINITY)
    {
        $this->storage->copy($sourcePath, $destinationPath, $depth);
        $this->markDirty('');
    }
}
