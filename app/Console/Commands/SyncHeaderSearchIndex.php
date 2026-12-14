<?php

namespace App\Console\Commands;

use App\Services\Search\HeaderSearchIndexService;
use App\Services\Search\InCodeHeaderSearchEngine;
use Illuminate\Console\Command;

class SyncHeaderSearchIndex extends Command
{
    protected $signature = 'search:sync-header
                            {--ar-json=D:\Front End\Ahmed-Website\messages\ar.json : Path to Next.js messages/ar.json file}
                            {--test : Run sample bilingual & typo benchmark queries after rebuilding}';

    protected $description = 'Sync EN->AR translation dictionary and rebuild the V2 Header Search static text index.';

    public function handle(
        HeaderSearchIndexService $indexService,
        InCodeHeaderSearchEngine $searchEngine
    ): int {
        $arJsonPath = (string) $this->option('ar-json');
        if ($arJsonPath !== '' && is_file($arJsonPath)) {
            $count = $this->syncArabicDictionary($arJsonPath);
            $this->info("Synced {$count} flat EN->AR translation entries from [{$arJsonPath}].");
        } else {
            $this->warn("ar.json not found at [{$arJsonPath}] — building index using DB Arabic fields & synonyms.");
        }

        $t0 = microtime(true);
        $items = $indexService->rebuildIndex();
        $buildMs = round((microtime(true) - $t0) * 1000, 2);

        $this->info('Header Search V2 static index built: ' . count($items) . " eligible products in {$buildMs} ms.");

        if ($this->option('test')) {
            $samples = [
                'bin sheikh',
                'muskh and rozez',
                'maarj',
                'zummar',
                'bukhoor',
                'عود',
                'العود',
                'مرج',
                'bergamot',
            ];

            $rows = [];
            foreach ($samples as $q) {
                $s0 = microtime(true);
                $res = $searchEngine->suggest($q, 5);
                $ms = round((microtime(true) - $s0) * 1000, 2);
                $topNames = array_map(
                    static fn (array $it): string => $it['name'] . ' (' . $it['price'] . ', stock:' . ($it['in_stock'] ? $it['product_qty'] : 'OUT') . ')',
                    array_slice($res['data'], 0, 3)
                );
                $rows[] = [$q, $res['total'], "{$ms} ms", implode(' | ', $topNames)];
            }

            $this->table(['Query', 'Total Hits', 'Latency (RAM + Live DB)', 'Top 3 Results'], $rows);
        }

        return self::SUCCESS;
    }

    private function syncArabicDictionary(string $arJsonPath): int
    {
        $raw = json_decode((string) file_get_contents($arJsonPath), true);
        if (!is_array($raw)) {
            return 0;
        }

        $flat = [];
        $flatten = function (array $node) use (&$flatten, &$flat): void {
            foreach ($node as $k => $v) {
                if (is_string($v) && is_string($k)) {
                    $cleanKey = trim($k);
                    $cleanVal = trim($v);
                    if ($cleanKey !== '' && $cleanVal !== '' && preg_match('/\p{Arabic}/u', $cleanVal)) {
                        $flat[$cleanKey] = $cleanVal;
                        $flat[mb_strtolower($cleanKey, 'UTF-8')] = $cleanVal;
                    }
                } elseif (is_array($v)) {
                    $flatten($v);
                }
            }
        };

        $flatten($raw);

        $targetDir = storage_path('app/search');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        file_put_contents(
            $targetDir . DIRECTORY_SEPARATOR . 'ar_dictionary.json',
            json_encode($flat, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );

        return count($flat);
    }
}
