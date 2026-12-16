<style>
    .working-post-page {
        --working-post-primary: #2947a9;
        --working-post-border: #e4e9f2;
        color: #23304a;
    }

    .working-post-summary-card,
    .working-post-school-card {
        background: #fff;
        border: 1px solid var(--working-post-border);
        border-radius: 12px;
        box-shadow: 0 4px 14px rgba(27, 45, 80, 0.06);
    }

    .working-post-summary-card {
        padding: 18px 20px;
        height: 100%;
    }

    .working-post-summary-label {
        color: #65718a;
        font-size: 0.85rem;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .working-post-summary-value {
        color: var(--working-post-primary);
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .working-post-school-card {
        margin-bottom: 18px;
        overflow: hidden;
    }

    .working-post-school-header {
        align-items: center;
        background: #f5f7fc;
        border-bottom: 1px solid var(--working-post-border);
        display: flex;
        flex-wrap: wrap;
        gap: 8px 18px;
        justify-content: space-between;
        padding: 16px 20px;
    }

    .working-post-school-header h2 {
        color: #23304a;
        font-size: 1.1rem;
        font-weight: 700;
        margin: 0;
    }

    .working-post-school-meta {
        color: #65718a;
        font-size: 0.88rem;
    }

    .working-post-table-wrap {
        overflow-x: auto;
        padding: 0 16px 12px;
    }

    .working-post-table {
        margin: 0;
        min-width: 440px;
    }

    .working-post-table thead th {
        background: #fff;
        color: #65718a;
        font-size: 0.76rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .working-post-empty {
        background: #fff;
        border: 1px dashed #cbd4e4;
        border-radius: 12px;
        color: #596781;
        padding: 24px;
        text-align: center;
    }
</style>

<main class="container-fluid py-4 working-post-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="text-uppercase text-secondary small fw-semibold mb-1"> </div>
            <h1 class="h5 mb-1">Non-Teaching Working Posts</h1>
            <p class="text-secondary mb-0">School-wise posts and working staff from the latest sync.</p>
        </div>
        <a class="btn btn-outline-primary"
           href="<?= $this->Url->build(['controller' => 'Sanstha', 'action' => 'unified-data-integration']) ?>">
            <i class="fa-solid fa-arrows-rotate me-1"></i>
            Go to Data Sync
        </a>
    </div>

    <?php if ($workingPostSummary): ?>
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="working-post-summary-card">
                    <div class="working-post-summary-label">UDISEs</div>
                    <div class="working-post-summary-value"><?= h($workingPostSummary->total_udises ?? 0) ?></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="working-post-summary-card">
                    <div class="working-post-summary-label">Schools</div>
                    <div class="working-post-summary-value"><?= h($workingPostSummary->total_schools ?? 0) ?></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="working-post-summary-card">
                    <div class="working-post-summary-label">Working Staff</div>
                    <div class="working-post-summary-value"><?= h($workingPostSummary->total_staff ?? 0) ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($workingPostSchools)): ?>
        <div class="working-post-empty">
            <i class="fa-solid fa-circle-info me-1"></i>
            No synchronized working post details found for this Sanstha.
            <div class="mt-3">
                <a class="btn btn-primary btn-sm"
                   href="<?= $this->Url->build(['controller' => 'Sanstha', 'action' => 'unified-data-integration']) ?>">
                    Sync working posts
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($workingPostSchools as $schoolData): ?>
            <?php $school = $schoolData['school']; ?>
            <section class="working-post-school-card">
                <div class="working-post-school-header">
                    <h2><?= h($school->school_name ?? 'School') ?></h2>
                    <div class="working-post-school-meta">
                        UDISE: <strong><?= h($schoolData['udise'] ?? '-') ?></strong>
                        <span class="mx-1">|</span>
                        DDO Code: <strong><?= h($school->ddo_code ?? '-') ?></strong>
                    </div>
                </div>

                <div class="working-post-table-wrap">
                    <table class="table table-hover align-middle working-post-table">
                        <thead>
                            <tr>
                                <!--th scope="col">Post ID</th-->
                                <th scope="col">Post Name</th>
                                <th class="text-end" scope="col">Working Staff</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($schoolData['posts']) === 0): ?>
                                <tr>
                                    <td class="text-secondary" colspan="3">No post details recorded for this school.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($schoolData['posts'] as $post): ?>
                                    <tr>
                                        <!--td><?= h($post->post_id ?? '-') ?></td-->
                                        <td><?= h($post->post_name ?? '-') ?></td>
                                        <td class="text-end fw-semibold"><?= h($post->total_staff ?? 0) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

</main>
