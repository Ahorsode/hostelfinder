<?php
// Hostel management: income (rent collected) vs expenses, and profit per month
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hid = selected_hostel();
$back = 'owner/finance.php' . ($hid ? '?hostel=' . $hid : '');

if (is_post()) {
    csrf_check();
    if (input('action') === 'add') {
        $hostelId = (int) input('hostel_id');
        $cat = input('category');
        $amount = (int) input('amount');
        $date = input('spent_on');
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!in_array($hostelId, array_map('intval', array_column(owner_hostels(), 'id')), true) || !isset(EXPENSE_CATEGORIES[$cat])) {
            flash('error', 'Choose the hostel and type of expense.');
        } elseif ($amount < 1 || input('description') === '') {
            flash('error', 'Enter what it was for and the amount.');
        } elseif (!$d || $d->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            flash('error', 'Choose a date that is not in the future.');
        } else {
            q('INSERT INTO expenses (hostel_id, category, description, amount, spent_on) VALUES (?, ?, ?, ?, ?)',
                [$hostelId, $cat, mb_substr(input('description'), 0, 200), $amount, $date]);
            flash('success', money($amount) . ' expense saved.');
        }
    } elseif (input('action') === 'delete') {
        $x = row('SELECT x.id FROM expenses x JOIN hostels h ON h.id = x.hostel_id WHERE x.id = ? AND h.owner_id = ?', [(int) input('expense_id'), $me['id']]);
        if ($x) {
            q('DELETE FROM expenses WHERE id = ?', [$x['id']]);
            flash('info', 'Expense deleted.');
        }
    }
    redirect($back);
}

$months = in_array((int) input('months'), [3, 6, 12], true) ? (int) input('months') : 6;
$since = date('Y-m-01', strtotime('-' . ($months - 1) . ' months', strtotime(date('Y-m-01'))));

