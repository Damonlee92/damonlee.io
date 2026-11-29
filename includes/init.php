<?php
// Shared layout for damonlee.io.
// A post is a folder with meta.php, index.php, and its images.
// The homepage lists every folder whose meta.php says kind=post.
// Edit a post inside its folder. This file is the frame around all of them.

function site_root(): string
{
    return dirname(__DIR__);
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function format_date(string $iso): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $iso);
    if ($dt === false) {
        return $iso;
    }
    return $dt->format('jS F Y');
}

function load_entries(): array
{
    $entries = [];
    foreach (glob(site_root() . '/*/meta.php') as $file) {
        $meta = include $file;
        if (!is_array($meta) || empty($meta['title']) || empty($meta['date'])) {
            continue;
        }
        $meta['slug'] = basename(dirname($file));
        $meta['kind'] = $meta['kind'] ?? 'post';
        $meta['image'] = $meta['image'] ?? '';
        $entries[] = $meta;
    }
    usort($entries, function (array $a, array $b): int {
        return strcmp($b['date'], $a['date']);
    });
    return $entries;
}

function listed_posts(): array
{
    return array_values(array_filter(load_entries(), function (array $entry): bool {
        return ($entry['kind'] ?? '') === 'post';
    }));
}

function render_head(string $title, string $path): void
{
    $fullTitle = $title === '' ? 'damonlee.io' : $title . ' — damonlee.io';
    $canonical = 'https://damonlee.io' . $path;
    echo '<!DOCTYPE html>' . "\n";
    echo '<html lang="en">' . "\n";
    echo '<head>' . "\n";
    echo '<meta charset="utf-8">' . "\n";
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
    echo '<title>' . h($fullTitle) . '</title>' . "\n";
    echo '<meta name="description" content="Damons blog.">' . "\n";
    echo '<link rel="canonical" href="' . h($canonical) . '">' . "\n";
    echo '<link rel="shortcut icon" href="/favicon.ico">' . "\n";
    echo '<link rel="stylesheet" href="/assets/styles/boostStrapLocal.css">' . "\n";
    echo '<link href="https://fonts.googleapis.com/css?family=Open+Sans" rel="stylesheet">' . "\n";
    echo '<link rel="stylesheet" href="/assets/styles/main.css">' . "\n";
    echo '<link rel="stylesheet" href="/assets/site.css">' . "\n";
    echo '<link rel="alternate" type="application/rss+xml" title="damonlee.io" href="https://damonlee.io/rss/">' . "\n";
    echo <<<'HTML'
<script async src="https://www.googletagmanager.com/gtag/js?id=G-SJP07R4PTJ"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-SJP07R4PTJ');
</script>
HTML;
    echo "\n</head>\n";
}

function render_header(string $bodyClass): void
{
    echo '<body class="' . h($bodyClass) . ' nav-closed">' . "\n";
    echo '<div class="container-fluid">' . "\n";
    echo '<div class="jumbotron"><div class="container-fluid">';
    echo '<div class="col-xs-12 col-sm-12 col-md-6 col-md-offset-3 col-lg-6 col-lg-offset-3">';
    echo '<h1><a href="/">damonlee.io</a></h1>';
    echo '<p></p>';
    echo '<a href="/about/">About</a> ';
    echo '<a href="https://twitter.com/Damon_Lee">Twitter</a>';
    echo '</div></div></div>' . "\n";
}

function render_post_card(array $entry): void
{
    $href = '/' . $entry['slug'] . '/';
    echo '<div class="row"><div class="post post-wrapper col-xs-12 col-sm-12 col-md-6 col-md-offset-3 col-lg-6 col-lg-offset-3">';
    echo '<div class="post-time"><h2>' . h(format_date($entry['date']));
    echo ' &nbsp;&nbsp;<span class="post-title"><a href="' . h($href) . '">' . h($entry['title']) . '</a></span></h2></div>';
    if ($entry['image'] !== '') {
        $src = $href . $entry['image'];
        echo '<a href="' . h($href) . '"><img class="post-card-image" src="' . h($src) . '" alt="' . h($entry['title']) . '"></a>';
    }
    echo '</div></div>' . "\n";
}

function render_post_list(): void
{
    foreach (listed_posts() as $entry) {
        $href = '/' . $entry['slug'] . '/';
        echo '<div class="row"><div class="post post-wrapper col-xs-12 col-sm-12 col-md-6 col-md-offset-3 col-lg-6 col-lg-offset-3">';
        echo '<div class="post-time"><h2>' . h(format_date($entry['date']));
        echo ' &nbsp;&nbsp;<span class="post-title"><a href="' . h($href) . '">' . h($entry['title']) . '</a></span></h2></div>';
        echo '</div></div>' . "\n";
    }
}

function render_follow(): void
{
    echo '<p class="follow-x"><a href="https://x.com/Damon_Lee">Follow me on X</a></p>' . "\n";
}

function render_footer(): void
{
    echo '</div></body></html>' . "\n";
}

function render_home(): void
{
    render_head('', '/');
    render_header('home-template');
    echo '<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">' . "\n";
    foreach (listed_posts() as $entry) {
        render_post_card($entry);
    }
    echo '</div>';
    render_footer();
}

function render_entry(array $meta): void
{
    $slug = $meta['slug'];
    $path = '/' . $slug . '/';
    render_head($meta['title'], $path);
    render_header('post-template');
    echo '<div class="post col-xs-12 col-sm-12 col-md-6 col-md-offset-3 col-lg-6 col-lg-offset-3" style="margin-bottom: 200px;">';
    if (($meta['image'] ?? '') !== '') {
        echo '<img class="post-feature" src="' . h($meta['image']) . '" alt="' . h($meta['title']) . '">';
    }
    echo '<h1 class="post-title"><a href="' . h($path) . '">' . h($meta['title']) . '</a></h1>';
    echo '<div class="post-time text-muted">' . h(format_date($meta['date'])) . '</div>';
    echo '<div class="post-body">';
}

function render_entry_end(): void
{
    echo '</div>';
    render_follow();
    echo '</div>';
    render_post_list();
    render_footer();
}
