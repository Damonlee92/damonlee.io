<?php
$meta = require __DIR__ . '/meta.php';
$meta['slug'] = basename(__DIR__);
require dirname(__DIR__) . '/includes/init.php';
render_entry($meta);
?>
<hr>
<h3 id="2023">2023</h3>
<p>Quant Trader somewhere.</p>
<h3 id="2022">2022</h3>
<p>Creator of the <a href="https://ai-investor.com/book/">Value Investing AI</a> books. (Created <a href="https://ai-investor.com">ai-investor.com</a>)</p>
<p>Messing with <a href="https://www.bibtree.com">bibtree.com</a>, crap like <a href="https://checkheartrate.io">checkheartrate.io</a></p>
<h3 id="2020">2020</h3>
<p>At Deutsche Bank</p>
<h3 id="2019">2019</h3>
<p>Ph.D. Mechanical Engineering (Fluid Dynamics)</p>
<h3 id="2014">2014</h3>
<p>M.Eng. Chemical Engineering</p>
<h3 id="1992-2010">1992-2010</h3>
<p>Ping-pong between many schools (FML)</p>
<p>Born</p>
<hr>
<p>You can follow me on <a href="https://twitter.com/Damon_Lee">twitter</a>. For investing specific stuff I have <a href="https://twitter.com/TheAIInvestor">the AI Investor twitter</a>.</p>
<hr>
<?php render_entry_end(); ?>
