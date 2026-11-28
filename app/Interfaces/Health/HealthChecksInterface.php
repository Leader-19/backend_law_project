<?php

namespace App\Interfaces\Health;

interface HealthChecksInterface
{
    public function run(): array;
}
