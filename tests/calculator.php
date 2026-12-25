<?php
// Offline regression tests. Run with php tests/calculator.php.
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

function render($fields) {
    $_GET = $fields;
    ob_start();
    try {
        require __DIR__ . '/../dicebins.php';
        return ob_get_contents();
    } finally {
        ob_end_clean();
    }
}

function check($ok, $description) {
    if (!$ok) {
        throw new RuntimeException($description);
    }
}

$default = render([]);
check(strpos($default, 'Roll 00-06, pick precinct 1') !== false, 'default first bin');
check(strpos($default, 'Roll 91-99, reroll dice') !== false, 'default reroll');

foreach ([
    ['numdice' => '0', 'numprec' => '1'],
    ['numdice' => '1', 'numprec' => '000'],
    ['numdice' => '1'],
    ['numprec' => '1'],
    ['numdice' => '1', 'numprec' => '1.5'],
    ['numdice' => ['2'], 'numprec' => '13'],
    ['numdice' => '2', 'numprec' => '13', 'csv' => '2'],
    ['csv' => ['1']],
    ['numdice' => (string) strlen((string) PHP_INT_MAX), 'numprec' => '1'],
    ['numdice' => '2', 'numprec' => (string) PHP_INT_MAX . '0'],
] as $invalid) {
    $html = render($invalid);
    check(strpos($html, 'invalid') !== false, 'missing error: ' . json_encode($invalid));
    check(strpos($html, 'pick precinct') === false, 'unexpected results on invalid input');
}

check(strpos(render(['numdice' => '1', 'numprec' => '11']), 'increase the number of dice') !== false, 'insufficient dice');
check(strpos(render(['numdice' => '02', 'numprec' => '013']), 'Roll 00-06, pick precinct 1') !== false, 'padded counts');
check(strpos(render(['csv' => '1']), '00-06<br/>') !== false, 'pasteable defaults');

foreach (['00' => '0', '01' => '1'] as $padded => $flag) {
    check(render(['numdice' => '2', 'numprec' => '13', 'csv' => $padded])
        === render(['numdice' => '2', 'numprec' => '13', 'csv' => $flag]), 'padded spreadsheet flag');
}

// In the largest exact range, adjacent outcomes must remain distinguishable.
$maxDigits = strlen((string) PHP_INT_MAX) - 1;
$largest = render(['numdice' => (string) $maxDigits, 'numprec' => '3']);
$nines = str_repeat('9', $maxDigits);
check(strpos($largest, "Roll $nines-$nines, reroll dice") !== false, 'maximum range');
check(strpos($largest, str_repeat('9', $maxDigits - 1) . '8, pick precinct 3') !== false, 'last assigned outcome');

// Walk each expected partition in order and check the complete rendered block.
$cases = 0;
for ($digits = 1; $digits <= 3; ++$digits) {
    $range = 10 ** $digits;
    for ($count = 1; $count <= min($range, 101); ++$count) {
        foreach (['0', '1'] as $paste) {
            $page = render(['numdice' => (string) $digits, 'numprec' => (string) $count, 'csv' => $paste]);
            $width = intdiv($range, $count);
            $expected = '';
            $next = 0;
            for ($pick = 1; $pick <= $count; ++$pick) {
                $bin = sprintf('%0*d', $digits, $next);
                $next += $width;
                if ($width > 1) {
                    $bin .= '-' . sprintf('%0*d', $digits, $next - 1);
                }
                $expected .= ($paste ? $bin : "Roll $bin, pick precinct $pick") . "<br/>\n";
            }
            if ($next === $range) {
                $expected .= 'No rerolls needed<br/>';
            } else {
                $left = $next . '-' . ($range - 1);
                $expected .= ($paste ? "$left -> reroll" : "Roll $left, reroll dice") . '<br/>';
            }
            check(strpos($page, $expected) !== false, "bad bins: $digits, $count, $paste");
            ++$cases;
        }
    }
}
echo "$cases format and partition cases passed, plus defaults and boundary cases.\n";
