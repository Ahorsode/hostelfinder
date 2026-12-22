<?php
require __DIR__ . '/../includes/functions.php';

require_login('admin');

if (is_post()) {
    csrf_check();
    if (input('action') === 'preview') {
        $message = trim(input('message'));
        $type = input('message_type') === 'promotional' ? 'promotional' : 'transactional';
        $search = trim(input('q'));
        $allMatches = input('all_matches') === '1';

        if ($message === '') {
            flash('error', 'Enter an SMS message to preview.');
            redirect('admin/sms.php?q=' . urlencode($search));
        }
        if ($allMatches) {
            $params = [];
            $where = "role = 'student' AND is_active = 1";
            if ($type === 'promotional') {
                $where .= ' AND sms_promotional_opt_out = 0';
            }
            if ($search !== '') {
                $where .= ' AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
                array_push($params, "%$search%", "%$search%", "%$search%");
            }
            $recipients = rows("SELECT id, full_name, phone, sms_promotional_opt_out FROM users
                WHERE $where ORDER BY full_name, id LIMIT " . (SMS_CAMPAIGN_RECIPIENT_LIMIT + 1), $params);
        } else {
            $submitted = $_POST['recipient_ids'] ?? [];
            $ids = [];
            if (is_array($submitted)) {
                foreach ($submitted as $id) {
                    if (is_scalar($id) && ctype_digit((string) $id) && (int) $id > 0) {
                        $ids[] = (int) $id;
                    }
                }
            }
            $ids = array_values(array_unique($ids));
            if (!$ids || count($ids) > 1000) {
                flash('error', 'Select one or more students, or choose all matching students.');
                redirect('admin/sms.php?q=' . urlencode($search));
            }
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $recipients = rows("SELECT id, full_name, phone, sms_promotional_opt_out FROM users
                WHERE role = 'student' AND is_active = 1 AND id IN ($marks) ORDER BY full_name, id", $ids);
            if (count($recipients) !== count($ids)) {
                flash('error', 'One or more selected recipients are no longer active students.');
                redirect('admin/sms.php?q=' . urlencode($search));
            }
        }

        $recipients = array_values(array_filter($recipients, function ($recipient) use ($type) {
            return ($type !== 'promotional' || !(bool) $recipient['sms_promotional_opt_out'])
                && sms_provider_phone($recipient['phone']) !== null;
        }));
        if (!$recipients) {
            flash('error', 'No eligible students with valid Ghana phone numbers were found.');
            redirect('admin/sms.php?q=' . urlencode($search));
        }
        if (count($recipients) > SMS_CAMPAIGN_RECIPIENT_LIMIT) {
            flash('error', 'This message exceeds the configured campaign limit of '
                . SMS_CAMPAIGN_RECIPIENT_LIMIT . ' recipients. Narrow the search or select fewer students.');
            redirect('admin/sms.php?q=' . urlencode($search));
        }

        $previewId = bin2hex(random_bytes(16));
        $previewRecipients = [];
        $totalSegments = 0;
        try {
            foreach ($recipients as $recipient) {
                $token = sms_new_action_token();
                $previewMessage = sms_message_with_action($message, $type, sms_action_url($token));
                $segments = sms_segment_count($previewMessage);
                $totalSegments += $segments;
                $previewRecipients[] = [
                    'id' => (int) $recipient['id'],
                    'name' => $recipient['full_name'],
                    'phone' => $recipient['phone'],
                    'token' => $token,
                    'segments' => $segments,
                    'message' => $previewMessage,
                ];
            }
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('admin/sms.php?q=' . urlencode($search));
        }
        $_SESSION['sms_campaign_preview'] = [
            'id' => $previewId,
            'created' => time(),
            'type' => $type,
            'message' => $message,
            'recipients' => $previewRecipients,
            'total_segments' => $totalSegments,
        ];
        redirect('admin/sms.php?step=review');
    }

    if (input('action') === 'send') {
        $preview = $_SESSION['sms_campaign_preview'] ?? null;
        if (!$preview || time() - (int) $preview['created'] > 600) {
            unset($_SESSION['sms_campaign_preview']);
            flash('error', 'The preview expired. Review the message and recipients again.');
            redirect('admin/sms.php');
        }
        $ids = array_column($preview['recipients'], 'id');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $current = rows("SELECT id, phone, sms_promotional_opt_out FROM users
            WHERE role = 'student' AND is_active = 1 AND id IN ($marks)", $ids);
        $byId = [];
        foreach ($current as $recipient) {
            $byId[(int) $recipient['id']] = $recipient;
        }
        foreach ($preview['recipients'] as $recipient) {
            $currentRecipient = $byId[$recipient['id']] ?? null;
            if (!$currentRecipient || $currentRecipient['phone'] !== $recipient['phone']
                || ($preview['type'] === 'promotional' && (bool) $currentRecipient['sms_promotional_opt_out'])) {
                unset($_SESSION['sms_campaign_preview']);
                flash('error', 'The recipient list changed after preview. Review it again before sending.');
                redirect('admin/sms.php');
            }
        }

        foreach ($preview['recipients'] as $recipient) {
            sms_enqueue((int) $recipient['id'], $recipient['phone'], $preview['message'], $preview['type'],
                'admin-campaign:' . $preview['id'] . ':' . $recipient['id'], null, $recipient['token']);
        }
        unset($_SESSION['sms_campaign_preview']);
        $count = count($preview['recipients']);
        flash('success', SMS_DRY_RUN
            ? "Logged $count SMS as dry-run simulations."
            : "Queued $count SMS for background delivery.");
        redirect('admin/outbox.php?channel=sms');
    }
}

$search = input('q');
$students = rows("SELECT id, full_name, email, phone, sms_promotional_opt_out FROM users
    WHERE role = 'student' AND is_active = 1"
    . ($search !== '' ? ' AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)' : '')
    . ' ORDER BY full_name, id LIMIT 200',
    $search !== '' ? ["%$search%", "%$search%", "%$search%"] : []);
$preview = $_SESSION['sms_campaign_preview'] ?? null;
if ($preview && time() - (int) $preview['created'] > 600) {
    unset($_SESSION['sms_campaign_preview']);
    $preview = null;
}

$page_title = 'Compose SMS';
$nav = 'admin-sms';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head">
    <h1>Compose SMS</h1>
    <p class="muted">Preview recipients and estimated SMS segments before queuing. Transactional messages are sent before promotional campaigns.</p>
</section>
<section class="container narrow">
    <?php if ($preview && input('step') === 'review'): ?>
        <?php $sample = $preview['recipients'][0]; ?>
        <div class="card pad">
            <h2>Review before sending</h2>
            <dl class="summary-list">
                <div><dt>Message type</dt><dd><?= e(ucfirst($preview['type'])) ?></dd></div>
                <div><dt>Recipients</dt><dd><?= count($preview['recipients']) ?></dd></div>
                <div><dt>Estimated segments</dt><dd><?= (int) $preview['total_segments'] ?> total · <?= (int) $sample['segments'] ?> per recipient</dd></div>
                <div><dt>Sending mode</dt><dd><?= SMS_DRY_RUN ? 'Dry run (logged only)' : 'Live queue (background delivery)' ?></dd></div>
            </dl>
            <h3>Message preview</h3>
            <p class="card pad"><?= nl2br(e($sample['message'])) ?></p>
            <p class="muted small">Segment counts use standard GSM-7/UCS-2 estimates and are not guaranteed Arkesel billing counts.</p>
            <form method="post" class="form-actions">
                <?= csrf_field() ?>
                <button class="btn" name="action" value="send" type="submit">Confirm and queue SMS</button>
                <a class="btn btn--ghost" href="<?= e(url('admin/sms.php')) ?>">Cancel</a>
            </form>
        </div>
    <?php else: ?>
        <form method="get" class="toolbar">
            <label class="sr-only" for="q">Search students</label>
            <input id="q" name="q" value="<?= e($search) ?>" placeholder="Find students by name, e-mail or phone">
            <button class="btn btn--sm" type="submit">Search</button>
        </form>
        <form method="post" class="card pad">
            <?= csrf_field() ?>
            <input type="hidden" name="q" value="<?= e($search) ?>">
            <div class="field">
                <label for="message_type">Message type</label>
                <select id="message_type" name="message_type">
                    <option value="transactional">Transactional</option>
                    <option value="promotional">Promotional (respects opt-outs)</option>
                </select>
            </div>
            <div class="field">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="5" required></textarea>
            </div>
            <fieldset class="field">
                <legend>Recipients</legend>
                <label class="check"><input type="checkbox" name="all_matches" value="1"> All matching active students (up to <?= SMS_CAMPAIGN_RECIPIENT_LIMIT ?> recipients)</label>
                <p class="hint">Or select one student or a group below. Promotional opt-outs and invalid Ghana numbers are excluded.</p>
                <div class="card table-wrap">
                    <table class="table">
                        <thead><tr><th>Select</th><th>Student</th><th>Phone</th><th>Promotional SMS</th></tr></thead>
                        <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><input type="checkbox" name="recipient_ids[]" value="<?= (int) $student['id'] ?>" aria-label="Select <?= e($student['full_name']) ?>"></td>
                                <td><?= e($student['full_name']) ?><br><span class="muted small"><?= e($student['email']) ?></span></td>
                                <td><?= e($student['phone']) ?></td>
                                <td><?= $student['sms_promotional_opt_out'] ? 'Opted out' : 'Eligible' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (!$students): ?><p class="muted pad">No active students match this search.</p><?php endif; ?>
                </div>
            </fieldset>
            <p class="muted small">App limit: <?= SMS_RATE_LIMIT_PER_MINUTE ?> SMS/minute. Promotional recipients are capped at <?= SMS_CAMPAIGN_RECIPIENT_LIMIT ?> per campaign.</p>
            <button class="btn" name="action" value="preview" type="submit">Preview recipients and segments</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
