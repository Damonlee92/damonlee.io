<?php
http_response_code(404);
require __DIR__ . '/includes/init.php';
render_head('Not found', '/404.php');
render_header('error-template');
echo '<div class="col-xs-12 col-sm-12 col-md-6 col-md-offset-3 col-lg-6 col-lg-offset-3">';
echo '<h1>Page not found</h1>';
echo '<p><a href="/">Back to damonlee.io</a></p>';
echo '</div>';
render_footer();
