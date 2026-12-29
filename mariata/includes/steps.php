<?php /** Progress indicator for the 3-step registration. Expects $step (1–3). */ ?>
<ol class="steps" aria-label="Progress">
    <?php foreach ([1 => 'Personal details', 2 => 'Referral', 3 => 'Review & submit'] as $n => $label): ?>
        <li class="<?= $n < $step ? 'done' : ($n === $step ? 'current' : '') ?>">
            <span class="step-num"><?= $n < $step ? '✓' : $n ?></span><span class="step-label"><?= $label ?></span>
        </li>
    <?php endforeach; ?>
</ol>
