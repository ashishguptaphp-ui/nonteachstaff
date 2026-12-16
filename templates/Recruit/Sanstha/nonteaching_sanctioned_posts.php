<style>
    .sanctioned-post-page {
        color: #23304a;
    }

    .sanctioned-post-school-card {
        background: #fff;
        border: 1px solid #e4e9f2;
        border-radius: 12px;
        box-shadow: 0 4px 14px rgba(27, 45, 80, 0.06);
        margin-bottom: 18px;
        overflow: hidden;
    }

    .sanctioned-post-school-header {
        align-items: center;
        background: #f5f7fc;
        border-bottom: 1px solid #e4e9f2;
        display: flex;
        flex-wrap: wrap;
        gap: 8px 18px;
        justify-content: space-between;
        padding: 16px 20px;
    }

    .sanctioned-post-school-header h2 {
        color: #23304a;
        font-size: 1.1rem;
        font-weight: 700;
        margin: 0;
    }

    .sanctioned-post-table-wrap {
        overflow-x: auto;
        padding: 0 16px 12px;
    }

    .sanctioned-post-table {
        margin: 0;
        min-width: 700px;
    }

    .sanctioned-post-table thead th {
        background: #fff;
        color: #65718a;
        font-size: 0.76rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .sanctioned-post-empty {
        background: #fff;
        border: 1px dashed #cbd4e4;
        border-radius: 12px;
        color: #596781;
        padding: 24px;
        text-align: center;
    }
</style>

<main class="container-fluid py-4 sanctioned-post-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h5 mb-1">Non-Teaching Sanctioned Posts</h1>
            <p class="text-secondary mb-0">School-wise sanctioned posts recorded for this Sanstha.</p>
        </div>
        <a class="btn btn-outline-primary"
           href="<?= $this->Url->build([
               'prefix' => 'Recruit',
               'controller' => 'Sanstha',
               'action' => 'nonteachingWorkingPosts'
           ]) ?>">
            View Working Posts
        </a>
    </div>

    <?php if (empty($sanctionedPostsBySchool)): ?>
        <div class="sanctioned-post-empty">
            <i class="fa-solid fa-circle-info me-1"></i>
            No sanctioned post details found for this Sanstha.
        </div>
    <?php else: ?>
        <?php foreach ($sanctionedPostsBySchool as $schoolData): ?>
            <section class="sanctioned-post-school-card">
                <div class="sanctioned-post-school-header">
                    <h2><?= h($schoolData['school_name'] ?? 'School') ?></h2>
                    <div class="text-secondary">
                        School Code: <strong><?= h($schoolData['schcd']) ?></strong>
                    </div>
                </div>

                <div class="sanctioned-post-table-wrap">
                    <table class="table table-hover align-middle sanctioned-post-table">
                        <thead>
                            <tr>
                                <th scope="col">Post Name</th>
                                <th scope="col">Academic Year</th>
                                <th class="text-end" scope="col">Sanctioned Posts</th>
                                <th scope="col">Sanction Date</th>
                                <th scope="col">Non-Teaching SM Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schoolData['posts'] as $post): ?>
                                <tr>
                                    <td><?= h($post['post_name'] ?? '-') ?></td>
                                    <td><?= h($post['ac_year'] ?? '-') ?></td>
                                    <td class="text-end fw-semibold"><?= h($post['sanctioned_aided'] ?? 0) ?></td>
                                    <td><?= h($post['sanch_manyata_date_sec'] ?? '-') ?></td>
                                    <td><?= h($post['non_teaching_sm_date'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
