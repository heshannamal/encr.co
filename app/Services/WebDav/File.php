<?php

namespace App\Services\WebDav;

class File extends \Sabre\DAV\File
{
    private $storage;
    private $path;

    public function __construct(Storage $storage, $path)
    {
        $this->storage = $storage;
        $this->path = $path;
    }

    public function getName() { return basename($this->path); }
    public function get() { return fopen($this->storage->readPath($this->path), 'rb'); }
    public function getSize() { return filesize($this->storage->readPath($this->path)); }
    public function getLastModified() { return filemtime($this->storage->readPath($this->path)); }
    public function getContentType() { return 'application/octet-stream'; }
    public function getETag() { return '"' . hash_file('sha256', $this->storage->readPath($this->path)) . '"'; }
    public function put($data) { return $this->storage->put($this->path, $data); }
    public function delete() { $this->storage->delete($this->path); }
    public function setName($name) { $this->storage->move($this->path, $this->storage->sibling($this->path, $name)); }
}
