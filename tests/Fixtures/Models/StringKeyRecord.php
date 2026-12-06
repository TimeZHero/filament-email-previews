<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;

class StringKeyRecord extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];
}