[$rs, $rp] = hostel_scope('r.hostel_id', $hid);
[$xs, $xp] = hostel_scope('x.hostel_id', $hid);
$incomeByMonth = array_column(rows("SELECT DATE_FORMAT(p.paid_on, '%Y-%m') ym, SUM(p.amount) total FROM rent_payments p JOIN residents r ON r.id = p.resident_id
    WHERE $rs AND p.paid_on >= ? GROUP BY ym", array_merge($rp, [$since])), 'total', 'ym');
$expenseByMonth = array_column(rows("SELECT DATE_FORMAT(x.spent_on, '%Y-%m') ym, SUM(x.amount) total FROM expenses x
    WHERE $xs AND x.spent_on >= ? GROUP BY ym", array_merge($xp, [$since])), 'total', 'ym');

$chart = [];
for ($i = $months - 1; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months", strtotime(date('Y-m-01'))));
    $chart[$ym] = ['in' => (int) ($incomeByMonth[$ym] ?? 0), 'out' => (int) ($expenseByMonth[$ym] ?? 0)];
}
$max = max(1, max(array_map(fn($c) => max($c['in'], $c['out']), $chart)));
$totalIn = array_sum(array_column($chart, 'in'));
$totalOut = array_sum(array_column($chart, 'out'));

$byCategory = rows("SELECT x.category, SUM(x.amount) total FROM expenses x WHERE $xs AND x.spent_on >= ? GROUP BY x.category ORDER BY total DESC", array_merge($xp, [$since]));
$expenses = rows("SELECT x.*, h.name AS hostel_name FROM expenses x JOIN hostels h ON h.id = x.hostel_id WHERE $xs ORDER BY x.spent_on DESC, x.id DESC LIMIT 30", $xp);

$page_title = 'Income & expenses';
$nav = 'manage';
$manage_tab = 'finance';
$manage_title = 'Income & expenses';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/manage_nav.php';
$hq = $hid ? ['hostel' => $hid] : [];
?>
<section class="container">
    <div class="toolbar">
        <nav class="tabs" aria-label="Period">
            <?php foreach ([3, 6, 12] as $m): ?>
                <a href="<?= e(url('owner/finance.php?' . http_build_query($hq + ['months' => $m]))) ?>"<?= $months === $m ? ' class="is-active"' : '' ?>>Last <?= $m ?> months</a>
            <?php endforeach; ?>
        </nav>
        <a class="btn btn--sm" href="#new"><?= icon('plus') ?>Add expense</a>
    </div>

    <div class="stat-grid">
        <div class="stat card"><span>Money in (rent)</span><b><?= money($totalIn) ?></b></div>
        <div class="stat card"><span>Money out (expenses)</span><b><?= money($totalOut) ?></b></div>
        <div class="stat card<?= $totalIn - $totalOut < 0 ? ' stat--danger' : '' ?>"><span>Profit</span><b><?= ($totalIn - $totalOut < 0 ? '-' : '') . money(abs($totalIn - $totalOut)) ?></b>
            <small class="muted"><?= $totalIn ? round(($totalIn - $totalOut) / $totalIn * 100) . '% of income' : '' ?></small></div>
    </div>

    <div class="card chart-card">
        <h2>Money in and out per month</h2>
        <div class="legend"><span class="legend__in">Rent collected</span><span class="legend__out">Expenses</span></div>
        <div class="bar-chart bar-chart--pairs" role="img" aria-label="Income and expenses per month">
            <?php foreach ($chart as $ym => $c): ?>
                <div class="bar-chart__col" title="<?= e(date('F Y', strtotime($ym . '-01'))) ?>: in <?= e(money($c['in'])) ?>, out <?= e(money($c['out'])) ?>">
                    <div class="bar-pair">
                        <span class="bar-chart__bar bar--in" style="height: <?= round($c['in'] / $max * 100) ?>%"></span>
                        <span class="bar-chart__bar bar--out" style="height: <?= round($c['out'] / $max * 100) ?>%"></span>
                    </div>
                    <small><?= e(date('M', strtotime($ym . '-01'))) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap">
            <table class="table table--compact">
                <thead><tr><th>Month</th><th>In</th><th>Out</th><th>Profit</th></tr></thead>
                <tbody>
                <?php foreach (array_reverse($chart, true) as $ym => $c): $p = $c['in'] - $c['out']; ?>
                    <tr><td><?= e(date('F Y', strtotime($ym . '-01'))) ?></td><td><?= money($c['in']) ?></td><td><?= money($c['out']) ?></td><td class="<?= $p < 0 ? 'amount--owed' : 'amount--ok' ?>"><b><?= ($p < 0 ? '-' : '') . money(abs($p)) ?></b></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="two-col">
        <div class="card chart-card">
            <h2>Where the money went</h2>
            <?php if (!$byCategory): ?><p class="muted">No expenses in this period.</p><?php endif; ?>
            <ul class="hbar-list">
                <?php foreach ($byCategory as $c): ?>
                    <li>
                        <div class="hbar-list__label"><b><?= e(EXPENSE_CATEGORIES[$c['category']] ?? $c['category']) ?></b> <span class="muted small"><?= money($c['total']) ?> · <?= $totalOut ? round($c['total'] / $totalOut * 100) : 0 ?>%</span></div>
                        <div class="hbar"><span style="width: <?= $totalOut ? round($c['total'] / $totalOut * 100) : 0 ?>%"></span></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <form method="post" class="card form-card chart-card" id="new">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <h2><?= icon('plus') ?>Add an expense</h2>
            <div class="field-row">
                <div class="field">
                    <label for="x-hostel">Hostel</label>
                    <select id="x-hostel" name="hostel_id">
                        <?php foreach (owner_hostels() as $oh): ?><option value="<?= (int) $oh['id'] ?>"<?= selected($hid, $oh['id']) ?>><?= e($oh['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="x-cat">Type</label>
                    <select id="x-cat" name="category"><?php foreach (EXPENSE_CATEGORIES as $k => $label): ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach; ?></select>
                </div>
            </div>
            <div class="field">
                <label for="x-desc">What for?</label>
                <input id="x-desc" name="description" maxlength="200" required placeholder="e.g. ECG prepaid credit">
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="x-amount">Amount (GH₵)</label>
                    <input id="x-amount" name="amount" type="number" min="1" required>
                </div>
                <div class="field">
                    <label for="x-date">Date</label>
                    <input id="x-date" name="spent_on" type="date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <button class="btn" type="submit">Save expense</button>
        </form>
    </div>

    <h2 class="section-title">Latest expenses</h2>
    <?php if (!$expenses): ?>
        <div class="empty-state card"><p>No expenses recorded yet.</p></div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>What for</th><th>Type</th><?php if (!$hid): ?><th>Hostel</th><?php endif; ?><th>Amount</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($expenses as $x): ?>
                    <tr>
                        <td class="nowrap"><?= e(fmt_date($x['spent_on'])) ?></td>
                        <td><?= e($x['description']) ?></td>
                        <td class="small"><?= e(EXPENSE_CATEGORIES[$x['category']] ?? $x['category']) ?></td>
                        <?php if (!$hid): ?><td class="small"><?= e($x['hostel_name']) ?></td><?php endif; ?>
                        <td class="nowrap"><b><?= money($x['amount']) ?></b></td>
                        <td class="t-right">
                            <form method="post" class="inline"><input type="hidden" name="confirm_question" value="Delete this expense?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="expense_id" value="<?= (int) $x['id'] ?>">
                                <button class="link-btn link-btn--danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
