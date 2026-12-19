<?php
$badge = $badge ?? [];
$holders = $holders ?? [];
$holderCount = (int) ($holderCount ?? 0);
$rule = (string) ($badge['rule'] ?? 'manual');
$automatic = $rule !== 'manual';
$requirement = match ($rule) {
    'project_owner' => 'Create at least one project.',
    'account_30d' => 'Keep your account for at least 30 days.',
    default => 'Awarded by an administrator.',
};
$rarity = \BBA\Models\Badge::rarityLabel((string) ($badge['rarity'] ?? 'normal'));
?>
<div class="page-head">
    <div>
        <p class="mono-label">Badge</p>
        <h1><?= e($badge['name'] ?? 'Badge') ?></h1>
        <p class="page-sub"><?= e((string) ($badge['description'] ?? '')) ?></p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-secondary" href="<?= e(url('/')) ?>"><?= icon('arrow-left') ?><span>Home</span></a>
    </div>
</div>

<section class="card">
    <div class="card-body badge-page">
        <div class="badge-page-medal"><?= badge_art($badge, 112) ?></div>
        <div class="badge-page-body">
            <p class="badge-page-description"><?= e((string) ($badge['description'] ?? 'No description yet.')) ?></p>
            <div class="meta-grid">
                <div>
                    <span class="mono-label">Rarity</span>
                    <span class="meta-value"><?= e($rarity) ?></span>
                </div>
                <div>
                    <span class="mono-label">Type</span>
                    <span class="meta-value"><?= $automatic ? 'Automatic' : 'Manual' ?></span>
                </div>
                <div>
                    <span class="mono-label">How to earn</span>
                    <span class="meta-value"><?= e($requirement) ?></span>
                </div>
                <div>
                    <span class="mono-label">Holders</span>
                    <span class="meta-value"><?= $holderCount ?></span>
                </div>
            </div>

            <?php if ($holders !== []): ?>
            <h2 class="badge-holders-title">Earned by</h2>
            <div class="badge-holders">
                <?php foreach ($holders as $holder): ?>
                <a class="provider-chip" href="<?= e(account_url($holder)) ?>">
                    <img class="avatar avatar-sm" src="<?= e(avatar_url($holder)) ?>" alt="" width="24" height="24"<?= avatar_style($holder) ?>>
                    <span><?= e((string) $holder['display_name']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
