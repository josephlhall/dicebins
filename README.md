# dicebins
a PHP script for binning rolls of 10-sided dice

Supply `numdice` and `numprec` as positive decimal integers, or omit both
for the example with two dice and 13 precincts. Set `csv=1` for spreadsheet
output. Dicebins rejects counts that cannot be represented exactly as PHP
integers. On 64-bit PHP, the largest supported roll has 18 digits.

Output grows by one row per precinct. Use practical counts for the available
memory and time. Integer validation alone does not bound the response size.

Run the offline calculator checks from this directory with
`php -n tests/calculator.php`. They exercise the example, invalid settings,
fixed-width ranges, both output formats and the largest exact roll range.
