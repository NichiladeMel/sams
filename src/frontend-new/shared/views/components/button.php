<?php
/**
 * Reusable button component.
 *
 * Variables:
 * $label
 * $class
 * $type
 * $id
 */

$label = $label ?? '';
$class = $class ?? 'btn btn-primary';
$type = $type ?? 'button';
$id = $id ?? '';
?>

<button
    type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>"
    class="<?= htmlspecialchars($class, ENT_QUOTES, 'UTF-8') ?>"
    <?php if ($id !== ''): ?>
        id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
    <?php endif; ?>
>
    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
</button>