<?php
/**
 * "Readme" tab of the settings page.
 */

require __DIR__ . '/bootstrap.php';
require WPUSSC_ROOT . '/Parsedown.php';
load_function('wpussc-option.php', 'wpussc_get_readme_html');

$html = wpussc_get_readme_html();

check(strlen($html) > 2000, 'the tab is not empty (' . strlen($html) . ' bytes)');
check(substr_count($html, '<h2>') >= 3 && substr_count($html, '<h3>') >= 3, 'readme.txt headings become HTML headings');
check(preg_match('/^=+ .* =+$/m', strip_tags($html)) === 0, 'no raw "== Heading ==" line is left');
check(stripos($html, '<script') === false, 'no script tag gets through');
