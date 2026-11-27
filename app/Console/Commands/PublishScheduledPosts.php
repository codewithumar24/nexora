<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;

class PublishScheduledPosts extends Command
{
    protected $signature = 'nexora:publish-posts';

    protected $description = 'Move scheduled blog posts live once their publish time passes';

    public function handle(): int
    {
        $count = Post::scheduledForNow()->update(['status' => 'published']);

        $this->info("Published {$count} scheduled posts.");

        return self::SUCCESS;
    }
}
