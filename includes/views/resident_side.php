<?php
/*
 * Resident page: side column (repairs, roommates, check-out).
 * Part of owner/resident.php (loaded with require; it uses that page's variables).
 */
?>
    <aside>
        <div class="card pad">
            <h2>Details</h2>
            <dl class="summary-list summary-list--flush">
                <div><dt>Phone</dt><dd><a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a></dd></div>
                <?php if ($r['email']): ?><div><dt>E-mail</dt><dd><?= e($r['email']) ?></dd></div><?php endif; ?>
                <?php if ($r['school']): ?><div><dt>School</dt><dd><?= e($r['school']) ?></dd></div><?php endif; ?>
                <?php if ($r['guardian_name'] || $r['guardian_phone']): ?><div><dt>Guardian</dt><dd><?= e($r['guardian_name']) ?><?= $r['guardian_phone'] ? '<br><a href="tel:' . e($r['guardian_phone']) . '">' . e($r['guardian_phone']) . '</a>' : '' ?></dd></div><?php endif; ?>
                <div><dt>Checked in</dt><dd><?= e(fmt_date($r['check_in'])) ?></dd></div>
                <?php if ($r['check_out']): ?><div><dt>Checked out</dt><dd><?= e(fmt_date($r['check_out'])) ?></dd></div><?php endif; ?>
                <div><dt>Source</dt><dd><?= $r['booking_id'] ? 'Online booking' : 'Walk-in' ?></dd></div>
                <?php if ($roommates): ?><div><dt>Roommates</dt><dd><?php foreach ($roommates as $m): ?><a href="<?= e(url('owner/resident.php?id=' . $m['id'])) ?>"><?= e($m['full_name']) ?></a><br><?php endforeach; ?></dd></div><?php endif; ?>
                <?php if ($r['notes']): ?><div><dt>Notes</dt><dd><?= e($r['notes']) ?></dd></div><?php endif; ?>
            </dl>
        </div>

        <?php if ($r['status'] === 'active'): ?>
            <?php if ($r['balance'] > 0): ?>
                <form method="post" class="card pad">
                    <?= csrf_field() ?><input type="hidden" name="action" value="remind">
                    <h2>Balance reminder</h2>
                    <p class="muted small">Sends an SMS to <?= e($r['phone']) ?> saying <?= money($r['balance']) ?> is left to pay.</p>
                    <button class="btn btn--ghost btn--block" type="submit"><?= icon('phone') ?>Send SMS reminder</button>
                </form>
            <?php endif; ?>
            <form method="post" class="card pad"><input type="hidden" name="confirm_question" value="Check out <?= e($r['full_name']) ?>? Their bed becomes free.">
                <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
                <h2>Check out</h2>
                <div class="field">
                    <label for="check_out">Check-out date</label>
                    <input id="check_out" name="check_out" type="date" value="<?= date('Y-m-d') ?>">
                </div>
                <button class="btn btn--danger-ghost btn--block" type="submit">Check out resident</button>
            </form>
        <?php endif; ?>
    </aside>
