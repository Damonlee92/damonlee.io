<?php
$meta = require __DIR__ . '/meta.php';
$meta['slug'] = basename(__DIR__);
require dirname(__DIR__) . '/includes/init.php';

$model = json_decode(file_get_contents(__DIR__ . '/firms.json'), true);
$firms = $model['firms'];
$w = $model['weights'];
$b0 = $model['intercept'];

$health = function (array $f) use ($w, $b0): float {
    return $b0
        + $w['wc'] * $f['wc']
        + $w['re'] * $f['re']
        + $w['ebit'] * $f['ebit']
        + $w['be'] * $f['be'];
};

foreach ($firms as &$firm) {
    $firm['h'] = $health($firm);
}
unset($firm);

$correct = 0;
$caught = 0;
$alarms = 0;
$missed = 0;
$nBust = 0;
foreach ($firms as $firm) {
    $callBust = $firm['h'] < 0;
    if ($firm['bust']) {
        $nBust++;
        if ($callBust) {
            $caught++;
        } else {
            $missed++;
        }
    } elseif ($callBust) {
        $alarms++;
    }
    if ($callBust === $firm['bust']) {
        $correct++;
    }
}
$n = count($firms);
$nOk = $n - $nBust;

$mean = function (bool $bust, string $key) use ($firms): float {
    $xs = [];
    foreach ($firms as $f) {
        if ($f['bust'] === $bust) {
            $xs[] = $f[$key];
        }
    }
    return array_sum($xs) / count($xs);
};
$median = function (bool $bust, string $key) use ($firms): float {
    $xs = [];
    foreach ($firms as $f) {
        if ($f['bust'] === $bust) {
            $xs[] = $f[$key];
        }
    }
    sort($xs);
    return $xs[intdiv(count($xs), 2)];
};

$rows = $firms;
usort($rows, function (array $a, array $c): int {
    return $c['h'] <=> $a['h'];
});

$pct = function (float $x, int $d = 0): string {
    $n = number_format(abs($x) * 100, $d);
    return ($x < 0 ? '−' : '') . $n . '%';
};
$firmLabel = function (array $f): string {
    if ($f['name'] !== '' && strcasecmp($f['name'], $f['ticker']) !== 0) {
        return $f['name'] . ' (' . $f['ticker'] . ')';
    }
    return $f['name'] !== '' ? $f['name'] : $f['ticker'];
};

