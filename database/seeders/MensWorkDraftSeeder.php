<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Starter MensWork funnel drafts for Carl to review and rewrite. Never published by this seeder,
 * and existing pages are left as they are. Run: php artisan db:seed --class=MensWorkDraftSeeder
 */
class MensWorkDraftSeeder extends Seeder
{
    public function run(): void
    {
        $put = fn (string $type, string $slug, array $data) => Page::firstOrCreate(['type' => $type, 'slug' => $slug], $data + ['topic' => 'menswork', 'is_published' => false, 'noindex' => false]);

        $ids = [];
        $put('landing', 'responding-with-intention', [
            'title' => 'Counselling for men who want to respond differently',
            'summary' => 'A focused space in Kelowna, and online where appropriate, to understand what keeps happening and decide what you want to do about it.',
            'cta_label' => 'Book a Session',
            'meta_title' => "Men's Counselling in Kelowna | MensWork with Carl Malmsten, RCC",
            'meta_description' => 'Practical, collaborative counselling for men: relationships, stress and anger, habits, identity and life transitions. In Kelowna and online where appropriate.',
            'body' => <<<'MD'
You may be holding things together on the outside while something keeps repeating underneath: the same argument, the same shutdown, the same habit you meant to leave behind.

MensWork is a focused space to understand the patterns affecting your emotional life, relationships and decisions, and to develop the capacity to respond intentionally rather than react automatically.

## You might recognise this

- Conversations at home turn into conflict, or into silence
- Stress or anger is harder to manage than it used to be
- You stay busy so you do not have to feel much
- A habit or compulsive behaviour is costing you more than you admit
- A change in work, family or health has left you unsure of your direction

## What we work on

**Relationships.** How you respond when something matters, and what that does to the people close to you.

**Emotion.** Noticing what you feel early enough to choose what happens next.

**Habits.** What a behaviour does for you, what it costs, and what keeps it going.

**Direction.** Who you want to be in your life and relationships, and what would move you toward it.

## How it works

1. **Clarify.** We identify what is happening and what you would like to change.
2. **Understand.** We look at what maintains the pattern.
3. **Practise.** We agree on changes that are realistic in your circumstances, and review them together.

The work is practical and collaborative. It respects your autonomy and goals, and no particular outcome can be guaranteed. Where specialist or additional support is needed, we discuss appropriate referral options.

## Before your first session

You do not need to have the words ready. It is enough to bring one situation from recent weeks that you would have liked to handle differently.

*This practice is not an emergency service. In an emergency in Canada, call 911; for suicide crisis support, call or text 988.*
MD,
        ]);

        $put('resource', 'the-pause-between-reaction-and-response', [
            'title' => 'The pause between reaction and response',
            'summary' => 'Why the same moments keep going the same way, and a short practice for noticing them sooner.',
            'meta_description' => 'A short guide for men on noticing automatic reactions and choosing a more intentional response.',
            'body' => <<<'MD'
Most of us do not decide to snap, withdraw or reach for a distraction. It has happened before we notice. Afterwards it can look like a choice, and we judge ourselves for it.

A reaction like this usually follows a sequence. Seeing the sequence is where choice begins.

## The sequence

1. **Trigger.** A tone of voice, a message, a deadline, a look.
2. **Body.** Tight jaw, heat in the chest, a shallow breath, the urge to leave.
3. **Story.** "Here we go again." "Nothing I do is enough."
4. **Action.** Defend, attack, go quiet, or numb out.
5. **Cost.** Distance, regret, or the same argument next week.

## A practice for this week

Choose one recent moment. Write one line for each of the five steps. Do not fix anything yet.

Then ask: **at which step could I have noticed sooner?** For many people it is the body. A physical signal often arrives before the words do.

Next time you notice that signal, try one small thing: breathe out slowly, and say "Give me a minute. I want to answer this properly." Then come back when you said you would.

## When to get support

If the pattern is affecting your relationship, work or health, it can help to look at it with someone. If there is any risk of harm to you or someone else, seek immediate help: in Canada call 911, or call or text 988.

*This is general information, not counselling advice.*
MD,
        ]);

        $put('resource', 'when-anger-is-the-only-thing-that-shows', [
            'title' => 'When anger is the only thing that shows',
            'summary' => 'Anger is often the most visible feeling, and rarely the only one.',
            'meta_description' => 'What can sit underneath anger, and how to start noticing it.',
            'body' => <<<'MD'
Anger is loud, quick and, for many men, more acceptable to show than worry, hurt or shame. When it is the only feeling that gets out, the people around you respond to the anger and never hear what was behind it.

## What may be underneath

- **Worry:** about money, health, or letting someone down
- **Hurt:** feeling dismissed, criticised or shut out
- **Shame:** the sense of not measuring up
- **Exhaustion:** having nothing left at the end of the day

## Three questions to try

After the heat has passed, ask yourself:

1. What was I protecting?
2. What did I want the other person to understand?
3. What could I have said in one plain sentence?

Anger itself is not the problem to be removed. It carries information. The aim is to hear it without letting it decide what you do.

If anger ever becomes threatening or unsafe, step away and get help straight away. In Canada, call 911 in an emergency.

*This is general information, not counselling advice.*
MD,
        ]);
    }
}
