<?php

namespace App\Models\Concerns;

trait UsesUuid
{
    public $incrementing = false;

    protected $keyType = 'string';
}
