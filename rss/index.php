<?php
require dirname(__DIR__) . '/includes/init.php';

header('Content-Type: application/rss+xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<rss version="2.0"><channel>';
echo '<title>damonlee.io</title>';
echo '<link>https://damonlee.io/</link>';
echo '<description>Damons blog.</description>';
foreach (listed_posts() as $entry) {
    $url = 'https://damonlee.io/' . $entry['slug'] . '/';
    echo '<item>';
    echo '<title>' . h($entry['title']) . '</title>';
    echo '<link>' . h($url) . '</link>';
    echo '<guid>' . h($url) . '</guid>';
    echo '<pubDate>' . h(gmdate(DATE_RSS, strtotime($entry['date'] . ' 00:00:00 UTC'))) . '</pubDate>';
    echo '</item>';
}
echo '</channel></rss>';
