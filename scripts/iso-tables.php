<?php

declare(strict_types=1);

/*
 * Keeps the ISO 3166 tables of src/Internal equal to the published files. Run it with the Makefile:
 *
 *   make compare-tables    prints every difference, and ends with code 1 when there is one
 *   make write-tables      writes the tables, then compares
 *
 * Sources, downloaded in each run and never committed:
 *
 *   iso-codes v4.20.1 of 2026-01-01    codes, names, categories, and parents
 *   UN M49, read on 2026-12-27         country names, which may show a change of ISO 3166-1 before iso-codes has it
 *
 * To take a new edition, change ISO_CODES_EDITION, write the tables, read the diff, and put the digest that is printed
 * in tests/Unit/PublishedFactsTest.php. The country codes and the categories are enums, and are edited by hand. So are
 * the everyday names of CommonCountryNames, which no source publishes for every country.
 */

use TinyBlocks\Country\Countries;

require sprintf('%s/vendor/autoload.php', dirname(__DIR__));

# What iso-codes keeps in a name and is not part of it: a footnote sign, the text in square brackets that ISO gives for
# information only, and the mark of the Moroccan subdivisions that are in Western Sahara.
const NOTES = '/ ?[*†]+$| \[[^]]*]$| \(EH(-partial)?\)$/u';

const M49_URL = 'https://unstats.un.org/unsd/methodology/m49/';

# The country names that the United Nations writes in another form.
const M49_NAMES = [
    'BO' => 'Bolivia (Plurinational State of)',
    'CD' => 'Democratic Republic of the Congo',
    'CI' => 'Côte d’Ivoire',
    'FM' => 'Micronesia (Federated States of)',
    'GB' => 'United Kingdom of Great Britain and Northern Ireland',
    'HK' => 'China, Hong Kong Special Administrative Region',
    'IR' => 'Iran (Islamic Republic of)',
    'KP' => "Democratic People's Republic of Korea",
    'KR' => 'Republic of Korea',
    'MD' => 'Republic of Moldova',
    'MF' => 'Saint Martin (French Part)',
    'MO' => 'China, Macao Special Administrative Region',
    'NL' => 'Netherlands (Kingdom of the)',
    'PS' => 'State of Palestine',
    'SH' => 'Saint Helena',
    'SJ' => 'Svalbard and Jan Mayen Islands',
    'TW' => 'not listed',
    'TZ' => 'United Republic of Tanzania',
    'US' => 'United States of America',
    'VE' => 'Venezuela (Bolivarian Republic of)',
    'VG' => 'British Virgin Islands',
    'VI' => 'United States Virgin Islands',
    'WF' => 'Wallis and Futuna Islands'
];

# The names that replace the ones of iso-codes, each one until an edition has it.
const CORRECTIONS = [
    'NR'    => 'Naoero',            # Changed by ISO on 2026-08-26.
    'VA'    => 'Holy See',          # The former short name had "(Vatican City State)" at the end.
    'ID-PE' => 'Papua Pegunungan',  # Corrected by ISO on 2026-08-26.
    'RU-SA' => 'Sakha, Respublika'  # In the romanization of the other Russian names.
];

const ISO_CODES_FILE = 'https://salsa.debian.org/iso-codes-team/iso-codes/-/raw/%s/data/iso_%s.json';
const ISO_CODES_TAGS = 'https://salsa.debian.org/api/v4/projects/iso-codes-team%2Fiso-codes/repository/tags?per_page=1';
const ISO_CODES_EDITION = 'v4.20.1';

function nameOf(string $code, string $published): string
{
    return (CORRECTIONS[$code] ?? preg_replace(NOTES, '', $published) ?? $published);
}

/** @return array<string, array<string, string>> */
function rowsOf(string $code, string $standard): array
{
    /** @var array<string, list<array<string, string>>> $published */
    $published = json_decode(download(url: sprintf(ISO_CODES_FILE, ISO_CODES_EDITION, $standard)), true);

    /** @var array<string, array<string, string>> $rows */
    $rows = array_column($published[$standard], null, $code);
    ksort($rows, SORT_STRING);

    return $rows;
}

/** @param array<string, string> $entries */
function linesOf(array $entries, string $indentation): string
{
    $width = (max(0, 0, ...array_map(strlen(...), array_keys($entries))) + 2);
    $toLine = static fn(string $key, string $text): string => sprintf(
        '%s%s => %s',
        $indentation,
        str_pad(literalOf(text: $key), $width),
        literalOf(text: $text)
    );

    return implode(",\n", array_map($toLine, array_keys($entries), $entries));
}

function download(string $url): string
{
    $content = file_get_contents($url);

    return $content === false ? throw new RuntimeException(sprintf('No content in %s', $url)) : $content;
}

function literalOf(string $text): string
{
    return sprintf("'%s'", addcslashes($text, "'\\"));
}

