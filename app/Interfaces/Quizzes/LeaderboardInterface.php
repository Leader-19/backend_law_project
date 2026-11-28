<?php

namespace App\Interfaces\Quizzes;

use Illuminate\Support\Collection;

interface LeaderboardInterface
{
    public function topUsers(): Collection;
}
