<?php

namespace App\Services\Search;

class SearchNormalizer
{
    /**
     * Common connector / stop words ignored in multi-word user queries
     * when at least one meaningful keyword remains (e.g. "muskh and rozez" -> ["muskh", "rozez"]).
     */
    private const QUERY_STOP_WORDS = [
        'and' => true,
        'the' => true,
        'for' => true,
        'with' => true,
        'of' => true,
        'in' => true,
        'de' => true,
        'و' => true,
        'في' => true,
        'من' => true,
        'مع' => true,
    ];

    /**
     * Normalize raw English or Arabic text into a clean space-separated string.
     */
    public static function normalizeText(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        // 1. Replace HTML tags with spaces before decoding entities so "Notes<br>Tropical" doesn't glue together
        $str = preg_replace('/<[^>]+>/', ' ', $text);
        $str = html_entity_decode(strip_tags((string) $str), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $str = mb_strtolower($str, 'UTF-8');

        // 2. Remove Arabic tashkeel/diacritics & tatweel
        $str = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $str);

        // 3. Unify Arabic letter variants (Alef, Ta-Marbuta, Alef-Maqsura, Hamza carriers)
        $str = strtr($str, [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ة' => 'ه',
            'ى' => 'ي',
            'ؤ' => 'و',
            'ئ' => 'ي',
            // Arabic-Indic & Eastern Arabic digits -> ASCII digits
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        // 4. Strip internal apostrophes (Ma'attar -> maattar) so transliterated names stay intact
        $str = preg_replace("/['’`ʼ]/u", '', $str);

        // 5. Replace any non-letter / non-digit character with space
        $str = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $str);

        // 6. Collapse whitespace
        return trim(preg_replace('/\s+/u', ' ', $str));
    }

    /**
     * Tokenize text into normalized words.
     * - For index tokens ($isQuery = false): emits both "العود" and "عود" when an Arabic word starts with "ال".
     * - For query tokens ($isQuery = true): strips leading Arabic "ال" so "العود" matches "عود",
     *   and drops stop-words like "and" if other meaningful tokens exist.
     *
     * @return string[]
     */
    public static function tokenize(?string $text, bool $isQuery = false): array
    {
        $clean = self::normalizeText($text);
        if ($clean === '') {
            return [];
        }

        $rawParts = explode(' ', $clean);
        $tokens = [];

        foreach ($rawParts as $part) {
            if ($part === '') {
                continue;
            }

            $strippedAr = self::stripArabicDefiniteArticle($part);

            if ($isQuery) {
                $tokens[] = $strippedAr;
            } else {
                $tokens[] = $part;
                if ($strippedAr !== $part) {
                    $tokens[] = $strippedAr;
                }
            }
        }

        if ($isQuery && count($tokens) > 1) {
            $filtered = array_values(array_filter(
                $tokens,
                static fn (string $tok): bool => !isset(self::QUERY_STOP_WORDS[$tok])
            ));
            if (!empty($filtered)) {
                $tokens = $filtered;
            }
        }

        return array_values(array_unique($tokens));
    }

    /**
     * Strip leading Arabic definite article "ال" for words of length >= 4 (e.g. "العود" -> "عود").
     */
    public static function stripArabicDefiniteArticle(string $token): string
    {
        if (mb_strlen($token, 'UTF-8') >= 4 && str_starts_with($token, 'ال')) {
            return mb_substr($token, 2, null, 'UTF-8');
        }

        return $token;
    }

    /**
     * Generate a perfume-tuned phonetic consonant skeleton for Latin tokens.
     * Collapses common Arabic-to-English spelling variations & typos into identical keys:
     *   - "shaikh" / "sheikh"  -> "shk"
     *   - "muskh"  / "musk"    -> "msk"
     *   - "rozez"  / "roses"   -> "rs"
     *   - "bakhoor"/ "bukhoor" -> "bkr"
     *   - "maarj"  / "marj"    -> "mrj"
     *   - "zummar" / "zumar"   -> "smr"
     *   - "oudh"   / "oud"     -> "ud"
     */
    public static function phoneticSkeleton(string $token): string
    {
        // Only apply Latin phonetic skeleton to ASCII alphanumeric tokens of length >= 3
        if (!preg_match('/^[a-z0-9]{3,}$/', $token)) {
            return '';
        }

        // Do not skeletonize pure numeric or unit tokens like "100ml"
        if (preg_match('/^\d/', $token)) {
            return '';
        }

        $s = $token;

        // 1. Collapse consecutive duplicate characters ("zummar" -> "zumar", "maarj" -> "marj", "kaaf" -> "kaf")
        $s = preg_replace('/(.)\1+/', '$1', $s);

        // 2. Unify common Arabic-to-English transliteration digraphs & sibilants
        $s = str_replace(
            ['ph', 'gh', 'kh', 'dh', 'th', 'ch', 'qu'],
            ['f',  'g',  'k',  'd',  't',  'sh', 'k'],
            $s
        );
        $s = preg_replace('/c([eiy])/', 's$1', $s);
        $s = strtr($s, [
            'c' => 'k',
            'q' => 'k',
            'z' => 's',
            'x' => 'ks',
        ]);

        // Collapse duplicates created by replacements (e.g. "rosses" -> "roses")
        $s = preg_replace('/(.)\1+/', '$1', $s);

        // 3. Strip trailing silent 'h' after vowels/consonants except 'sh' (e.g. "oudh" -> "oud")
        if (strlen($s) >= 4 && str_ends_with($s, 'h') && !str_ends_with($s, 'sh')) {
            $s = substr($s, 0, -1);
        }

        // 4. Strip trailing plural 's' on words >= 4 chars ("roses" -> "rose", "perfumes" -> "perfume")
        if (strlen($s) >= 4 && str_ends_with($s, 's') && !str_ends_with($s, 'ss')) {
            $s = substr($s, 0, -1);
        }

        // 5. Preserve leading vowel family if word begins with a vowel ("oud" / "ud" -> leading 'u')
        $first = $s[0];
        $leading = '';
        if (in_array($first, ['a', 'e', 'i', 'o', 'u', 'y'], true)) {
            $leading = in_array($first, ['o', 'u'], true) ? 'u' : 'a';
            $rest = substr($s, 1);
        } else {
            $rest = $s;
        }

        // 6. Remove all vowels from the body to leave the consonant skeleton
        $consonants = preg_replace('/[aeiouy]/', '', $rest);
        $skeleton = preg_replace('/(.)\1+/', '$1', $leading . $consonants);

        return strlen($skeleton) >= 2 ? $skeleton : '';
    }

    /**
     * Bounded UTF-8 Damerau-Levenshtein distance (supports adjacent transpositions).
     * Returns $maxDistance + 1 immediately if length difference exceeds $maxDistance.
     */
    public static function damerauLevenshteinUtf8(string $a, string $b, int $maxDistance = 2): int
    {
        if ($a === $b) {
            return 0;
        }

        $charsA = mb_str_split($a, 1, 'UTF-8');
        $charsB = mb_str_split($b, 1, 'UTF-8');
        $lenA = count($charsA);
        $lenB = count($charsB);

        if (abs($lenA - $lenB) > $maxDistance) {
            return $maxDistance + 1;
        }

        if ($lenA === 0) {
            return $lenB <= $maxDistance ? $lenB : $maxDistance + 1;
        }
        if ($lenB === 0) {
            return $lenA <= $maxDistance ? $lenA : $maxDistance + 1;
        }

        $matrix = [];
        for ($i = 0; $i <= $lenA; $i++) {
            $matrix[$i][0] = $i;
        }
        for ($j = 0; $j <= $lenB; $j++) {
            $matrix[0][$j] = $j;
        }

        for ($i = 1; $i <= $lenA; $i++) {
            $rowMin = $maxDistance + 1;
            for ($j = 1; $j <= $lenB; $j++) {
                $cost = ($charsA[$i - 1] === $charsB[$j - 1]) ? 0 : 1;

                $val = min(
                    $matrix[$i - 1][$j] + 1,         // deletion
                    $matrix[$i][$j - 1] + 1,         // insertion
                    $matrix[$i - 1][$j - 1] + $cost  // substitution
                );

                // Adjacent transposition (e.g. "orietnal" -> "oriental")
                if (
                    $i > 1 && $j > 1
                    && $charsA[$i - 1] === $charsB[$j - 2]
                    && $charsA[$i - 2] === $charsB[$j - 1]
                ) {
                    $val = min($val, $matrix[$i - 2][$j - 2] + 1);
                }

                $matrix[$i][$j] = $val;
                if ($val < $rowMin) {
                    $rowMin = $val;
                }
            }

            // Early exit when entire row exceeds maxDistance
            if ($rowMin > $maxDistance) {
                return $maxDistance + 1;
            }
        }

        return $matrix[$lenA][$lenB];
    }

    /**
     * Allowed fuzzy edit distance based on UTF-8 token length.
     */
    public static function allowedTyposForLength(int $len): int
    {
        if ($len <= 2) {
            return 0;
        }
        if ($len <= 5) {
            return 1;
        }

        return 2;
    }
}
