<?php

namespace App\Services\Avatars;

use App\Interfaces\Avatars\AvatarsInterface;

class AvatarsService
{
    public function __construct(private readonly AvatarsInterface $repository) {}

    public function response(string $filename)
    {
        $path = 'avatars/'.basename($filename);
        abort_unless($this->repository->exists($path), 404);
        return $this->repository->response($path);
    }
}
