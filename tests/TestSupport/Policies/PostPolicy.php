<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport\Policies;

use Scrapkit\PermissionHierarchy\Tests\TestSupport\Models\Post;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\User;

/**
 * Records every ability check so tests can assert which ability was
 * invoked and which model instance reached the policy. Grants access
 * only to users named "authorized".
 */
class PostPolicy
{
    /** @var array<int, array{string, Post|null}> */
    public static array $checks = [];

    public function viewAny(User $user): bool
    {
        static::$checks[] = ['viewAny', null];

        return $this->grants($user);
    }

    public function view(User $user, Post $post): bool
    {
        static::$checks[] = ['view', $post];

        return $this->grants($user);
    }

    public function create(User $user): bool
    {
        static::$checks[] = ['create', null];

        return $this->grants($user);
    }

    public function update(User $user, Post $post): bool
    {
        static::$checks[] = ['update', $post];

        return $this->grants($user);
    }

    public function delete(User $user, Post $post): bool
    {
        static::$checks[] = ['delete', $post];

        return $this->grants($user);
    }

    protected function grants(User $user): bool
    {
        return $user->name === 'authorized';
    }
}
