<?php

declare(strict_types=1);

/*
 * Sprint 115.3: never fail silently. A scheduled or release command that catches an error for one business and carries
 * on must say so (report it, or print it) — Sprint 113's "retire sample lines" failed for every business without a word.
 */

it('makes every command that catches an error report it or say it', function () {
    $root = dirname(__DIR__, 2);
    $silent = [];
    foreach (glob($root.'/modules/*/src/{Console,Console/*}/*Command.php', GLOB_BRACE) ?: [] as $file) {
        $code = (string) file_get_contents($file);
        if (preg_match_all('/catch \((?:\\\\?Throwable|\\\\?Exception)[^)]*\)\s*\{/', $code, $m, PREG_OFFSET_CAPTURE) === 0) {
            continue;
        }
        foreach ($m[0] as [$match, $at]) {
            $i = $at + strlen($match);
            for ($depth = 1, $j = $i; $depth > 0 && $j < strlen($code); $j++) {
                $depth += $code[$j] === '{' ? 1 : ($code[$j] === '}' ? -1 : 0);
            }
            $body = substr($code, $i, $j - $i - 1);
            if (preg_match('/report\(|->error\(|->warn\(|Log::|->line\(|throw |\$failed|\$errors|->fail/', $body) !== 1) {
                $silent[] = str_replace($root.'/', '', $file).':'.(substr_count(substr($code, 0, $at), "\n") + 1);
            }
        }
    }

    expect($silent)->toBe([]);
});