render_entry($meta);
?>
<style>
.post-body h2 {
    font-size: 22px;
    line-height: 1.3;
    margin: 1.55em 0 0.4em;
}
.lda-formula {
    background: #f5f8fa;
    border: 1px solid #e3eaee;
    padding: 12px 14px;
    margin: 12px 0 18px;
    overflow-x: auto;
    font-size: 17px;
    line-height: 1.55;
}
.lda-note {
    color: #5c6c76;
    font-size: 15px;
}
.lda-scroll {
    overflow-x: auto;
    margin: 10px 0 4px;
    border: 1px solid #e3eaee;
    background: #fbfcfd;
}
.lda-scroll svg {
    width: 100%;
    height: auto;
    display: block;
}
.lda-legend {
    font-size: 14px;
    color: #3d4c55;
    margin: 6px 0 14px;
}
.lda-legend span { margin-right: 14px; white-space: nowrap; }
.swatch {
    display: inline-block;
    width: 11px;
    height: 11px;
    margin-right: 4px;
    vertical-align: -1px;
    border: 1.5px solid #1c1c1c;
}
.swatch.ok-surv { background: #1d6f7a; border-color: #14545c; border-radius: 50%; }
.swatch.ok-bust { background: #a33b46; border-color: #7d242e; }
.swatch.bad { background: #fff; }
.lda-tip {
    position: fixed;
    z-index: 30;
    background: #243038;
    color: #f7fafb;
    padding: 8px 10px;
    font-size: 13px;
    line-height: 1.4;
    max-width: 280px;
    pointer-events: none;
    border-radius: 2px;
}
.lda-controls { margin: 8px 0 12px; }
.lda-controls button {
    font-family: inherit;
    background: #f5f8fa;
    border: 1px solid #c5d0d6;
    color: #243038;
    padding: 6px 10px;
    margin: 0 6px 6px 0;
    font-size: 14px;
    cursor: pointer;
}
.lda-controls button[aria-pressed="true"] {
    background: #243038;
    color: #f5f8fa;
    border-color: #243038;
}
.lda-slider { margin: 11px 0; font-size: 15px; }
.lda-slider label { display: block; }
.lda-slider output {
    display: inline;
    float: right;
    padding: 0;
    font-size: inherit;
    line-height: inherit;
    color: #243038;
}
.lda-slider input[type="range"] { width: 100%; margin: 4px 0 0; clear: both; }
.lda-readout {
    background: #f5f8fa;
    border: 1px solid #e3eaee;
    padding: 12px 14px;
    margin: 8px 0 16px;
}
.lda-readout strong { font-size: 18px; }
.lda-split {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 2px 12px;
    font-size: 14px;
    margin-top: 8px;
}
.lda-tablewrap { overflow-x: auto; margin-top: 8px; }
.lda-table { border-collapse: collapse; font-size: 14px; width: 100%; }
.lda-table th, .lda-table td {
    border-bottom: 1px solid #e3eaee;
    padding: 5px 6px;
    text-align: right;
    white-space: nowrap;
}
.lda-table th:first-child, .lda-table td:first-child { text-align: left; }
.lda-firms th:nth-child(2), .lda-firms td:nth-child(2) { text-align: left; }
.lda-compare { table-layout: fixed; font-size: 13px; }
.lda-compare th, .lda-compare td { white-space: normal; vertical-align: bottom; padding: 5px 3px; }
.lda-compare thead tr:first-child th { text-align: center; }
.lda-compare thead tr:first-child th:first-child { text-align: left; }
.lda-table th { font-weight: 600; }
.lda-miss { color: #a33b46; }
details.lda-details { margin-top: 1.4em; }
details.lda-details summary { cursor: pointer; font-size: 16px; }
</style>

<p>The picture at the top is a bankruptcy model. Fifty companies, squashed onto one score, cut at zero. Circles are firms that had not filed. Squares had. They sit on a floor and stack where the scores agree, the way a histogram does. Height is how many firms landed there, and that is all it is. Pink side, the model calls bust. Blue side, it calls survivor. A dark ring means the call is wrong.</p>

<p>That is the whole machine. Everything else on this page is what the line actually is, why Edward Altman reached for it in 1968, and what happens when you fit the same thing to a scruffy modern sample. I like this example because you can see every weight. Most machine learning demos never give you that.</p>

<p>It's the opening machine learning example in <a href="https://ai-investor.com/book/">Value Investing with Machine Learning</a> (the yellow one). The notebook is there if you want the Python. You don't need it to follow this.</p>

<h2>What Altman did</h2>

<p>In 1968 Altman published <a href="https://doi.org/10.1111/j.1540-6261.1968.tb00843.x">"Financial Ratios, Discriminant Analysis and the Prediction of Corporate Bankruptcy"</a> in the Journal of Finance. He was interested in a practical complaint about ratio analysis. Analysts looked at one ratio at a time, and the ratios argue with each other. A firm can be profitable and drowning, or liquid and loss-making. Which number wins?</p>

<p><a href="https://doi.org/10.2307/2490171">Beaver, a couple of years earlier</a>, had already shown that single ratios could separate failing firms from healthy ones for several years before the event. Cash flow against total debt was his best. He was wary of throwing a pile of ratios into one statistical pot. Altman did it anyway. If several ratios matter, something has to decide the weights, and he didn't want the something to be a rule of thumb.</p>

<p>His sample was small and careful, which is why it worked as well as it did. Thirty-three manufacturers that filed under Chapter X of the old Bankruptcy Act, between 1946 and 1965. Thirty-three that didn't, matched roughly on industry and size, assets between $1 million and $25 million. The surviving group's average assets were about $9.6 million. Ratios came from the last annual statement before the filing, on average seven or eight months before. Manufacturing only. No banks, no tiny firms, no giants.</p>

<p>He started from 22 candidate ratios and kept five.</p>

<p>X1 is working capital over total assets. Working capital is current assets minus current liabilities. Cash and things that will become cash soon, against bills due soon, scaled by the size of the firm.</p>

<p>X2 is retained earnings over total assets. How much of the balance sheet has been earned and kept, rather than raised last Tuesday. Young firms and firms that have spent years losing money score badly. That is the point of it.</p>

<p>X3 is earnings before interest and tax, over total assets. Profit the assets are producing, before the capital structure gets a vote. A firm doesn't look unprofitable here just because it borrowed.</p>

<p>X4 is the market value of the equity over the book value of total liabilities. What the stock is worth, against what the firm owes. Book equity can be an accounting fiction. The share price is a second opinion. When the equity is large relative to the debt, the debt is a smaller problem, at least on the day you measure it.</p>

<p>X5 is sales over total assets. How hard the assets are being worked. On its own this one barely differed between his two groups. He kept it because inside the combination it still helped a bit.</p>

<p>The fitted line, in the version you can type with ordinary decimals, is:</p>

<div class="lda-formula">Z = 1.2 X1 + 1.4 X2 + 3.3 X3 + 0.6 X4 + 1.0 X5</div>

<p>Every weight is positive. More working capital, more retained earnings, more profit, a more valuable equity, more sales, a higher Z, and higher means safer. In the paper the first four ratios were written as percentages, so those four weights were a hundred times smaller (0.012, 0.014, 0.033, 0.006) and the sales weight stayed near 0.999. Same score, different clothes.</p>

<p>The two groups did not sit anywhere near each other. A year before failure, the averages looked like this.</p>

<div class="lda-tablewrap">
<table class="lda-table">
<thead>
<tr><th>Ratio</th><th>Failed</th><th>Survived</th><th>F</th></tr>
</thead>
<tbody>
<tr><td>Working capital / assets</td><td>−6%</td><td>41%</td><td>32.5</td></tr>
<tr><td>Retained earnings / assets</td><td>−63%</td><td>36%</td><td>58.9</td></tr>
<tr><td>EBIT / assets</td><td>−32%</td><td>15%</td><td>26.6</td></tr>
<tr><td>Market equity / liabilities</td><td>40%</td><td>248%</td><td>33.3</td></tr>
<tr><td>Sales / assets</td><td>1.5×</td><td>1.9×</td><td>2.8</td></tr>
</tbody>
</table>
</div>
<p class="lda-note">Group means from Altman (1968), 33 firms a side. The F statistic is his test of whether the two averages differ. Sales doesn't, really. Retained earnings is the loud one.</p>

<p>There is a lot of daylight in that table. You could guess a fair number of the failures by eye, which he says himself. The average Z for the survivors was about 5. The failures sat around zero, slightly negative. He put the cut that mis-filed the fewest of these particular firms at 2.675. Below 1.81 he treated as clearly distressed, above 2.99 as clearly fine, and the band in the middle as a zone where the piles overlap. "Above 3 safe, below 2 risky" is people remembering that band.</p>

<p>On the 66 firms the weights were estimated from, the score got 63 right. Thirty-one of the 33 failures, 32 of the 33 survivors. Two years before the filing it still caught about 72 percent of the firms that eventually failed. On a fresh set of 25 bankrupt manufacturers, 24 fell below the cut.</p>

<p>He was careful about the 95 percent, and the care is the part worth copying. Those 66 firms are the ones the weights were built to separate. Of course it looks good on them. He had also searched through 22 ratios to find 5, so some of the fit is luck in the search. The fresh 25 are the number with more claim on you. Even those are an easier question than the one a lender actually has. "Does a firm we already know is dying get a bad score" is not the same question as "of all the firms with a bad score, how many die."</p>

<p>He checked the second question a bit, on 66 manufacturers that had reported losses and mostly did not go on to fail. The model called 14 of them bankrupt. Fifty-two right, on a pile of firms that were already obviously sick. Decent. And he noticed that a lot of the mistakes lived in the grey band between 1.81 and 2.67, which is why the band exists.</p>

<h2>What the line actually is</h2>

<p>Linear discriminant analysis is a way of drawing that cut when you have more than one measurement.</p>

<p>Each firm is a point. Two ratios, and you can plot the point. Five ratios, and the point lives in a space you can't look at. The geometry is the same either way. You have two clouds. You want one direction through the space. Along that direction the clouds should be as far apart as possible, judged against how spread out each cloud is. Drop every firm onto that direction and each firm becomes a single number. That number is Z. Put a cut on the number line. One side is bust, the other side isn't.</p>

<p>"As far apart as possible, relative to the spread" is doing the real work. A ratio where the two averages sit on top of each other gets almost no weight. A ratio that differs only because one weird firm is enormous also gets down-weighted, because the within-group spread is huge, and a direction that depends on one firm is a bad direction. A ratio where the groups differ and the firms inside a group agree with each other gets a big weight.</p>

<p>There is a second way to say the same thing, and it is where the assumptions sneak in. Suppose each cloud is a bell shape, and the two bells are the same shape and the same size. Then the boundary that best separates them is flat, and the formula for it is this line. The score becomes a comparison of how much more likely one group is than the other. With equal-sized groups, the natural cut is where the two are tied. Above the cut, one group. Below, the other.</p>

<p>Accounting ratios are not bell-shaped. Returns and retained earnings are skewed, and a few firms sit miles from everyone else. The two clouds are not the same size either. Firms near failure fan out. Healthy firms in a matched industrial sample cluster. When the clouds have different shapes, the best boundary bends. That version has the even worse name quadratic discriminant analysis. Altman used the straight one.</p>

<p>The labels also have to be known, and two-valued. "Filed" is a legal event. "A bit poorly" is not a group. And both his sample and the one below are half failures, by construction. Real filings are rare. A line trained on a 50/50 pile will be far too keen if you point it at every listed company and read the result as a probability. The score can still rank firms. It is not "a 30 percent chance of a filing" unless you put the real base rate back in, which this model never does. Altman's Z is a score. People who treat 1.8 as a probability have added a step he didn't take.</p>

<h2>Why this, in 1968</h2>

<p>He says it fairly directly. The thing he wanted to predict is a class, bankrupt or not. Discriminant analysis was the standard tool for sorting an observation into one of several groups you had already defined, using several measurements at once. R. A. Fisher had set it out in 1936, originally to tell species of iris apart from petal lengths. Same maths. Grimmer subject.</p>

<p>A regression of a 0/1 label on the ratios was around, and people did it, but it doesn't know the answer is supposed to be a class. It can tell you 1.4 or −0.2. Logistic regression, which does give you a probability and doesn't need the bell curves, was not something a finance PhD fitted on a desk in 1968. <a href="https://doi.org/10.2307/2490395">Ohlson did the logit version in 1980</a>, in large part to get away from those assumptions and to talk in probabilities. With 33 firms a side and a gap as wide as the table above, logit and the straight line land in nearly the same place. The separation is so large that the argument about the exact shape of the boundary is a second-order complaint. The retained-earnings gap is what made the model work.</p>

<p>The other reason is the one I care about. He needed a formula a credit analyst could compute. One weighted sum, published, with zones written next to it. Discriminant analysis reduces any number of ratios to a single score (one less dimension than you have groups, and he had two groups, so one dimension). That was the product. ZETA, the model he built with Haldeman and Narayanan in 1977, is still a discriminant score, just a later one with a different variable list. The straight line was not a temporary stand-in for a neural net. It was the thing he was trying to build.</p>

<h2>The same trick, on worse data</h2>

<p>In the book I refit this with a few lines of scikit-learn, on purpose with data a careful paper would throw out. Twenty-five firms that went bankrupt, taken off the Wikipedia list around May 2021. Hertz, JCPenney, Sears, Chesapeake, Peabody, iHeartMedia, Dean Foods, Valaris, Windstream, that whole recent crowd. Twenty-five that were not on the list. The survivors are just a grab of listings from the few years before, so the "healthy" pile contains Roku, Atlassian and Take-Two, and also a clutch of biotechs, Gildan, Sprouts, and whatever else fell out of the spreadsheet.</p>

<p>No matching on industry or size. Four ratios rather than five. These are the four in Altman's later Z'' score, the one he used so the model could leave manufacturing and didn't need a share price. Sales over assets is gone, because a retailer and a software firm turn their assets over at completely different rates, and the ratio was mostly measuring the industry. The equity ratio is book equity over liabilities, not the market value, so you can compute it with no quote.</p>

<p>The file is a bit dirty, and I have left the dirt in.</p>

<p>David's Tea is in the survivor pile. It sought creditor protection in Canada in July 2020, and that proceeding was recognised under Chapter 15 in the US. The label in the spreadsheet is wrong, or at least arguable, and the line happens to call it a survivor. TPVY is not even the shares of an operating company. It is a listed note of TriplePoint Venture Growth. The ratios you get if you ask a data vendor for that ticker are not a manufacturer's ratios. Two of the "survivors" are banks, Banco Macro and NatWest, and working capital in a bank is a different sentence from working capital in a factory. Altman stayed out of banks for that reason. I'm keeping every row, because this is a lesson about a line, and the mess is part of what the line is being asked to swallow.</p>

<p>Here are the two ratios that actually differ, working capital and book equity. Hover a dot. On a phone, tap it.</p>

<div class="lda-scroll" id="scatter-scroll"><div id="scatter"></div></div>
<p class="lda-legend"><span><i class="swatch ok-surv"></i>survivor pile</span> <span><i class="swatch ok-bust"></i>filed</span> <span><i class="swatch bad"></i>ringed, the line gets it wrong</span></p>
<p class="lda-note">The dot tagged 10.5 is Immunic, pinned to the top of the chart. Book equity there is about ten times liabilities, because there are almost no liabilities. A black outline means the line disagrees with the label. The accounts are the ones in the book, generally the year of the filing or the year before.</p>

<p>You can see the problem before any fitting. Failures tend to sit left, short of working capital, and down, thin on book equity. Windstream, Kona Grill and iHeart are not subtle. JCPenney, Fred's, hhgregg and Valaris are sitting in the same neighbourhood as firms that did not file. And the survivor cloud goes all over the place, because "not on a Wikipedia list" is a weak definition of healthy.</p>

<h2>The line those 50 produce</h2>

<p>Fit the same model. Point the score so a bigger number means closer to the survivor cloud. With 25 firms a side, the natural cut is zero.</p>

<div class="lda-formula">H = 0.058 + 2.19 (WC / assets) − 0.37 (RE / assets) + 3.17 (EBIT / assets) + 0.25 (book equity / liabilities)</div>

<p>These are the weights printed in the book, to two decimals. The charts use the unrounded fit. The sign depends on which class you code as 1. I have pointed it so a bigger H is safer. Three of the four weights agree with Altman. More working capital, more earnings, more book equity, a safer score. Retained earnings comes out with the wrong sign. Holding the other three still, more retained earnings makes the model more suspicious. That is embarrassing, and it is what this sample actually produces. More on that in a minute.</p>

<p>The raw weights are not comparable to each other. EBIT over assets only moves by tenths. Book equity over liabilities moves by whole numbers. A weight of 3.17 against a weight of 0.25 does not mean earnings matter twelve times as much. Scale them by how much each ratio typically varies and the picture is calmer. A one-standard-deviation move in working capital shifts H by about 0.9. The same size move in earnings shifts it by about 0.8. Book equity, about 0.4. Retained earnings, about 0.4 the wrong way. Working capital and earnings are the levers. Book equity looks huge if you stare at the averages, and then one biotech blows the spread up, so the fitted weight stays shy. That down-weighting is the method working as designed.</p>

<div class="lda-scroll" id="strip-scroll"><div id="strip"></div></div>
<p class="lda-note">Same picture as the one at the top. The piles are counts. Hover for the firm. The diamond is whatever the sliders below are set to.</p>

<p>On these <?php echo (int) $n; ?> firms, with the labels as recorded, the line gets <?php echo (int) $correct; ?> right. It catches <?php echo (int) $caught; ?> of the <?php echo (int) $nBust; ?> that filed, and it only raises a false alarm on <?php echo (int) $alarms; ?> of the <?php echo (int) $nOk; ?> in the survivor pile. It misses <?php echo (int) $missed; ?>. Leaving each firm out and refitting on the other 49 does not move a single firm across the cut. So this is not the line memorising one strange row. The overlap is really there. Seventy percent, on a sample built to be half and half and then scored on those same firms, is a modest result. Altman got 95 percent in-sample because his groups were far apart. These aren't.</p>

<p>The three false alarms are Banco Macro, NatWest and Ironwood. Two of those are the banks. Ironwood is a drug company whose retained earnings were about −4.8 times assets. It was still being financed. The line sees a hole where a factory would have already died, and calls it a bankruptcy. Fair reading of a factory. Ordinary Tuesday for a clinical-stage biotech.</p>

<p>The misses are the interesting ones, because they are the bankruptcies a ratio model misses. JCPenney, Tailored Brands, Bon-Ton, hhgregg, Fred's. Retailers whose accounts were mediocre rather than wrecked. Valaris, an offshore driller, had more book equity than liabilities and a small loss, and then 2020 happened to the oil market. A ratio does not see the oil price. Intelsat was earning money with negative book equity. Briggs &amp; Stratton had positive retained earnings. The line files all of them with the survivors.</p>

<p>The ones it catches easily are the ones you would catch by eye. Hertz, working capital about −34 percent of assets, score about −0.84. Sears, Peabody, McClatchy, Akorn. Cobalt, losing money at a rate of about one times assets. Kona Grill, Windstream and iHeart, which are not subtle. Windstream's working capital is about −1.7 times assets. There is no model in that. There is a balance sheet that has already fallen over.</p>

<p>Immunic gets the healthiest score in the sample, about +4, miles clear of everyone else. Lots of current assets, book equity more than ten times liabilities, and retained earnings around −3.8 times assets. It was losing money in trials. The line looks at the cash and the absence of debt and says this firm is not about to miss a coupon. That is a statement about solvency, and it is roughly right. It is not a statement that Immunic was a good business. A bankruptcy model that can't tell "funded by equity, sitting on cash" from Gildan is working as designed. The design is narrow.</p>

<p>A comparison I keep coming back to. Ignore three of the four ratios. Call the firm bust if working capital is worse than about −5 percent of assets, with that cut chosen to flatter these same 50 firms. That one-number rule gets 33 right. Two false alarms, 15 missed filings. The four-ratio line gets 35. Three more filings caught, one more false alarm. That is the whole gain. On Altman's data the combination was the point, because several ratios separated at once and they disagreed with each other. On this data the groups mostly separate, weakly, on working capital, and the other three ratios are along for the ride.</p>

<h2>Feed it a firm</h2>

<p>The sliders are the four ratios. The score is the same line. The diamond on both charts is you. Costco is the set of rough figures from the book, and it lands where the chapter said it would.</p>

<div class="lda-controls" id="presets"></div>
<div class="lda-slider"><label>Working capital / assets <output id="out-wc"></output><input id="sl-wc" type="range" min="-1.8" max="1" step="any"></label></div>
<div class="lda-slider"><label>Retained earnings / assets <output id="out-re"></output><input id="sl-re" type="range" min="-5" max="1.2" step="any"></label></div>
<div class="lda-slider"><label>EBIT / assets <output id="out-ebit"></output><input id="sl-ebit" type="range" min="-1.1" max="0.4" step="any"></label></div>
<div class="lda-slider"><label>Book equity / liabilities <output id="out-be"></output><input id="sl-be" type="range" min="-0.6" max="10.5" step="any"></label></div>
<div class="lda-readout" id="readout"></div>
<p class="lda-note" id="preset-blurb"></p>

<p>Try "Costco, but Hertz's working capital". One ratio, and the score gives up and crosses zero. That is the 2.19 weight, felt by hand. Then try Altman's average failed manufacturer and his average survivor. I have plugged his equity ratio in even though his is a market value and ours is book, so don't treat the number as a Z-score. The point of the preset is the gap. His average failure still lands on the bust side of this wobbly modern line, and his average survivor lands a long way onto the safe side. The 1968 clouds were far enough apart to survive a slightly different fourth ratio.</p>

<h2>Why these weights are not his</h2>

<p>Put the samples next to each other and the rhyme falls apart. Altman's columns are from the 1968 paper. The other two are this file, means, not medians.</p>

<div class="lda-tablewrap">
<table class="lda-table lda-compare">
<colgroup>
<col>
<col style="width:16%">
<col style="width:16%">
<col style="width:16%">
<col style="width:16%">
</colgroup>
<thead>
<tr>
<th rowspan="2">Ratio</th>
<th colspan="2">Altman, 1968</th>
<th colspan="2">This file</th>
</tr>
<tr>
<th>Failed</th>
<th>Survived</th>
<th>Filed</th>
<th>Survived</th>
</tr>
</thead>
<tbody>
<tr>
<td>Working capital / assets</td>
<td>−6%</td><td>41%</td>
<td><?php echo h($pct($mean(true, 'wc'))); ?></td>
<td><?php echo h($pct($mean(false, 'wc'))); ?></td>
</tr>
<tr>
<td>Retained earnings / assets</td>
<td>−63%</td><td>36%</td>
<td><?php echo h($pct($mean(true, 're'))); ?></td>
<td><?php echo h($pct($mean(false, 're'))); ?></td>
</tr>
<tr>
<td>EBIT / assets</td>
<td>−32%</td><td>15%</td>
<td><?php echo h($pct($mean(true, 'ebit'))); ?></td>
<td><?php echo h($pct($mean(false, 'ebit'))); ?></td>
</tr>
<tr>
<td>Equity / liabilities</td>
<td>40%</td><td>248%</td>
<td><?php echo h($pct($mean(true, 'be'))); ?></td>
<td><?php echo h($pct($mean(false, 'be'))); ?></td>
</tr>
</tbody>
</table>
</div>
<p class="lda-note">His equity ratio is the market value of the shares over liabilities. The two columns for this file are book equity.</p>

<p>His failed firms had negative working capital and his healthy manufacturers had working capital equal to about 40 percent of assets. Ours differ too, −14 percent against +22 percent, a real gap, a smaller one. Earnings in his sample were −32 percent of assets against +15 percent. In this file the averages are −17 percent and −12 percent. The "healthy" average is a loss.</p>

<p>Retained earnings is the tell. Both of our groups average about −50 percent of assets. The same number. His were −63 percent against +36 percent, which is why that ratio dominated his F statistics and why his weight on it is positive and large. In the modern grab-bag, half the survivor pile has never retained anything. They are young, or they are biotechs, or they bought growth. The average is being yanked down by Ironwood, Immunic, Halozyme, Zogenix. The median survivor is only about <?php echo h($pct($median(false, 're'))); ?>. The median failure is about <?php echo h($pct($median(true, 're'))); ?>. There is a median gap. The model does not fit the median. It fits the cloud, and the survivor cloud is a mess, so the mean gap is zero and the fitted weight has nothing honest to hold onto.</p>

<p>It then gets worse, because retained earnings and EBIT move together here. The correlation is about 0.7. Once earnings are in the score, retained earnings has little left to say, and the leftover comes out with the wrong sign. The weight is not "the effect of retained earnings". It is whatever is left after the other three ratios have had their say, estimated from 50 rows. With a correlation like that and a couple of extreme firms, the leftover is noise. I would not interpret that −0.37 as a fact about bankruptcy. I would interpret it as the sample being too small and too strange for a partial effect.</p>

<p>Book equity looks separated if you stare at the mean, about 1.09 against 0.06. Immunic's 10.5 is sitting inside the survivor mean. The medians are about <?php echo h(number_format($median(false, 'be'), 2)); ?> and <?php echo h(number_format($median(true, 'be'), 2)); ?>. Still a gap. Smaller than the mean suggests. And the one insane point inflates the scatter, which is exactly the situation where discriminant analysis turns the weight down. A direction that is really "Immunic versus everyone" is not a direction you want to bet on.</p>

<p>Altman kept refitting for the same underlying reason. The world the weights were estimated in went away. He has a Z' that swaps market equity for book equity, for private firms. Z'' drops sales over assets, for firms that aren't manufacturers, and the zones people quote for that one are above 2.6 and below 1.1. A 1995 version for emerging-market bonds uses those same four ratios and adds a constant, 3.25, so the number lines up with US bond-rating bands. He wrote in the original paper that a 20-year window was already a compromise because average ratios drift. Later he noted that by the late 1990s a much larger share of ordinary industrial firms had a Z under 1.81, and that a lot of the rise in average Z was the stock market inflating the equity ratio. A formula is a picture of its sample. His sample was postwar American manufacturers of a modest size. This one is a Wikipedia page and a spreadsheet, with a bond ticker in it.</p>

<p>If you score these 50 with his Z'' weights and don't refit anything, you get a ranking in the same neighbourhood. His published cutoffs do not travel. The average survivor in this file would not clear a "safe" line built for profitable manufacturers, because the average survivor here is not one. Refitting the weights bought two firms over a single ratio. It did not uncover a signal that wasn't already in the accounts.</p>

<h2>So is it the right tool?</h2>

<p>For the lesson, yes. You can write every weight on a card. You can see the cut. You can argue with a particular firm, and several of the particular firms are funny. The moment the model is a forest of trees, the mistake stops being inspectable, and with 50 rows you were not entitled to the extra machinery. If the only thing you take from machine learning is "a weighted sum, fitted so two groups land on opposite sides of a cut, and no better than the data you handed it", you have the part that still matters when the models get fancy.</p>

<p>For the job Altman actually had, yes, with the warnings he printed. He wanted weights on several ratios at once, the output had to be a formula, and discriminant analysis was the classification method a statistician in 1968 would fit. Beaver had done the one-ratio version and doubted the multivariate one. A discussant told him to try it. Altman tried it. The groups were far apart, so the bell-curve assumption and the equal-scatter assumption were not what carried the result. The fresh 25 bankruptcies are the evidence that those ratios really did look different a year before a manufacturing failure, in that era, in that size range. Ninety-six percent on a fresh set of failures is a real finding. It is a finding about manufacturers that failed between the war and the Great Society, measured the year before they filed.</p>

<p>For deciding whether a given company will file next year, it is a blunt instrument, and this rerun is the demonstration rather than a rhetorical one.</p>

<p>The sample is balanced and tiny. Fifty firms, chosen because the label was already known. Real filings are a small fraction of listed companies. A 70 percent hit rate on a 50/50 quiz does not survive contact with the market. Point a cut tuned on equal group sizes at a world where 2 percent of firms file, and you will accuse a lot of living firms. Altman watched this happen to his own score. The Type II errors, calling a firm distressed when it does not fail, grew. By the late sample a large minority of ordinary firms had a Z that his original cut would have called dangerous. He ended up recommending the bottom of the grey zone, 1.81, rather than 2.675, because the old "optimal" cut was crying wolf. The score remained useful as a ranking. The zones needed updating because the world moved, and because a matched sample does not know the base rate.</p>

<p>The errors here have a shape, which is more informative than the 35 out of 50. The line misses ordinary bad businesses whose accounts have not fallen off a cliff, and it panics at banks and at biotechs that fund losses with equity. Those are the industries its ratios were built for, showing through. Add David's Tea, which is labelled a survivor and did in fact seek protection, and the line misses that one too. The spreadsheet's mistakes and the model's mistakes are not the same kind of mistake, and both of them are in the number.</p>

<p>Ratios are skewed, and one firm moves a covariance. Immunic moves this one. Capping extreme ratios, or allowing the boundary to bend, would change the weights. With 50 rows I wouldn't trust those variants either. I would want a lot more filings, an industry, and a proper held-out period. Fit on one decade, score the next. He did versions of that. This page doesn't. There isn't enough here to do it honestly.</p>

<p>If I were building a screen I actually meant to use, I would use logistic regression, or a penalised version of it. I would get a probability, I would not have to pretend the ratios are bell-shaped or that the two groups spread out the same way, and I would have a natural place to put the real frequency of filings back in. I would include industry, because sales over assets and working capital in a bank are traps, and this file walked into both. I would not balance the sample and then forget I had done it. I would judge the model on filings it didn't get to see, and I would look harder at the misses than at the hit rate. On this particular table of 50, logit would draw almost the same line, because the signal is weak and roughly linear and there are four columns. The upgrade matters when there are thousands of firms and the number is supposed to mean a rate.</p>

<p>What I would keep from him, even then, is the discipline at the start. The ratios have to mean something before the fit. Debt against earning power is a reason a firm dies. A column that happens to line up in one sample of 50 is how you reinvent the classic stupid correlation, the one where margarine consumption tracks the divorce rate. The algorithm will happily fit that. The line can only rearrange facts you were right to hand it.</p>

<h2>The 50 firms</h2>

<p>Sorted by the score, healthiest first. A red "wrong" is the line disagreeing with the label in the file. The label is not gospel. David's Tea is the obvious example.</p>

<details class="lda-details">
<summary>Show the full table</summary>
<div class="lda-tablewrap">
<table class="lda-table lda-firms">
<thead>
<tr>
<th>Firm</th><th>Label</th><th>Accounts</th>
<th>WC/TA</th><th>RE/TA</th><th>EBIT/TA</th><th>Equity/liab.</th>
<th>Score</th><th>Line</th>
</tr>
</thead>
<tbody>
<?php foreach ($rows as $f):
    $callBust = $f['h'] < 0;
    $wrong = $callBust !== $f['bust'];
    $label = $f['bust'] ? ('Filed ' . (int) $f['year']) : 'Survivor pile';
?>
<tr>
<td><?php echo h($firmLabel($f)); ?><?php if ($f['note'] !== ''): ?> *<?php endif; ?></td>
<td><?php echo h($label); ?></td>
<td><?php echo h($f['date']); ?></td>
<td><?php echo h($pct($f['wc'], 1)); ?></td>
<td><?php echo h($pct($f['re'], 1)); ?></td>
<td><?php echo h($pct($f['ebit'], 1)); ?></td>
<td><?php echo h(number_format($f['be'], 2)); ?></td>
<td><?php echo h(number_format($f['h'], 2)); ?></td>
<td class="<?php echo $wrong ? 'lda-miss' : ''; ?>"><?php echo $callBust ? 'bust' : 'survivor'; ?><?php echo $wrong ? ', wrong' : ''; ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<p class="lda-note">* David's Tea sought creditor protection in 2020 and is still labelled a survivor here. TPVY is a listed note, not common stock. Banco Macro and NatWest are banks. Ratios are the book's figures, shown as percentages of assets except book equity, which is a multiple of liabilities.</p>
</details>

<p>The Python for this fit, and the files, are the first machine learning chapter of the <a href="https://ai-investor.com/book/">yellow book</a>. This page is that argument without the notebook. Please don't mortgage anything because a line said Costco is fine. It is a classroom model on 50 annual reports, two of which aren't quite companies in the sense the ratios assume, and one of which filed while labelled as a survivor.</p>

<div id="lda-tip" class="lda-tip" hidden></div>
<script>
const MODEL = <?php echo json_encode($model, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
const W = MODEL.weights;
const B = MODEL.intercept;

function health(p) {
    return B + W.wc * p.wc + W.re * p.re + W.ebit * p.ebit + W.be * p.be;
}
function signed(x, d) {
    const n = Math.abs(x).toFixed(d);
    return (x < 0 ? "\u2212" : "+") + n;
}
function pct(x) {
    const n = Math.abs(x * 100).toFixed(0);
    return (x < 0 ? "\u2212" : "") + n + "%";
}
function firmName(f) {
    if (f.name && f.name.toLowerCase() !== f.ticker.toLowerCase()) return f.name;
    return f.name || f.ticker;
}

const state = { wc: 0, re: 0, ebit: 0, be: 0, preset: "costco" };
const tip = document.getElementById("lda-tip");

function svgEl(name, attrs) {
    const node = document.createElementNS("http://www.w3.org/2000/svg", name);
    for (const k in attrs) node.setAttribute(k, attrs[k]);
    return node;
}
function clear(node) {
    while (node.firstChild) node.removeChild(node.firstChild);
}

function showTip(ev, lines) {
    tip.hidden = false;
    tip.textContent = "";
    lines.forEach(function (line, i) {
        if (i) tip.appendChild(document.createElement("br"));
        tip.appendChild(document.createTextNode(line));
    });
    const pad = 14;
    let x = ev.clientX + pad;
    let y = ev.clientY + pad;
    tip.style.left = x + "px";
    tip.style.top = y + "px";
    const r = tip.getBoundingClientRect();
    if (r.right > window.innerWidth - 8) tip.style.left = (ev.clientX - r.width - pad) + "px";
    if (r.bottom > window.innerHeight - 8) tip.style.top = (ev.clientY - r.height - pad) + "px";
}
function hideTip() { tip.hidden = true; }

function tipLines(f) {
    const h = health(f);
    const call = h < 0 ? "calls bust" : "calls survivor";
    const happened = f.bust ? ("Filed " + f.year) : "In the survivor pile";
    const lines = [
        firmName(f) + " (" + f.ticker + ")",
        happened + " \u00b7 accounts " + f.date,
        "WC/assets " + pct(f.wc),
        "RE/assets " + pct(f.re),
        "EBIT/assets " + pct(f.ebit),
        "Book equity/liab. " + f.be.toFixed(2),
        "H " + signed(h, 2) + " \u00b7 " + call
    ];
    if (f.note) lines.push(f.note);
    return lines;
}

function drawScatter() {
    const host = document.getElementById("scatter");
    clear(host);
    const Wd = Math.max(320, host.clientWidth || 640);
    const Ht = Math.round(Wd * 0.72);
    const m = { l: 52, r: 14, t: 16, b: 44 };
    const svg = svgEl("svg", { viewBox: "0 0 " + Wd + " " + Ht, width: Wd, height: Ht, role: "img", "aria-label": "Working capital against book equity for 50 firms" });
    host.appendChild(svg);
    const x0 = -1.9, x1 = 1.05, y0 = -0.75, y1 = 3.65;
    const X = function (v) { return m.l + (v - x0) / (x1 - x0) * (Wd - m.l - m.r); };
    const Y = function (v) { return m.t + (y1 - v) / (y1 - y0) * (Ht - m.t - m.b); };
    svg.appendChild(svgEl("rect", { x: m.l, y: m.t, width: Wd - m.l - m.r, height: Ht - m.t - m.b, fill: "#fbfcfd" }));
    [-1.5, -1, -0.5, 0, 0.5, 1].forEach(function (t) {
        const x = X(t);
        svg.appendChild(svgEl("line", { x1: x, x2: x, y1: m.t, y2: Ht - m.b, stroke: "#e3eaee" }));
        const label = svgEl("text", { x: x, y: Ht - m.b + 16, "text-anchor": "middle", "font-size": "13", fill: "#3d4c55" });
        label.textContent = pct(t);
        svg.appendChild(label);
    });
    [-0.5, 0, 1, 2, 3].forEach(function (t) {
        const y = Y(t);
        svg.appendChild(svgEl("line", { x1: m.l, x2: Wd - m.r, y1: y, y2: y, stroke: "#e3eaee" }));
        const label = svgEl("text", { x: m.l - 6, y: y + 4, "text-anchor": "end", "font-size": "13", fill: "#3d4c55" });
        label.textContent = t.toFixed(1);
        svg.appendChild(label);
    });
    const xlab = svgEl("text", { x: (m.l + Wd - m.r) / 2, y: Ht - 6, "text-anchor": "middle", "font-size": "14", fill: "#243038" });
    xlab.textContent = "working capital / assets";
    svg.appendChild(xlab);
    const ylab = svgEl("text", { x: 14, y: (m.t + Ht - m.b) / 2, "text-anchor": "middle", "font-size": "14", fill: "#243038", transform: "rotate(-90 14 " + ((m.t + Ht - m.b) / 2) + ")" });
    ylab.textContent = "book equity / liabilities";
    svg.appendChild(ylab);

    MODEL.firms.forEach(function (f) {
        const wrong = (health(f) < 0) !== f.bust;
        const off = f.be > y1;
        const cx = X(Math.max(x0, Math.min(x1, f.wc)));
        const cy = Y(Math.max(y0, Math.min(y1 - 0.08, f.be)));
        const dot = svgEl(f.bust ? "rect" : "circle", f.bust ? {
            x: cx - 5, y: cy - 5, width: 10, height: 10,
            fill: "#a33b46", stroke: wrong ? "#1c1c1c" : "#7d242e", "stroke-width": wrong ? 2.4 : 0.6
        } : {
            cx: cx, cy: cy, r: 7,
            fill: "#1d6f7a", stroke: wrong ? "#1c1c1c" : "#14545c", "stroke-width": wrong ? 2.4 : 0.6
        });
        dot.style.cursor = "pointer";
        const enter = function (ev) { showTip(ev, tipLines(f)); };
        dot.addEventListener("pointerenter", enter);
        dot.addEventListener("pointermove", enter);
        dot.addEventListener("pointerleave", hideTip);
        svg.appendChild(dot);
        if (off) {
            const tag = svgEl("text", { "font-size": "13", fill: "#243038", "text-anchor": "end" });
            tag.textContent = firmName(f) + ", " + f.be.toFixed(1);
            svg.appendChild(tag);
            const plotLeft = m.l + 4;
            let x = cx - 10;
            let y = Math.max(13, cy + 3);
            tag.setAttribute("x", x);
            tag.setAttribute("y", y);
            if (tag.getBBox().x < plotLeft) {
                tag.setAttribute("text-anchor", "start");
                tag.setAttribute("x", plotLeft);
            }
        }
    });

    const dx = X(Math.max(x0, Math.min(x1, state.wc)));
    const dy = Y(Math.max(y0, Math.min(y1 - 0.08, state.be)));
    const diamond = svgEl("path", {
        d: "M " + dx + " " + (dy - 8) + " L " + (dx + 7) + " " + dy + " L " + dx + " " + (dy + 8) + " L " + (dx - 7) + " " + dy + " Z",
        fill: "#e2a100", stroke: "#243038", "stroke-width": 1
    });
    svg.appendChild(diamond);
}

function stackDots(list, X, gapX) {
    const levels = [];
    list.slice().sort(function (a, b) { return health(a) - health(b); }).forEach(function (f) {
        const x = X(health(f));
        let level = 0;
        while (level < levels.length && x - levels[level] < gapX) level++;
        if (level === levels.length) levels.push(x);
        else levels[level] = x;
        f._x = x;
        f._level = level;
    });
    return levels.length || 1;
}

function drawStrip() {
    const host = document.getElementById("strip");
    clear(host);
    const Wd = Math.max(320, host.clientWidth || 640);
    const m = { l: 72, r: 12, t: 22, b: 54 };
    const h0 = -3.7, h1 = 4.5;
    const X = function (v) { return m.l + (v - h0) / (h1 - h0) * (Wd - m.l - m.r); };
    const gapX = 16;
    const step = 16;
    const survivors = MODEL.firms.filter(function (f) { return !f.bust; });
    const filed = MODEL.firms.filter(function (f) { return f.bust; });
    const nS = stackDots(survivors, X, gapX);
    const nF = stackDots(filed, X, gapX);
    const panelS = 12 + nS * step;
    const panelF = 12 + nF * step;
    const split = 22;
    const Ht = m.t + panelS + split + panelF + m.b;
    const svg = svgEl("svg", { viewBox: "0 0 " + Wd + " " + Ht, width: Wd, height: Ht, role: "img", "aria-label": "Two histograms of the fitted health score, one for firms that had not filed and one for firms that had" });
    host.appendChild(svg);
    const baseS = m.t + panelS;
    const topF = baseS + split;
    const baseF = topF + panelF;

    function backdrop(top, bot) {
        svg.appendChild(svgEl("rect", { x: m.l, y: top, width: Math.max(0, X(0) - m.l), height: bot - top, fill: "#f6e8e8" }));
        svg.appendChild(svgEl("rect", { x: X(0), y: top, width: Math.max(0, Wd - m.r - X(0)), height: bot - top, fill: "#e4f1f2" }));
        svg.appendChild(svgEl("line", { x1: X(0), x2: X(0), y1: top, y2: bot, stroke: "#243038", "stroke-width": 1.3 }));
        svg.appendChild(svgEl("line", { x1: m.l, x2: Wd - m.r, y1: bot, y2: bot, stroke: "#9aadb6", "stroke-width": 1 }));
    }
    backdrop(m.t, baseS);
    backdrop(topF, baseF);

    const hx = Math.max(h0, Math.min(h1, health(state)));
    svg.appendChild(svgEl("line", { x1: X(hx), x2: X(hx), y1: m.t, y2: baseS, stroke: "#e2a100", "stroke-width": 1.4 }));
    svg.appendChild(svgEl("line", { x1: X(hx), x2: X(hx), y1: topF, y2: baseF, stroke: "#e2a100", "stroke-width": 1.4 }));

    function drawGroup(list, base) {
        list.forEach(function (f) {
            const wrong = (health(f) < 0) !== f.bust;
            const cy = base - 8 - f._level * step;
            f._y = cy;
            const dot = svgEl(f.bust ? "rect" : "circle", f.bust ? {
                x: f._x - 5.5, y: cy - 5.5, width: 11, height: 11,
                fill: "#a33b46", stroke: wrong ? "#1c1c1c" : "#7d242e", "stroke-width": wrong ? 2.2 : 0.6
            } : {
                cx: f._x, cy: cy, r: 6,
                fill: "#1d6f7a", stroke: wrong ? "#1c1c1c" : "#14545c", "stroke-width": wrong ? 2.2 : 0.6
            });
            dot.style.cursor = "pointer";
            const enter = function (ev) { showTip(ev, tipLines(f)); };
            dot.addEventListener("pointerenter", enter);
            dot.addEventListener("pointermove", enter);
            dot.addEventListener("pointerleave", hideTip);
            svg.appendChild(dot);
        });
    }
    drawGroup(survivors, baseS);
    drawGroup(filed, baseF);

    const gy = baseS + split / 2;
    const diamond = svgEl("path", {
        d: "M " + X(hx) + " " + (gy - 7) + " L " + (X(hx) + 7) + " " + gy + " L " + X(hx) + " " + (gy + 7) + " L " + (X(hx) - 7) + " " + gy + " Z",
        fill: "#e2a100", stroke: "#243038", "stroke-width": 1
    });
    svg.appendChild(diamond);

    [-3, -2, -1, 0, 1, 2, 3, 4].forEach(function (t) {
        const label = svgEl("text", { x: X(t), y: Ht - 32, "text-anchor": "middle", "font-size": "12", fill: "#3d4c55" });
        label.textContent = String(t);
        svg.appendChild(label);
    });
    const rowS = svgEl("text", { x: m.l - 8, y: (m.t + baseS) / 2, "text-anchor": "end", "dominant-baseline": "middle", "font-size": "12", fill: "#1d6f7a" });
    rowS.textContent = "not filed";
    svg.appendChild(rowS);
    const rowB = svgEl("text", { x: m.l - 8, y: (topF + baseF) / 2, "text-anchor": "end", "dominant-baseline": "middle", "font-size": "12", fill: "#a33b46" });
    rowB.textContent = "filed";
    svg.appendChild(rowB);
    const zoneB = svgEl("text", { x: (m.l + X(0)) / 2, y: 14, "text-anchor": "middle", "font-size": "12", fill: "#a33b46" });
    zoneB.textContent = "calls bust";
    svg.appendChild(zoneB);
    const zoneS = svgEl("text", { x: (X(0) + Wd - m.r) / 2, y: 14, "text-anchor": "middle", "font-size": "12", fill: "#1d6f7a" });
    zoneS.textContent = "calls survivor";
    svg.appendChild(zoneS);
    const xlab = svgEl("text", { x: (m.l + Wd - m.r) / 2, y: Ht - 8, "text-anchor": "middle", "font-size": "13", fill: "#243038" });
    xlab.textContent = "health score";
    svg.appendChild(xlab);
}

function drawReadout() {
    const h = health(state);
    const box = document.getElementById("readout");
    box.textContent = "";
    const head = document.createElement("strong");
    head.textContent = "H = " + signed(h, 2) + ".  " + (h < 0 ? "The line files this with the bankrupt group." : "The line files this with the survivors.");
    box.appendChild(head);
    const parts = [
        ["intercept", B],
        ["working capital", W.wc * state.wc],
        ["retained earnings", W.re * state.re],
        ["EBIT", W.ebit * state.ebit],
        ["book equity", W.be * state.be]
    ];
    const grid = document.createElement("div");
    grid.className = "lda-split";
    parts.forEach(function (p) {
        const a = document.createElement("div");
        a.textContent = p[0];
        const c = document.createElement("div");
        c.textContent = signed(p[1], 3);
        grid.appendChild(a);
        grid.appendChild(c);
    });
    box.appendChild(grid);
    document.getElementById("out-wc").textContent = pct(state.wc);
    document.getElementById("out-re").textContent = pct(state.re);
    document.getElementById("out-ebit").textContent = pct(state.ebit);
    document.getElementById("out-be").textContent = state.be.toFixed(2);
}

function syncSliders() {
    document.getElementById("sl-wc").value = state.wc;
    document.getElementById("sl-re").value = state.re;
    document.getElementById("sl-ebit").value = state.ebit;
    const be = document.getElementById("sl-be");
    be.max = String(Math.max(3.5, state.be));
    be.value = state.be;
}

function render() {
    drawScatter();
    drawStrip();
    drawReadout();
    document.querySelectorAll("#presets button").forEach(function (btn) {
        btn.setAttribute("aria-pressed", btn.dataset.id === state.preset ? "true" : "false");
    });
    const preset = MODEL.presets.find(function (p) { return p.id === state.preset; });
    document.getElementById("preset-blurb").textContent = preset ? preset.blurb : "Sliders are off any preset. The diamond follows you.";
}

function applyPreset(p) {
    if (p.ticker) {
        const f = MODEL.firms.find(function (firm) { return firm.ticker === p.ticker; });
        state.wc = f.wc; state.re = f.re; state.ebit = f.ebit; state.be = f.be;
    } else {
        state.wc = p.wc; state.re = p.re; state.ebit = p.ebit; state.be = p.be;
    }
    state.preset = p.id;
    syncSliders();
    render();
}

const presetHost = document.getElementById("presets");
MODEL.presets.forEach(function (p) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.dataset.id = p.id;
    btn.textContent = p.label;
    btn.addEventListener("click", function () { applyPreset(p); });
    presetHost.appendChild(btn);
});
["wc", "re", "ebit", "be"].forEach(function (key) {
    document.getElementById("sl-" + key).addEventListener("input", function (ev) {
        state[key] = parseFloat(ev.target.value);
        state.preset = "";
        render();
    });
});

let resizeTimer = null;
window.addEventListener("resize", function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(render, 120);
});
applyPreset(MODEL.presets[0]);
const hertz = MODEL.firms.find(function (f) { return f.ticker === "HTZ"; });
if (Math.abs(health(hertz) - hertz.h) > 1e-6) {
    console.error("LDA score mismatch", health(hertz), hertz.h);
}
</script>
<?php render_entry_end(); ?>
