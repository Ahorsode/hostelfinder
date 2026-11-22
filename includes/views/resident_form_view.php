<?php
/*
 * Resident form: the "choose hostel" step and the form itself.
 * Part of owner/resident_form.php (loaded with require; it uses that page's variables).
 */

function err(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<p class="error">' . e($errors[$k]) . '</p>' : '';
}
?>
<section class="container narrow page-head">
    <nav class="crumbs"><a href="<?= e(url('owner/manage.php')) ?>">Management</a> / <a href="<?= e(url('owner/residents.php')) ?>">Residents</a> / <?= e($resident ? $resident['full_name'] : ($booking ? 'Check in' : 'New')) ?></nav>
    <h1><?= e($page_title) ?></h1>
    <?php if ($booking): ?>
        <p class="muted">Online booking <?= e($booking['reference']) ?> · <?= e($booking['hostel_name']) ?>, <?= e($booking['room_name']) ?>. The <?= money($booking['commitment_fee']) ?> commitment fee will be counted as rent already paid.</p>
    <?php elseif (!$resident): ?>
        <p class="muted">For students who did not book on the website (walk-ins). Adding them takes one free bed from the room type.</p>
    <?php endif; ?>
</section>

<section class="container narrow">
    <?php if (!$booking && count($hostels) > 1): ?>
        <!-- Step 1: choose the hostel. The page reloads and the form below lists only its rooms. -->
        <form method="get" class="card form-card inline-form">
            <?php if ($resident): ?><input type="hidden" name="id" value="<?= (int) $resident['id'] ?>"><?php endif; ?>
            <label for="hostel">Hostel</label>
            <select id="hostel" name="hostel">
                <?php if (!$v['hostel_id']): ?><option value="">Choose</option><?php endif; ?>
                <?php foreach ($hostels as $oh): ?><option value="<?= (int) $oh['id'] ?>"<?= selected($v['hostel_id'], $oh['id']) ?>><?= e($oh['name']) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn--sm" type="submit"><?= $v['hostel_id'] ? 'Change hostel' : 'Next' ?></button>
        </form>
    <?php endif; ?>

    <?php if (!$v['hostel_id']): ?>
        <p class="muted">Choose the hostel first.</p>
    <?php else: ?>
    <form method="post" class="card form-card" novalidate>
        <?= csrf_field() ?>
        <?php if ($errors): ?><div class="alert alert--error">Please fix the highlighted fields.</div><?php endif; ?>

        <h2>Room</h2>
        <input type="hidden" name="hostel_id" value="<?= (int) $v['hostel_id'] ?>">
        <p><b>Hostel:</b> <?= e($hostelName) ?></p>
        <?= err($errors, 'hostel_id') ?>
        <div class="field">
            <label for="room_type_id">Room type</label>
            <select id="room_type_id" name="room_type_id"<?= $booking ? ' disabled' : '' ?>>
                <option value="">Choose</option>
                <?php foreach ($formTypes as $t): ?>
                    <option value="<?= (int) $t['id'] ?>"<?= selected($v['room_type_id'], $t['id']) ?>><?= e($t['name']) ?> · <?= money($t['price_per_year']) ?> · <?= (int) $t['available_beds'] ?> free</option>
                <?php endforeach; ?>
            </select>
            <?= err($errors, 'room_type_id') ?>
        </div>
        <div class="field">
            <label for="room_id">Room number <span class="muted">(optional, you can assign it later)</span></label>
            <select id="room_id" name="room_id">
                <option value="">Not assigned yet</option>
                <?php foreach ($formRooms as $rm): $full = (int) $rm['occupied'] >= (int) $rm['beds'] && (int) $v['room_id'] !== (int) $rm['id']; ?>
                    <option value="<?= (int) $rm['id'] ?>"<?= selected($v['room_id'], $rm['id']) ?><?= $full ? ' disabled' : '' ?>>
                        <?= e($rm['room_number']) ?> (<?= e($typeById[$rm['room_type_id']]['name'] ?? '') ?>) · <?= (int) $rm['occupied'] ?>/<?= (int) $rm['beds'] ?> beds used<?= $full ? ' (full)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= err($errors, 'room_id') ?>
            <p class="hint">Choose a room of the same room type as above.</p>
            <?php if (!$formRooms): ?><p class="hint">No room numbers yet. <a href="<?= e(url('owner/room_units.php')) ?>">Add your rooms</a> to assign beds.</p><?php endif; ?>
        </div>

        <h2>Resident</h2>
        <div class="field">
            <label for="full_name">Full name</label>
            <input id="full_name" name="full_name" value="<?= e($v['full_name']) ?>" required>
            <?= err($errors, 'full_name') ?>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="<?= e($v['phone']) ?>" inputmode="tel" required>
                <?= err($errors, 'phone') ?>
            </div>
            <div class="field">
                <label for="email">E-mail <span class="muted">(optional)</span></label>
                <input id="email" name="email" type="email" value="<?= e($v['email']) ?>">
                <?= err($errors, 'email') ?>
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="school">School / programme <span class="muted">(optional)</span></label>
                <input id="school" name="school" value="<?= e($v['school']) ?>" placeholder="e.g. UG Legon, Level 200">
            </div>
            <div class="field">
                <label for="academic_year">Academic year</label>
                <input id="academic_year" name="academic_year" value="<?= e($v['academic_year']) ?>" placeholder="2026/2027">
                <?= err($errors, 'academic_year') ?>
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="guardian_name">Parent / guardian <span class="muted">(optional)</span></label>
                <input id="guardian_name" name="guardian_name" value="<?= e($v['guardian_name']) ?>">
            </div>
            <div class="field">
                <label for="guardian_phone">Guardian phone <span class="muted">(optional)</span></label>
                <input id="guardian_phone" name="guardian_phone" value="<?= e($v['guardian_phone']) ?>" inputmode="tel">
                <?= err($errors, 'guardian_phone') ?>
            </div>
        </div>

        <h2>Rent</h2>
        <div class="field-row">
            <div class="field">
                <label for="rent_amount">Rent for the year (GH₵)</label>
                <input id="rent_amount" name="rent_amount" type="number" min="1" value="<?= e($v['rent_amount']) ?>">
                <?= err($errors, 'rent_amount') ?>
                <p class="hint">Leave empty to use the room type price. Change it for discounts.</p>
            </div>
            <div class="field">
                <label for="check_in">Check-in date</label>
                <input id="check_in" name="check_in" type="date" value="<?= e($v['check_in']) ?>">
                <?= err($errors, 'check_in') ?>
            </div>
        </div>
        <?php if (!$resident): ?>
            <div class="field-row">
                <div class="field">
                    <label for="first_amount">Paid today (GH₵) <span class="muted">(optional)</span></label>
                    <input id="first_amount" name="first_amount" type="number" min="0" value="<?= e($v['first_amount']) ?>">
                    <?= err($errors, 'first_amount') ?>
                </div>
                <div class="field">
                    <label for="first_method">Paid with</label>
                    <select id="first_method" name="first_method">
                        <?php foreach (RENT_METHODS as $k => $label): if ($k === 'online_fee') continue; ?><option value="<?= $k ?>"<?= selected($v['first_method'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php endif; ?>
        <div class="field">
            <label for="notes">Notes <span class="muted">(optional)</span></label>
            <input id="notes" name="notes" value="<?= e($v['notes']) ?>" maxlength="255" placeholder="e.g. Pays in two parts, allergic to dust">
        </div>

        <div class="form-actions">
            <a class="btn btn--ghost" href="<?= e(url($resident ? 'owner/resident.php?id=' . $resident['id'] : 'owner/residents.php')) ?>">Cancel</a>
            <button class="btn" type="submit"><?= $resident ? 'Save changes' : 'Check in resident' ?></button>
        </div>
    </form>
    <?php endif; ?>
</section>
