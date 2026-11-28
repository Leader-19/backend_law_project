<?php

namespace App\Interfaces\Avatars;

interface AvatarsInterface
{
    public function exists(string $path): bool;
    public function response(string $path);
}
