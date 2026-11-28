<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Starter blog content: hijab styling videos, write-ups and quick tips.
 *   php artisan db:seed --class=BlogPostSeeder --force
 *
 * Safe to run more than once: a post whose slug already exists is left alone,
 * so edits made in the admin are never overwritten. Posts are written by the first admin.
 * The videos are embedded from other creators' YouTube channels (credited in each post);
 * swap them for your own videos in the admin whenever you like.
 */
class BlogPostSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::where('is_super_admin', true)->orderBy('id')->first()
            ?? User::where('role', 'admin')->orderBy('id')->first();

        if (! $author) {
            $this->command?->warn('No admin user found; run AdminUserSeeder first. Skipping blog posts.');

            return;
        }

        $created = 0;
        foreach ($this->posts() as $i => $post) {
            $model = Post::firstOrCreate(
                ['slug' => $post['slug']],
                $post + [
                    'user_id' => $author->id,
                    'status' => 'published',
                    // Spread over the last few weeks, newest first in the list below
                    'published_at' => now()->subDays(3 + $i * 4)->setTime(10, 0),
                ]
            );
            $created += $model->wasRecentlyCreated ? 1 : 0;
        }

        $this->command?->info("Blog posts: $created created, " . (count($this->posts()) - $created) . ' already there.');
    }

    private function posts(): array
    {
        return [
            [
                'title' => 'Video: An Easy Everyday Chiffon Hijab Style',
                'slug' => 'video-easy-everyday-chiffon-hijab-style',
                'type' => 'video',
                'video_url' => 'https://www.youtube.com/watch?v=0Xr3k3HdnHw',
                'excerpt' => 'A simple, polished chiffon wrap you can do in a couple of minutes, with square and rectangle scarves.',
                'body' => <<<'MD'
Chiffon is light, breathable and drapes beautifully, which makes it one of the best fabrics for everyday wear. It can also feel slippery when you are new to it. This tutorial walks through a neat everyday style step by step.

## What you need

- A chiffon hijab (square or rectangle)
- An underscarf or cap to keep everything in place
- Two or three pins, or a magnet

## Tips while you follow along

- **Start with the underscarf.** It gives the chiffon something to grip, so the style stays put all day.
- **Pin under the chin first,** then build the drape. Adjust in front of a mirror before adding the final pin.
- **Don't pull too tight.** Chiffon looks best with a soft, relaxed fold around the face.

*Video by Haute Hijab on YouTube.*
MD,
            ],
            [
                'title' => 'How to Choose the Right Hijab Fabric for Warm Weather',
                'slug' => 'choose-the-right-hijab-fabric-for-warm-weather',
                'type' => 'article',
                'excerpt' => 'Chiffon, jersey, cotton or modal? A quick guide to which fabrics keep you cool, which stay in place, and when to wear each one.',
                'body' => <<<'MD'
In a warm, humid climate the fabric you choose matters as much as the style. Here is how the most popular hijab fabrics compare.

## Chiffon

Light, sheer and airy. Chiffon is a favourite for hot days and special occasions because it lets air through and drapes elegantly. It can slip, so pair it with an underscarf.

**Best for:** events, Jumu'ah, hot afternoons.

## Jersey

Soft and stretchy, jersey grips the head and rarely needs pins. It is very comfortable but can feel warm in direct sun.

**Best for:** busy days, school, travel, sport.

## Cotton and voile

Breathable and natural, cotton absorbs sweat and feels cool against the skin. Cotton voile is especially light.

**Best for:** everyday wear in the heat.

## Modal

Silky-soft and slightly stretchy, modal sits between jersey and cotton. It breathes well and holds a style without much pinning.

**Best for:** all-day comfort at work.

## Quick rules

1. The hotter the day, the lighter and more open the weave.
2. Slippery fabric? Add an underscarf rather than more pins.
3. Choose lighter colours for long hours outdoors: they absorb less heat.
MD,
            ],
            [
                'title' => 'Stop Your Chiffon Hijab Slipping',
                'slug' => 'tip-stop-your-chiffon-hijab-slipping',
                'type' => 'tip',
                'excerpt' => 'One small change keeps a chiffon hijab in place all day.',
                'body' => <<<'MD'
Wear a **jersey or cotton underscarf** beneath your chiffon hijab. The textured fabric gives the chiffon something to grip, so it stays in place without a handful of pins.

Bonus: pin through the underscarf as well as the hijab under your chin for a hold that lasts from morning to evening.
MD,
            ],
            [
                'title' => 'Video: A Beginner-Friendly Chiffon Hijab Style',
                'slug' => 'video-beginner-friendly-chiffon-hijab-style',
                'type' => 'video',
                'video_url' => 'https://www.youtube.com/watch?v=IumW4XWDN4I',
                'excerpt' => 'New to chiffon? This simple, elegant style is a great one to learn first.',
                'body' => <<<'MD'
If chiffon has always felt tricky, start here. This style uses only a few pins and gives a clean, elegant finish that works for everyday wear and occasions alike.

## Before you start

- Iron or steam your hijab first. Creases show more on chiffon than on any other fabric.
- Have your pins ready on a tray or pin cushion so you're not holding the fabric with one hand.

Practise it a few times at home and it will soon take just a couple of minutes.

*Video by Tobiloba Isa on YouTube.*
MD,
            ],
            [
                'title' => 'Caring for Your Hijabs: Washing, Drying and Storing',
                'slug' => 'caring-for-your-hijabs-washing-drying-storing',
                'type' => 'article',
                'excerpt' => 'Keep your hijabs soft, bright and snag-free for longer with these simple care habits.',
                'body' => <<<'MD'
A little care goes a long way. These habits keep your hijabs looking new for much longer.

## Washing

- **Hand wash delicate fabrics** like chiffon and silk in cool water with a gentle detergent.
- **Jersey, cotton and modal** can usually go in the machine on a gentle cycle. Put them in a mesh laundry bag to prevent snags.
- Wash dark and bright colours separately the first few times.

## Drying

- **Avoid the tumble dryer.** Heat can shrink jersey and damage chiffon.
- Dry flat or hang in the shade. Strong sun fades colours quickly.

## Ironing

- Use a low heat setting for chiffon and silk, or steam instead.
- Iron cotton while it is still slightly damp for the smoothest finish.

## Storing

- **Fold or roll** jersey hijabs; hanging can stretch them.
- Hang chiffon on a scarf hanger to avoid deep creases.
- Keep pins away from your hijabs to avoid pulls and snags.
MD,
            ],
            [
                'title' => 'Match Your Hijab to Your Outfit',
                'slug' => 'tip-match-your-hijab-to-your-outfit',
                'type' => 'tip',
                'excerpt' => 'An easy colour rule for putting outfits together quickly.',
                'body' => <<<'MD'
Pick **one colour from your outfit's pattern** and choose a hijab in that shade. It ties the whole look together instantly.

Wearing a plain outfit? Go the other way: a printed or bold hijab becomes the statement piece. Neutral hijabs (nude, grey, black, cream) go with almost everything, so they are worth having in your collection.
MD,
            ],
        ];
    }
}
