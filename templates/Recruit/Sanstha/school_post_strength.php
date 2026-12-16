<style>
    .school-strength-page {
        color: #23304a;
    }

    .school-strength-card,
    .school-strength-summary {
        background: #fff;
        border: 1px solid #e4e9f2;
        border-radius: 12px;
        box-shadow: 0 4px 14px rgba(27, 45, 80, 0.06);
    }

    .school-strength-card {
        padding: 20px;
    }

    .school-strength-summary {
        height: 100%;
        padding: 18px 20px;
    }

    .school-strength-label {
        color: #65718a;
        font-size: 0.85rem;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .school-strength-value {
        color: #2947a9;
        font-size: 1.65rem;
        font-weight: 700;
    }

    .school-strength-table-wrap {
        overflow-x: auto;
    }

    .school-strength-table {
        margin: 0;
        min-width: 640px;
    }

    .school-strength-table thead th {
        background: #f5f7fc;
        color: #596781;
        font-size: 0.78rem;
        text-transform: uppercase;
    }

    .school-strength-empty {
        border: 1px dashed #cbd4e4;
        border-radius: 12px;
        color: #596781;
        padding: 24px;
        text-align: center;
    }
</style>

<main class="container-fluid py-4 school-strength-page">
    <div class="mb-4">
        <h1 class="h5 mb-1">School Post Strength</h1>
        <p class="text-secondary mb-0">
            Compare non-teaching sanctioned, working, and vacant posts for academic year 2024-25.
        </p>
    </div>

    <form method="get"
          action="<?= $this->Url->build([
              'prefix' => 'Recruit',
              'controller' => 'Sanstha',
              'action' => 'schoolPostStrength'
          ]) ?>"
          class="school-strength-card mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-8">
                <label for="school-code" class="form-label fw-semibold">School</label>
                <select id="school-code" name="school_code" class="form-select" required>
                    <option value="">Select a school</option>
                    <?php foreach ($schools as $school): ?>
                        <option value="<?= h($school->udise_code) ?>"
                            <?= (string)$school->udise_code === $selectedSchoolCode ? 'selected' : '' ?>>
                            <?= h($school->school_name) ?> (<?= h($school->udise_code) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <button type="submit" class="btn btn-primary w-100">Show Post Strength</button>
            </div>
        </div>
    </form>

    <?php if ($selectionError): ?>
        <div class="alert alert-danger" role="alert"><?= h($selectionError) ?></div>
    <?php endif; ?>

    <?php if ($selectedSchool): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 mb-0"><?= h($selectedSchool->school_name) ?></h2>
            <span class="text-secondary">UDISE: <?= h($selectedSchool->udise_code) ?></span>
        </div>

        <?php if (empty($postStrength)): ?>
            <div class="school-strength-empty">
                No working or sanctioned post records were found for this school and academic year.
            </div>
        <?php else: ?>
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <div class="school-strength-summary">
                        <div class="school-strength-label">Sanctioned Posts</div>
                        <div class="school-strength-value"><?= h($totals['sanctioned_posts']) ?></div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="school-strength-summary">
                        <div class="school-strength-label">Working Posts</div>
                        <div class="school-strength-value"><?= h($totals['working_posts']) ?></div>
                    </div>
                </div>
                <!--div class="col-12 col-md-4">
                    <div class="school-strength-summary">
                        <div class="school-strength-label">Vacant Posts</div>
                        <div class="school-strength-value"><?php //echo h($totals['vacant_posts']) ?></div>
                    </div>
                </div-->
            </div>

            <div class="school-strength-card school-strength-table-wrap">
                <table class="table table-hover align-middle school-strength-table">
                    <thead>
                        <tr>
                            <th scope="col">Post</th>
                            <th class="text-end" scope="col">Sanctioned</th>
                            <th class="text-end" scope="col">Working</th>
                            <th class="text-end" scope="col">Vacant</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($postStrength as $post): ?>
                            <tr>
                                <td><?= h($post['post_name'] ?? ('Post ' . $post['post_id'])) ?></td>
                                <td class="text-end"><?= h($post['sanctioned_posts']) ?></td>
                                <td class="text-end"><?= h($post['working_posts']) ?></td>
                                <td class="text-end fw-semibold"><?= h($post['vacant_posts']) ?></td>
                                <td>
                                    <?php if ($post['created_post_count'] < $post['vacant_posts']): ?>
                                        <?= $this->Form->create(null, [
                                            'url' => [
                                                'prefix' => 'Recruit',
                                                'controller' => 'Sanstha',
                                                'action' => 'createSchoolVacantPost',
                                            ],
                                            'class' => 'm-0',
                                        ]) ?>
                                        <?= $this->Form->hidden('school_code', [
                                            'value' => $selectedSchoolCode,
                                        ]) ?>
                                        <?= $this->Form->hidden('post_id', [
                                            'value' => $post['post_id'],
                                        ]) ?>
                                        <?= $this->Form->button('Create Post', [
                                            'type' => 'submit',
                                            'class' => 'btn btn-sm btn-primary',
                                        ]) ?>
                                        <?= $this->Form->end() ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Total</td>
                            <td class="text-end"><?= h($totals['sanctioned_posts']) ?></td>
                            <td class="text-end"><?= h($totals['working_posts']) ?></td>
                            <td class="text-end"><?= h($totals['vacant_posts']) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
