<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/layout.php';

use App\Auth;
use App\DocumentRepository;

Auth::requireLogin();

$setId = (int) ($_GET['set_id'] ?? 0);
$data = DocumentRepository::loadFull($setId);

if (!$data || empty($data['set'])) {
    flash('error', 'Document set not found.');
    redirect(base_url('index.php'));
}

$set = $data['set'];
if (($set['account_slug'] ?? '') === 'bhatti-chemicals') {
    redirect(base_url('documents/create.php?set_id=' . $setId));
}
$docType = DocumentRepository::inferDocType($data);
$docLabel = DocumentRepository::docTypeLabel($docType);

$hasDoc = match ($docType) {
    'draft' => !empty($data['proforma']),
    'proforma' => !empty($data['proforma']),
    'commercial' => !empty($data['commercial']),
    'packing' => !empty($data['packing']),
    'contract' => !empty($data['contract']),
    'gate_pass' => !empty($data['gate_pass']),
    default => false,
};

if (!$hasDoc) {
    flash('error', 'No document data found for this set.');
    redirect(base_url('documents/create.php?set_id=' . $setId));
}

$previewVersion = (int) (filemtime(dirname(__DIR__) . '/templates/pdf_layout.php') ?: time());
$previewUrl = base_url('documents/pdf.php?set_id=' . $setId . '&type=' . urlencode($docType) . '&v=' . $previewVersion);
$downloadUrl = base_url('documents/pdf.php?set_id=' . $setId . '&type=' . urlencode($docType) . '&download=1&v=' . $previewVersion);
$hasDompdf = class_exists('Dompdf\\Dompdf');
$companyName = trim((string) ($set['legal_name'] ?: $set['account_name']));
$companyAddress = trim(implode(', ', array_filter([
    trim((string) ($set['company_address'] ?? '')),
    trim((string) ($set['city'] ?? '')),
    trim((string) ($set['country'] ?? '')),
])));
$companyContact = array_filter([
    trim((string) ($set['phone'] ?? '')),
    trim((string) ($set['company_email'] ?? '')),
]);
$companyTax = array_filter([
    !empty($set['ntn']) ? 'NTN: ' . trim((string) $set['ntn']) : '',
    !empty($set['strn']) ? 'STRN: ' . trim((string) $set['strn']) : '',
]);
$logoPath = trim((string) ($set['logo_path'] ?? ''));
$hasLogo = $logoPath !== '' && is_file(dirname(__DIR__) . '/' . $logoPath);
$companyInitials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $companyName) ?: 'CO', 0, 2));

layout_header('Review — ' . $docLabel);
?>

<?php if (!$hasDompdf): ?>
<div class="alert alert-warning">
    <strong>Note:</strong> PDF download is not available because <code>dompdf</code> is not installed. You can still view the document in the preview and print it using your browser's print function.
</div>
<?php endif; ?>

<section class="company-letterhead mb-4" aria-label="Company letterhead">
    <div class="company-letterhead__brand">
        <?php if ($hasLogo): ?>
            <img src="<?= e(asset_url($logoPath)) ?>" alt="<?= e($companyName) ?> logo" class="company-letterhead__logo">
        <?php else: ?>
            <span class="company-letterhead__monogram" aria-hidden="true"><?= e($companyInitials) ?></span>
        <?php endif; ?>
        <div>
            <p class="company-letterhead__eyebrow">Official Export Documents</p>
            <h1 class="company-letterhead__name"><?= e($companyName) ?></h1>
            <?php if ($companyAddress !== ''): ?><p class="company-letterhead__address mb-0"><?= e($companyAddress) ?></p><?php endif; ?>
        </div>
    </div>
    <div class="company-letterhead__contact">
        <?php if ($companyContact !== []): ?><p class="mb-1"><?= e(implode('  |  ', $companyContact)) ?></p><?php endif; ?>
        <?php if ($companyTax !== []): ?><p class="mb-0 company-letterhead__tax"><?= e(implode('  |  ', $companyTax)) ?></p><?php endif; ?>
    </div>
</section>

<div class="review-toolbar d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h4 mb-0">Review &amp; Download</h1>
        <p class="text-muted small mb-0"><?= e($set['account_name']) ?> · <?= e($docLabel) ?> · <?= e($set['reference_no']) ?></p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('documents/create.php?set_id=' . $setId)) ?>" class="btn btn-outline-secondary">← Edit</a>
        <?php if ($hasDompdf): ?>
        <a href="<?= e($downloadUrl) ?>" class="btn btn-success btn-lg" id="downloadPdfBtn">Download PDF</a>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header py-2 small text-muted"><?= $hasDompdf ? 'PDF preview (matches downloaded file)' : 'Document Preview' ?></div>
    <div class="card-body p-0">
        <iframe class="pdf-preview-frame" src="<?= e($previewUrl) ?>" title="<?= e($docLabel) ?> preview"></iframe>
    </div>
</div>

<a href="<?= e(base_url('documents/create.php?type=' . urlencode($docType))) ?>" class="btn btn-primary">Create New Document</a>
<a href="<?= e(base_url('documents/history.php')) ?>" class="btn btn-outline-secondary ms-2">Document History</a>

<?php layout_footer(); ?>
