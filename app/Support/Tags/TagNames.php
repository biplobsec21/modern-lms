<?php

declare(strict_types=1);

namespace App\Support\Tags;

use App\Models\Tag;
use Illuminate\Support\Str;

/**
 * Turns the labels a form sends into the organization's tags (CRS-02,
 * RES-02). A label that differs from an existing tag only in case or
 * spacing is that tag; a new label becomes a new tag. Runs with the
 * organization selected, inside the calling Action's transaction.
 */
final class TagNames
{
    /**
     * @param  list<string>  $labels
     * @return list<int> the tags' ids, in the order first named
     */
    public static function resolve(array $labels): array
    {
        $wanted = [];

        foreach ($labels as $label) {
            $label = Str::squish($label);

            if ($label !== '') {
                $wanted[mb_strtolower($label)] ??= $label;
            }
        }

        $tags = $wanted === [] ? collect() : Tag::query()
            ->whereIn('name', array_values($wanted))
            ->get()
            ->keyBy(fn (Tag $tag): string => mb_strtolower($tag->name));

        $ids = [];

        foreach ($wanted as $key => $label) {
            $ids[] = ($tags->get($key) ?? Tag::query()->create(['name' => $label]))->id;
        }

        return $ids;
    }
}
