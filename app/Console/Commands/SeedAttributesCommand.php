<?php

namespace FleetCart\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Modules\Attribute\Entities\Attribute;
use Modules\Attribute\Entities\AttributeSet;
use Modules\Attribute\Entities\AttributeValue;
use Modules\Category\Entities\Category;

class SeedAttributesCommand extends Command
{
    protected $signature = 'beauty-basket:attributes';

    protected $description = 'Create the Beauty Basket attribute sets (skin type, concern, finish, gender, origin) and link them to all categories. Safe to re-run.';

    /** set slug => [en name, bn name, [ [en value, bn value], ... ]] */
    private function definitions(): array
    {
        return [
            'skin-type' => ['Skin Type', 'ত্বকের ধরন', [
                ['Oily', 'তৈলাক্ত'], ['Dry', 'শুষ্ক'], ['Combination', 'মিশ্র'], ['Normal', 'স্বাভাবিক'], ['Sensitive', 'সংবেদনশীল'], ['All Skin Types', 'সব ধরনের ত্বক'],
            ]],
            'skin-concern' => ['Skin Concern', 'ত্বকের সমস্যা', [
                ['Acne', 'ব্রণ'], ['Dark Spots', 'কালো দাগ'], ['Anti-Aging', 'বার্ধক্যরোধী'], ['Dullness', 'নিষ্প্রভতা'], ['Dryness', 'শুষ্কতা'], ['Sun Protection', 'সূর্য সুরক্ষা'], ['Pores', 'লোমকূপ'],
            ]],
            'finish' => ['Finish', 'ফিনিশ', [
                ['Matte', 'ম্যাট'], ['Glossy', 'গ্লসি'], ['Dewy', 'ডিউই'], ['Satin', 'সাটিন'], ['Natural', 'ন্যাচারাল'],
            ]],
            'gender' => ['Gender', 'লিঙ্গ', [
                ['Women', 'নারী'], ['Men', 'পুরুষ'], ['Unisex', 'ইউনিসেক্স'], ['Kids', 'শিশু'],
            ]],
            'origin' => ['Origin', 'উৎপত্তিস্থল', [
                ['Korea', 'কোরিয়া'], ['Japan', 'জাপান'], ['USA', 'যুক্তরাষ্ট্র'], ['France', 'ফ্রান্স'], ['UK', 'যুক্তরাজ্য'], ['India', 'ভারত'], ['Bangladesh', 'বাংলাদেশ'], ['Thailand', 'থাইল্যান্ড'],
            ]],
        ];
    }

    public function handle(): int
    {
        $categoryIds = Category::withoutGlobalScopes()->pluck('id')->all();

        foreach ($this->definitions() as $slug => [$en, $bn, $values]) {
            $attribute = Attribute::where('slug', $slug)->first();

            if (! $attribute) {
                $set = AttributeSet::create(['en' => ['name' => $en], 'bn' => ['name' => $bn]]);

                $attribute = Attribute::create([
                    'attribute_set_id' => $set->id,
                    'slug' => $slug,
                    'is_filterable' => true,
                    'en' => ['name' => $en],
                    'bn' => ['name' => $bn],
                ]);
            }

            $existing = $attribute->values()->count();

            foreach (array_slice($values, $existing) as $i => [$valueEn, $valueBn]) {
                $attribute->values()->create([
                    'position' => $existing + $i,
                    'en' => ['value' => $valueEn],
                    'bn' => ['value' => $valueBn],
                ]);
            }

            $attribute->categories()->syncWithoutDetaching($categoryIds);
        }

        Cache::flush();
        $this->info('Attribute sets ready: ' . implode(', ', array_keys($this->definitions())));

        return self::SUCCESS;
    }
}
