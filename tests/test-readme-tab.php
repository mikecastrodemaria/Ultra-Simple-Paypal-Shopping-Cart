<?php
/**
 * "Readme" tab of the settings page.
 */

require __DIR__ . '/bootstrap.php';
load_function('wpussc-option.php', 'wpussc_readme_to_html');
load_function('wpussc-option.php', 'wpussc_get_readme_html');

$html = wpussc_get_readme_html();

check(strlen($html) > 2000, 'the tab is not empty (' . strlen($html) . ' bytes)');
check(substr_count($html, '<h2>') >= 3 && substr_count($html, '<h3>') >= 3, 'readme.txt headings become HTML headings');
check(preg_match('/^=+ .* =+$/m', strip_tags($html)) === 0, 'no raw "== Heading ==" line is left');
check(stripos($html, '<script') === false, 'no script tag gets through');
check(substr_count($html, '<li>') > 100 && strpos($html, '<ul>') !== false && strpos($html, '<ol>') !== false, 'bullet and numbered lists are rendered');
check(strpos($html, '<strong>Using Shipping</strong>') !== false, 'bold text is rendered');
check(preg_match('/<a href="https:\/\/wordpress\.org\/support\/[^"]+">[^<]+<\/a>/', $html) === 1, 'links are rendered');
check(strpos($html, '](http') === false, 'no raw Markdown link is left');

$sample = wpussc_readme_to_html("# Title\n\nA <script>alert(1)</script> and [bad](javascript:alert(1)) and [ok](https://example.com \"tip\").\n\n* one\n* two\n\n1. first");
check(strpos($sample, '<script') === false && strpos($sample, '&lt;script&gt;') !== false, 'raw HTML is escaped');
check(strpos($sample, 'href="javascript') === false, 'only http(s) links become links');
check(strpos($sample, '<a href="https://example.com">ok</a>') !== false, 'a link title is dropped, the link is kept');
check($sample === "<h1>Title</h1>\n<p>A &lt;script&gt;alert(1)&lt;/script&gt; and [bad](javascript:alert(1)) and <a href=\"https://example.com\">ok</a>.</p>\n<ul>\n<li>one</li>\n<li>two</li>\n</ul>\n<ol>\n<li>first</li>\n</ol>\n", 'a small document converts as expected');
