<?php
// Admin: list users and suspend / re-activate accounts
require __DIR__ . '/../includes/functions.php';

$me = require_login('admin');

if (is_post()) {
    csrf_check();
    $target = row('SELECT * FROM users WHERE id = ?', [(int) input('user_id')]);
    if ($target && (int) $target['id'] !== (int) $me['id']) {
        $active = input('action') === 'activate' ? 1 : 0;
        q('UPDATE users SET is_active = ? WHERE id = ?', [$active, $target['id']]);
        if (!$active && $target['role'] === 'owner') {
            // A suspended owner's hostels disappear from search until reviewed again
            q("UPDATE hostels SET status = 'suspended', admin_note = 'Owner account suspended' WHERE owner_id = ? AND status = 'verified'", [$target['id']]);
        }
        flash('success', $target['full_name'] . ($active ? ' can log in again.' : ' has been suspended.'));
    }
    redirect('admin/users.php?' . http_build_query(['role' => input('role'), 'q' => input('q')]));
}

$roles = ['' => 'All', 'student' => 'Students', 'owner' => 'Owners', 'admin' => 'Admins'];
$role = input('role');
if (!isset($roles[$role])) $role = '';
$search = input('q');

$where = [];
$params = [];
if ($role !== '')   { $where[] = 'u.role = ?'; $params[] = $role; }
if ($search !== '') { $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($params, "%$search%", "%$search%", "%$search%"); }

$users = rows('SELECT u.*, c.short_name AS campus_short,
        (SELECT COUNT(*) FROM hostels h WHERE h.owner_id = u.id) AS hostels,
        (SELECT COUNT(*) FROM bookings b WHERE b.student_id = u.id) AS bookings
    FROM users u LEFT JOIN campuses c ON c.id = u.campus_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY u.created_at DESC LIMIT 200', $params);

$page_title = 'Users';
$nav = 'admin-users';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head">
    <h1>Users</h1>
</section>
<section class="container">
    <div class="toolbar">
        <nav class="tabs" aria-label="Filter by role">
            <?php foreach ($roles as $key => $label): ?>
                <a href="<?= e(url('admin/users.php?' . http_build_query(['role' => $key, 'q' => $search]))) ?>"<?= $role === $key ? ' class="is-active"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="get" class="inline-form">
            <input type="hidden" name="role" value="<?= e($role) ?>">
            <label class="sr-only" for="q">Search</label>
            <input id="q" name="q" value="<?= e($search) ?>" placeholder="Name, e-mail or phone">
            <button class="btn btn--sm" type="submit"><?= icon('search') ?>Search</button>
        </form>
    </div>
    <div class="card table-wrap">
        <table class="table">
            <thead><tr><th>Name</th><th>Role</th><th>Contact</th><th>Activity</th><th>Joined</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><b><?= e($u['full_name']) ?></b><?= $u['campus_short'] ? '<br><span class="muted small">' . e($u['campus_short']) . '</span>' : '' ?></td>
                    <td><?= e(ucfirst($u['role'])) ?></td>
                    <td class="small"><?= e($u['email']) ?><br><?= e($u['phone']) ?></td>
                    <td class="small"><?= $u['role'] === 'owner' ? (int) $u['hostels'] . ' hostels' : ($u['role'] === 'student' ? (int) $u['bookings'] . ' bookings' : '-') ?></td>
                    <td class="small"><?= e(fmt_date($u['created_at'])) ?></td>
                    <td><?= $u['is_active'] ? '<span class="badge badge--verified">Active</span>' : '<span class="badge badge--suspended">Suspended</span>' ?></td>
                    <td class="t-right">
                        <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                            <form method="post" class="inline">
                                <?= csrf_field() ?>
                                <?php if ($u['is_active']): ?><input type="hidden" name="confirm_question" value="Suspend <?= e($u['full_name']) ?>? They will not be able to log in."><?php endif; ?>
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <input type="hidden" name="role" value="<?= e($role) ?>"><input type="hidden" name="q" value="<?= e($search) ?>">
                                <?php if ($u['is_active']): ?>
                                    <button class="btn btn--danger-ghost btn--sm" name="action" value="suspend" type="submit">Suspend</button>
                                <?php else: ?>
                                    <button class="btn btn--ghost btn--sm" name="action" value="activate" type="submit">Re-activate</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
