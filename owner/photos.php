<?php
// Features 3, 9: owner uploads gallery photos (the video tour link is set on the hostel form)
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hostelId = (int) input('hostel');
$h = owner_hostel_or_404($hostelId);

if (is_post()) {
    csrf_check();
    $action = input('action');

    if ($action === 'upload') {
        $files = uploaded_files('photos');
        $caption = mb_substr(input('caption'), 0, 100);
        $saved = 0;
        if (!$files) {
            flash('error', 'Choose a photo to upload.');
        }
        foreach (array_slice($files, 0, 10) as $file) {
            try {
                $path = save_uploaded_image($file);
                q('INSERT INTO hostel_images (hostel_id, file_path, kind, caption) VALUES (?, ?, ?, ?)',
                    [$hostelId, $path, 'photo', $caption !== '' ? $caption : null]);
                $saved++;
            } catch (RuntimeException $ex) {
                flash('error', $file['name'] . ': ' . $ex->getMessage());
            }
        }
        if ($saved) {
            flash('success', $saved . ' photo' . ($saved > 1 ? 's' : '') . ' uploaded.');
        }
    } elseif ($action === 'delete') {
        $img = row('SELECT * FROM hostel_images WHERE id = ? AND hostel_id = ?', [(int) input('image_id'), $hostelId]);
        if ($img) {
            delete_uploaded_file($img['file_path']);
            q('DELETE FROM hostel_images WHERE id = ?', [$img['id']]);
            flash('success', 'Photo removed.');
        }
    } elseif ($action === 'cover') {
        // Make a photo the cover by giving it the lowest id order: re-insert it
        $img = row("SELECT * FROM hostel_images WHERE id = ? AND hostel_id = ? AND kind = 'photo'", [(int) input('image_id'), $hostelId]);
        if ($img) {
            $minId = (int) val("SELECT MIN(id) FROM hostel_images WHERE hostel_id = ? AND kind = 'photo'", [$hostelId]);
            if ($minId !== (int) $img['id']) {
                db()->beginTransaction();
                $first = row('SELECT * FROM hostel_images WHERE id = ?', [$minId]);
                q('UPDATE hostel_images SET file_path = ?, caption = ? WHERE id = ?', [$img['file_path'], $img['caption'], $minId]);
                q('UPDATE hostel_images SET file_path = ?, caption = ? WHERE id = ?', [$first['file_path'], $first['caption'], $img['id']]);
                db()->commit();
            }
            flash('success', 'Cover photo changed.');
        }
    }
    redirect('owner/photos.php?hostel=' . $hostelId);
}

$photos = rows("SELECT * FROM hostel_images WHERE hostel_id = ? AND kind = 'photo' ORDER BY id", [$hostelId]);

$page_title = 'Photos - ' . $h['name'];
$nav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head">
    <nav class="crumbs"><a href="<?= e(url('owner/index.php')) ?>">Dashboard</a> / <?= e($h['name']) ?> / Photos</nav>
    <h1>Photos</h1>
    <p class="muted">Clear, real photos get more bookings and faster verification. JPG, PNG or WEBP, up to <?= MAX_UPLOAD_MB ?> MB each.</p>
</section>

<section class="container">
    <div class="two-col">
        <form method="post" enctype="multipart/form-data" class="card form-card">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            <h2><?= icon('camera') ?>Gallery photos</h2>
            <div class="field">
                <label for="photos">Choose photos (up to 10 at once)</label>
                <input id="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
            </div>
            <div class="field">
                <label for="caption">Caption <span class="muted">(optional)</span></label>
                <input id="caption" name="caption" maxlength="100" placeholder="e.g. Kitchen, 2 in a room, front gate">
            </div>
            <button class="btn" type="submit">Upload photos</button>
        </form>

        <div class="card pad">
            <h2><?= icon('compass') ?>Video tour</h2>
            <p class="muted small">Record a walk-through video, upload it to YouTube and paste the link on the hostel details form. Students see it on the hostel page.</p>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('owner/hostel_edit.php?id=' . $hostelId)) ?>">Add or change the video link</a>
        </div>
    </div>

    <h2 class="section-title">Gallery (<?= count($photos) ?>)</h2>
    <?php if (!$photos): ?><p class="muted">No photos yet. The first photo is used as the cover.</p><?php endif; ?>
    <div class="photo-grid">
        <?php foreach ($photos as $i => $p): ?>
            <figure class="photo-tile card">
                <img src="<?= e(img_url($p['file_path'])) ?>" alt="<?= e($p['caption'] ?: 'Photo') ?>" loading="lazy">
                <figcaption>
                    <span><?= $i === 0 ? '<b>Cover</b> · ' : '' ?><?= e($p['caption'] ?: 'No caption') ?></span>
                    <span class="photo-tile__actions">
                        <?php if ($i > 0): ?>
                            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="cover"><input type="hidden" name="image_id" value="<?= (int) $p['id'] ?>"><button class="link-btn" type="submit">Make cover</button></form>
                        <?php endif; ?>
                        <form method="post" class="inline"><input type="hidden" name="confirm_question" value="Delete this photo?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="image_id" value="<?= (int) $p['id'] ?>"><button class="link-btn link-btn--danger" type="submit">Delete</button></form>
                    </span>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>

    <div class="form-actions">
        <a class="btn" href="<?= e(url('owner/index.php')) ?>">Done</a>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
