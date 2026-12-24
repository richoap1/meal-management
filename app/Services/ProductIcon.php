<?php

namespace App\Services;

class ProductIcon
{
    public static function for(string $name, ?string $category = null, ?string $subcategory = null): string
    {
        $name = mb_strtolower($name);
        $sub = mb_strtolower($subcategory ?? '');
        $rules = [
            // Specific packaged goods before ingredient keywords.
            '🧂' => 'garam|lada|merica|ketumbar|kunyit|kaldu|penyedap|bumbu|oregano',
            '🫙' => 'kecap|saus|sambal|mayones|selai|miso',
            '🛢️' => 'minyak',
            '🧈' => 'butter|mentega|margarin',
            '🍬' => 'gula|permen',
            '🍦' => 'ice cream|es krim',
            '🍪' => 'biskuit|crackers|wafer|cookies',
            '🍫' => 'cokelat bar|cocoa|cokelat bubuk|choco pie',
            '☕' => 'kopi|coffee',
            '🍵' => 'teh |teh$|matcha',
            '💧' => 'air mineral|air minum',
            '🥤' => 'sirup|jus|cola|isotonik|minuman|squash|serbuk jeruk',
            '🧀' => 'keju|cheese|cheddar|mozzarella|parmesan',
            '🥛' => 'susu|milk|yogh?urt|yogurt|whipping cream|skm|santan',
            '🍞' => 'roti|shokupan|mini pau|bakery',
            '🍝' => 'spaghetti|spageti|makaroni|macaroni|pasta',
            '🍜' => 'mie|\\bmi\\b|bihun|udon|soba|somen|noodle',
            '🌾' => 'tepung|oat|sereal|gandum|maizena|tapioka',
            '🍚' => 'beras|\\bnasi\\b|japonica',
            '🍟' => 'fries|keripik kentang|kentang beku',
            '🍠' => 'ubi|singkong',
            '🥔' => 'kentang',
            '🌽' => 'jagung',
            '🦐' => 'udang|shrimp|prawn',
            '🦑' => 'cumi|squid',
            '🦀' => 'kepiting|crab',
            '🦪' => 'kerang|oyster',
            '🐟' => 'ikan|salmon|sarden|tuna|dori|saba|bandeng|kembung|nila|gurame|tenggiri|tongkol|lele|fish',
            '🥚' => 'telur|\\begg\\b',
            '🌭' => 'sosis|frankfurter',
            '🍗' => 'ayam|chicken|nugget|karaage|katsu',
            '🥩' => 'sapi|sirloin|tenderloin|wagyu|ribeye|kornet|bakso|beef|daging',
            '🫘' => 'tempe|tahu|tofu|edamame|kedelai|kacang',
            '🥦' => 'brokoli|broccoli|kembang kol',
            '🥕' => 'wortel|carrot',
            '🍅' => 'tomat|tomato',
            '🥒' => 'timun|mentimun|cucumber|labu siam',
            '🍆' => 'terong|terung',
            '🍄' => 'jamur|enoki|shiitake|shimeji|mushroom',
            '🧄' => 'bawang putih|garlic',
            '🧅' => 'bawang|onion',
            '🌶️' => 'cabai|cabe|chili',
            '🫚' => 'jahe|lengkuas',
            '🎃' => 'labu|kabocha',
            '🫛' => 'buncis|kapri',
            '🥬' => 'bayam|kangkung|sawi|pakcoy|selada|kol|romaine|nori|spinach',
            '🍎' => 'apel|apple',
            '🍌' => 'pisang|banana',
            '🍊' => 'jeruk|mandarin|orange|salak|buah naga',
            '🍇' => 'anggur|grape|muscat',
            '🍉' => 'semangka',
            '🍈' => 'melon',
            '🥭' => 'mangga|mango|pepaya',
            '🥑' => 'alpukat|avocado',
            '🍍' => 'nanas|pineapple',
            '🍓' => 'stroberi|strawberry',
            '🍐' => 'pir|pear',
        ];

        foreach ($rules as $icon => $pattern) {
            if (preg_match('~'.$pattern.'~u', $name)) {
                return $icon;
            }
        }

        return match ($category) {
            'Karbohidrat' => '🌾',
            'Protein' => '🍽️',
            'Sayuran' => '🥬',
            default => str_contains($sub, 'buah') ? '🍎' : '🛒',
        };
    }
}
