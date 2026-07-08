<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $table = 'posts';

    protected $guarded = [];
}
