<?php
$meta = require __DIR__ . '/meta.php';
$meta['slug'] = basename(__DIR__);
require dirname(__DIR__) . '/includes/init.php';
render_entry($meta);
?>
<p>It's been roughly 3 years now since the <a href="https://ai-investor.com">AI Investor</a> started (March 2020). Since then it has been quite volatile, though overall it's gone up about 2.5x, whilst the S&amp;P500 has done 1.7x. ???</p>
<p>Does this mean it's proven itself? in my opinion not yet: bear in mind there were some pretty terrible investments around the latter half of 2021, and given the volatility I'd say it needs a few more swings to be sure that the overall performance compensates for the bad times.</p>
<p>It's a bit of a strange strategy I think. I work in finance as a quant, when I tell people in this industry about it I am often met with expressions of incredulity, though some think I should just start a fund already. It's very different from most "quant" stuff because I'm buying stocks and doing nothing the rest of the time. In the quant world there needs to be some special (and frequency &gt; once/day) edge, either you are selling some derivative or option that needs very clever maths to value, or you are a market maker making doing of transactions a day, or you are a fund that uses stats to do dozens of transactions a day.</p>
<figure>
<img src="image-4.png" alt="Very very clever equations." width="481" height="80">
<figcaption>Very very clever equations.</figcaption>
</figure>
<p>I find this funny, because Ben Graham was the first quant, and what I'm doing with the AI Investor is closer to what he was doing then than what quants do now. Just look at the simple price/earning ratio filters he (and possibly Mr. Buffett) came up with.</p>
<p>The AI Investor is a modern concentrated version of Ben Grahams methods, Ben Graham traded hundreds of stocks to spread his risk and make the statistics work out for sure. Here I'm holding ~7 stocks. The closest that I've seen is <a href="https://en.wikipedia.org/wiki/Joel_Greenblatt">Joel Greenblatt</a>. We know from his books that he uses <a href="https://amzn.to/3veOOaZ">statistical techniques to screen for stocks</a>, and then he inspects <a href="https://amzn.to/3RXOAho">individual stocks afterward</a>. We know his fund did ~50%/year on average 1985-1994 however, we're definitely not making those kinds of returns.</p>
<figure>
<img src="image-1.png" alt="Joel Greenblatts Gotham Capital returns." width="450" height="473">
<figcaption>Joel Greenblatts Gotham Capital returns.</figcaption>
</figure>
<p>So far, with 7 stocks per year, starting March 2020, the AI Investor has selected 28 stocks. There have been a fair share of misses, take a look at shoe maker WWW, it's lost 50% ?.</p>
<figure>
<img src="image-5.png" alt="" width="983" height="490">
</figure>
<p>Going forward I'll be a bit more discerning after all the AI Investor filtering has been done. Old-fashioned research still carries the day because these are living, breathing businesses and there are a lot more features about a business that one can analyse than just the financial statement numbers.</p>
<?php render_entry_end(); ?>
