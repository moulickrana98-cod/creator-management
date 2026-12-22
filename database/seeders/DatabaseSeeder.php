<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Ready-made logins with sample content, for local use only.
 * The passwords are public in this file, so never seed a site that others can reach.
 */
class DatabaseSeeder extends Seeder
{
    public const ACCOUNTS = [
        ['name' => 'FoodCentric', 'email' => 'foodcentric@content.test', 'password' => 'FoodCentric@123'],
        ['name' => 'Admin', 'email' => 'admin@content.test', 'password' => 'Admin@123'],
        ['name' => 'Blogger', 'email' => 'blogger@content.test', 'password' => 'Blogger@123'],
        ['name' => 'Creator', 'email' => 'creator@content.test', 'password' => 'Creator@123'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The sample accounts have public passwords and cannot be added in production.');
        }

        foreach (self::ACCOUNTS as $account) {
            $user = User::firstOrCreate(['email' => $account['email']], $account);
            // Seeding again must not add copies or bring back an account's original content.
            if (! $user->wasRecentlyCreated) {
                continue;
            }
            // These addresses are made up, so nobody could confirm them.
            $user->markEmailAsVerified();
            $this->addContent($user, $account['email']);
        }
    }

    /** Fills an account with one of the samples in content(). Also used by the content:demo command. */
    public function addContent(User $user, string $sample): void
    {
        foreach ($this->content()[$sample] as [$title, $type, $status, $days, $tags, $body]) {
            $user->items()->create([
                'title' => $title,
                'type' => $type,
                'status' => $status,
                // 04:30 UTC is 10:00 in India.
                'date' => $days === null ? null : now()->startOfDay()->addDays($days)->setTime(4, 30),
                'tags' => $tags,
                'body' => $body,
                'url' => '',
            ]);
        }
        if ($sample === 'foodcentric@content.test') {
            $this->addFoodCentricPosts($user);
        }
    }

    // The account has no Instagram token. Connecting a real one replaces these posts on the first sync.
    private function addFoodCentricPosts(User $user): void
    {
        foreach (FoodCentricPosts::POSTS as $i => [$code, $id, $postedAt, $likes, $comments, $caption]) {
            $user->instagramPosts()->create([
                'ig_id' => $id,
                'caption' => $caption,
                'media_type' => 'VIDEO',
                'permalink' => 'https://www.instagram.com/'.FoodCentricPosts::USERNAME."/reel/{$code}/",
                'posted_at' => $postedAt,
                'likes' => $likes,
                'comments' => $comments,
                'has_image' => true,
                'image' => base64_encode(file_get_contents(sprintf('%s/foodcentric/reel-%02d.jpg', __DIR__, $i + 1))),
            ]);
        }
        $user->forceFill([
            'ig_username' => FoodCentricPosts::USERNAME,
            'ig_synced_at' => FoodCentricPosts::READ_AT,
        ])->save();
    }

    /** Title, type, status, days from today (null for no date), tags, body. */
    private function content(): array
    {
        return [
            // Sample plans in the page's style. The published reels come from FoodCentricPosts.
            'foodcentric@content.test' => [
                ['Reel: 5 winter street foods under ₹100', 'instagram', 'scheduled', 1, 'reel, winter, street food', "Shots: steam, price board, first bite.\nAsk viewers which one they would try first."],
                ['Carousel: best late-night food in Bopal', 'instagram', 'scheduled', 3, 'carousel, bopal', 'One place per slide with timing and price. Map on the last slide.'],
                ['Ahmedabad food walk: full video', 'video', 'scheduled', 5, 'youtube, food walk', 'Five stops in one evening. Cut three short clips from it for reels.'],
                ['Reel: New Year dessert guide', 'instagram', 'scheduled', 9, 'reel, dessert, new year', 'Three dessert places from this month in one reel.'],
                ['Top 10 places we tried in December', 'blog', 'draft', null, 'blog, round-up', 'Use this month\'s reels. Add price, timing and area for each place.'],
                ['Kolkata vs Ahmedabad: street food battle', 'video', 'idea', null, 'series, kolkata', 'Same dish in both cities. Viewers vote in the comments.'],
                ['Collab message for cafes', 'other', 'draft', null, 'collab', 'Short intro, page link, what they get, two reel examples.'],
            ],
            'admin@content.test' => [
                ['Welcome to our blog', 'blog', 'published', -30, 'announcement', 'Introduce the team and what readers can expect.'],
                ['Monthly newsletter', 'newsletter', 'published', -12, 'newsletter', 'Top three posts, one tip and one question for readers.'],
                ['Behind the scenes photo', 'instagram', 'scheduled', 2, 'team', 'Team at work. Caption: How our week really looks.'],
                ['New year content plan', 'blog', 'scheduled', 9, 'planning', 'Themes for each month and who writes what.'],
                ['Customer story interview', 'video', 'idea', null, 'customers', 'Ask two customers for a ten minute call.'],
            ],
            'blogger@content.test' => [
                ['10 tips for better headlines', 'blog', 'published', -21, 'writing, tips', 'Be specific, use numbers and promise one clear thing.'],
                ['How I research a topic', 'blog', 'published', -7, 'writing', 'Questions first, then sources, then an outline.'],
                ['SEO basics for beginners', 'blog', 'scheduled', 4, 'seo', 'Search intent, titles, headings and internal links.'],
                ['Editing checklist', 'blog', 'draft', null, 'writing, checklist', 'Cut the first paragraph. Read it aloud. Check every link.'],
                ['Common grammar mistakes', 'blog', 'idea', null, 'writing', 'Collect examples from old drafts.'],
            ],
            'creator@content.test' => [
                ['Desk setup reel', 'instagram', 'published', -14, 'reel, setup', 'Thirty seconds, one shot per item.'],
                ['Morning routine vlog', 'video', 'published', -5, 'vlog', 'Film from 6 to 9, keep it under eight minutes.'],
                ['Carousel: 5 editing apps', 'instagram', 'scheduled', 1, 'carousel, tools', 'One app per slide, save prompt on the last slide.'],
                ['Question and answer live', 'instagram', 'scheduled', 6, 'live', 'Collect questions in stories the day before.'],
                ['Travel photo series', 'instagram', 'idea', null, 'travel, photos', 'Pick nine photos with matching colours.'],
            ],
        ];
    }
}
