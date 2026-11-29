<?php
$meta = require __DIR__ . '/meta.php';
$meta['slug'] = basename(__DIR__);
require dirname(__DIR__) . '/includes/init.php';
render_entry($meta);
?>
<p>I had this idea to pick stocks with algorithms - like an ETF but you can see all the code.</p>
<p>I then decided to run with it.</p>
<p>This ended up with three books: the AI Investor series:</p>
<figure>
<img src="Capture.PNG" alt="" width="1659" height="377">
</figure>
<p>The yellow book is all I really should have made. Three books was probably too much. Oh well, at least customers like them.</p>
<p>It's a nice feeling when customers contact you about a thing you've made and they find useful. It turns out all sorts of people want a Data Science/investing intro.</p>
<p>So far, the portfolio from the main book (the yellow one) seems to perform OK. Certainly it has done better than super professionals that also buy stocks only like ARK/Tiger/Scottish Mortgage.</p>
<figure>
<img src="Capture-1.PNG" alt="" width="1965" height="997">
</figure>
<p>Subscribe to hear my thoughts and see the things I'm making.</p>
<?php render_entry_end(); ?>
