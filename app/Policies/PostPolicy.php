<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('content.view');
    }

    public function create(User $user): bool
    {
        return $user->can('posts.create');
    }

    /** Writers edit their own drafts; editors edit anything. */
    public function update(User $user, Post $post): bool
    {
        return $user->can('posts.update') || ($post->author_id === $user->id && $user->can('posts.create'));
    }

    public function publish(User $user, Post $post): bool
    {
        return $user->can('posts.publish');
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->can('posts.delete');
    }
}