function writeTable(string $class, string $lines, string $constant): void
{
    $file = sprintf('%s/src/Internal/%s.php', dirname(__DIR__), $class);
    $table = sprintf('/(?<=    private const array %s = \[\n).*?(?=\n    ];)/s', $constant);
    $current = (string)file_get_contents($file);
    $content = preg_replace_callback($table, static fn(): string => $lines, $current, 1, $count);

    if ($count !== 1) {
        throw new RuntimeException(sprintf('No table %s in %s', $constant, $file));
    }

    file_put_contents($file, $content);
}

$use = ($argv[1] ?? '');

if (!in_array($use, ['compare', 'write'], true)) {
    fwrite(STDERR, "Usage: php scripts/iso-tables.php compare|write\n");
    exit(2);
}

$parents = [];
$m49Names = [];
$published = [];
$categories = [];
$countryNames = [];
$subdivisionNames = [];

foreach (rowsOf(code: 'alpha_2', standard: '3166-1') as $code => $row) {
    $countryNames[$code] = nameOf(code: $code, published: $row['name']);
    $m49Names[$row['alpha_3']] = (M49_NAMES[$code] ?? $countryNames[$code]);
    $published[$code] = implode('|', [$code, $row['alpha_3'], $row['numeric'], $countryNames[$code]]);
}

foreach (rowsOf(code: 'code', standard: '3166-2') as $code => $row) {
    $name = nameOf(code: $code, published: $row['name']);
    $country = substr($code, 0, 2);
    $parents[$code] = ($row['parent'] ?? '');
    $categories[$country][$code] = $row['type'];
    $subdivisionNames[$country][$code] = $name;
    $published[$code] = implode('|', [$code, $name, $row['type'], $parents[$code]]);
}

$row = '/<tr[^>]*>\s*<td[^>]*>([^<]*)<\/td>\s*<td[^>]*>\d{3}<\/td>\s*<td[^>]*>([A-Z]{3})<\/td>/';
$english = explode('</table>', (explode('id="ENG_COUNTRIES"', download(url: M49_URL))[1] ?? ''))[0];
preg_match_all($row, $english, $cells);
$m49 = array_combine($cells[2], $cells[1]);

/** @var list<array{name: string}> $tags */
$tags = json_decode(download(url: ISO_CODES_TAGS), true);
$edition = ($tags[0]['name'] ?? 'unknown');

if ($use === 'write') {
    $blocks = [];
    $template = "        '%s' => [\n%s\n        ]";
    $indentation = '        ';
    $mainCategories = [];
    $otherCategories = [];

    foreach ($subdivisionNames as $country => $names) {
        $blocks[] = sprintf($template, $country, linesOf(entries: $names, indentation: '            '));
        $occurrences = array_count_values($categories[$country]);
        $mainCategories[$country] = (string)array_search(max($occurrences), $occurrences, true);
        $otherCategories += array_diff($categories[$country], [$mainCategories[$country]]);
    }

    $countries = linesOf(entries: $countryNames, indentation: $indentation);
    $mainRows = linesOf(entries: $mainCategories, indentation: $indentation);
    $otherRows = linesOf(entries: $otherCategories, indentation: $indentation);
    $parentRows = linesOf(entries: array_filter($parents), indentation: $indentation);

    writeTable(class: 'CountryNames', lines: $countries, constant: 'NAMES');
    writeTable(class: 'SubdivisionCatalog', lines: implode(",\n", $blocks), constant: 'NAMES');
    writeTable(class: 'SubdivisionCatalog', lines: $mainRows, constant: 'MAIN_CATEGORIES');
    writeTable(class: 'SubdivisionCatalog', lines: $otherRows, constant: 'OTHER_CATEGORIES');
    writeTable(class: 'SubdivisionParents', lines: $parentRows, constant: 'PARENTS');
}

$written = [];

foreach (Countries::all() as $country) {
    $code = $country->alpha2()->value;
    $written[$code] = implode('|', [$code, $country->alpha3()->value, $country->numeric()->value, $country->name()]);

    foreach ($country->subdivisions() as $subdivision) {
        $code = $subdivision->code();
        $parent = ($subdivision->parent()?->code() ?? '');
        $written[$code] = implode('|', [$code, $subdivision->name(), $subdivision->category()->value, $parent]);
    }
}

$differences = [];

foreach (array_keys($published + $written) as $code) {
    $actual = ($written[$code] ?? 'nothing');
    $expected = ($published[$code] ?? 'nothing');

    if ($actual !== $expected) {
        $differences[] = sprintf("%s\n    library   %s\n    published %s\n", $code, $actual, $expected);
    }
}

foreach ($m49Names as $alpha3 => $expected) {
    $actual = trim(html_entity_decode(($m49[$alpha3] ?? 'not listed')));

    if ($actual !== $expected) {
        $differences[] = sprintf("%s\n    expected  %s\n    UN M49    %s\n", $alpha3, $expected, $actual);
    }
}

if ($edition !== ISO_CODES_EDITION) {
    $differences[] = sprintf("iso-codes\n    in use    %s\n    published %s\n", ISO_CODES_EDITION, $edition);
}

ksort($published, SORT_STRING);
$template = "%s\n%d differences\nDigest of the published facts: %s\n";
printf($template, implode('', $differences), count($differences), hash('sha256', implode("\n", $published)));
exit($differences === [] ? 0 : 1);
