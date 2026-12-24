<?php

namespace App\Services\WebDav;

class Directory extends \Sabre\DAV\Collection
{
    private $storage;
    private $path;

    public function __construct(Storage $storage, $path = '')
    {
        $this->storage = $storage;
        $this->path = $path;
    }

    public function getName() { return $this->path === '' ? '' : basename($this->path); }
    public function getChildren() { return $this->storage->children($this->path); }
    public function getChild($name) { return $this->storage->node($this->childPath($name)); }
    public function createDirectory($name) { $this->storage->mkdir($this->childPath($name)); }
    public function createFile($name, $data = null) { return $this->storage->put($this->childPath($name), $data); }
    public function delete() { $this->storage->delete($this->path); }
    public function setName($name) { $this->storage->move($this->path, $this->storage->sibling($this->path, $name)); }

    private function childPath($name)
    {
        $this->storage->validateName($name);
        return ltrim($this->path . '/' . $name, '/');
    }
}
