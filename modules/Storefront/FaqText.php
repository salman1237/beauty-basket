<?php

namespace Modules\Storefront;

/**
 * Admin-managed FAQ text:
 *
 *   Q: How often should I use it?
 *   A: Twice a day.
 *
 *   Q: Next question?
 *   A: Answers can span
 *   several lines.
 */
class FaqText
{
    /** @return array<int, array{question: string, answer: string}> */
    public static function parse(?string $text): array
    {
        if (blank($text)) {
            return [];
        }

        $items = [];
        $current = null;
        $inAnswer = false;

        foreach (preg_split('/\R/', $text) as $line) {
            if (preg_match('/^\s*Q\s*[:：]\s*(.+)$/iu', $line, $m)) {
                if ($current && filled($current['answer'])) {
                    $items[] = $current;
                }

                $current = ['question' => trim($m[1]), 'answer' => ''];
                $inAnswer = false;
            } elseif ($current && preg_match('/^\s*A\s*[:：]\s*(.*)$/iu', $line, $m)) {
                $current['answer'] = trim($m[1]);
                $inAnswer = true;
            } elseif ($current && $inAnswer && filled(trim($line))) {
                $current['answer'] = trim($current['answer'] . "\n" . trim($line));
            }
        }

        if ($current && filled($current['answer'])) {
            $items[] = $current;
        }

        return $items;
    }
}
