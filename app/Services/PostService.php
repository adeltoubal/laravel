<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Post;
use Illuminate\Pagination\LengthAwarePaginator;

class PostService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Post::with('user')->paginate($perPage);
    }

    public function create(array $data): Post
    {
        return Post::create($data);
    }

    public function update(Post $post, array $data): Post
    {
        $post->update($data);

        return $post->fresh();
    }

    public function delete(Post $post): void
    {
        $post->delete();
    }
}