<?php
/*
 * Hostel page: reviews, rating breakdown and the review form.
 * Part of hostel.php (loaded with require; it uses that page's variables).
 */
?>
        <!-- Feature 6: reviews -->
        <section class="block" id="reviews">
            <h2>Reviews from past students</h2>
            <?php if ($reviews): ?>
                <div class="review-summary">
                    <div class="review-score">
                        <b><?= e($h['avg_rating']) ?></b>
                        <?= stars((float) $h['avg_rating']) ?>
                        <span class="muted small"><?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?></span>
                    </div>
                    <div class="review-bars">
                        <?php for ($s = 5; $s >= 1; $s--): $pct = round($breakdown[$s] / count($reviews) * 100); ?>
                            <div class="review-bar"><span><?= $s ?> ★</span><span class="bar"><span style="width: <?= $pct ?>%"></span></span><span><?= $breakdown[$s] ?></span></div>
                        <?php endfor; ?>
                    </div>
                </div>
                <ul class="review-list">
                    <?php foreach ($reviews as $r): ?>
                        <li class="review">
                            <div class="review__head">
                                <span class="avatar"><?= e(mb_substr($r['full_name'], 0, 1)) ?></span>
                                <div><b><?= e($r['full_name']) ?></b><span class="muted small"><?= e(time_ago($r['created_at'])) ?></span></div>
                                <?= stars((float) $r['rating'], 'stars--sm') ?>
                            </div>
                            <p><?= nl2br(e($r['comment'])) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted">No reviews yet.</p>
            <?php endif; ?>

            <?php if ($can_review): ?>
                <form class="review-form card" method="post" action="<?= e(url('review.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="hostel_id" value="<?= $id ?>">
                    <h3><?= $my_review ? 'Update your review' : 'Write a review' ?></h3>
                    <fieldset class="star-input">
                        <legend class="sr-only">Your rating</legend>
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>"<?= checked((int) ($my_review['rating'] ?? 0) === $s) ?> required>
                            <label for="star<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>"><?= icon('star') ?></label>
                        <?php endfor; ?>
                    </fieldset>
                    <div class="field">
                        <label for="comment">Your experience</label>
                        <textarea id="comment" name="comment" rows="3" maxlength="1000" required placeholder="Water, light, security, the owner, noise..."><?= e($my_review['comment'] ?? '') ?></textarea>
                    </div>
                    <button class="btn" type="submit">Post review</button>
                </form>
            <?php elseif ($me && $me['role'] === 'student'): ?>
                <p class="muted small">You can review this hostel after a confirmed stay here.</p>
            <?php endif; ?>
        </section>
