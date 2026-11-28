<?php

namespace App\Repositories\Avatars;

use App\Interfaces\Avatars\AvatarsInterface;
use Illuminate\Support\Facades\Storage;

class AvatarsRepository implements AvatarsInterface
{
    public function exists(string $path): bool { return Storage::disk('s3')->exists($path); }
    public function response(string $path) { return Storage::disk('s3')->response($path); }
}
