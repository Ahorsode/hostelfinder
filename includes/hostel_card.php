<?php
/** One hostel card in a grid. Expects $h (a row from hostel_summary_columns()). */
$link = url('hostel.php?id=' . (int) $h['id']);
?>
<article class="hostel-card card">
    <a class="hostel-card__img" href="<?= e($link) ?>">
        <img src="<?= e(img_url($h['cover'])) ?>" alt="<?= e($h['name']) ?>" loading="lazy">
        <span class="tag tag--verified"><?= icon('shield') ?>Verified</span>
        <?php if ((int) $h['beds_left'] === 0): ?><span class="tag tag--full">Full</span><?php endif; ?>
    </a>
    <div class="hostel-card__body">
        <div class="hostel-card__top">
            <h3><a href="<?= e($link) ?>"><?= e($h['name']) ?></a></h3>
            <?php if ($h['avg_rating']): ?>
                <span class="rating-pill"><?= icon('star') ?><?= e($h['avg_rating']) ?> <small>(<?= (int) $h['review_count'] ?>)</small></span>
            <?php endif; ?>
        </div>
        <p class="hostel-card__meta"><?= icon('pin') ?><?= e($h['area']) ?> &middot; <?= e(number_format((float) $h['distance_km'], 1)) ?> km to <?= e($h['campus_short']) ?></p>
        <div class="hostel-card__foot">
            <p class="price"><small>from</small> <?= money($h['min_price']) ?><small>/year</small></p>
            <?= compare_button((int) $h['id']) ?>
        </div>
    </div>
</article>
