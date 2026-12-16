<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1">Staff Onboarding Application Logs</h4>
            <p class="text-muted mb-0">आपल्या जिल्ह्यातील Staff Onboarding अर्जांच्या नोंदी.</p>
        </div>
        <span class="badge bg-primary fs-6">
            एकूण नोंदी: <?= h(count($applicationLogs)) ?>
        </span>
        <div class="d-flex flex-wrap gap-2">
            <a
                class="btn btn-outline-secondary"
                href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'postAdvertisementAuditLogs']) ?>"
            >
                जाहिरात ऑडिट लॉग
            </a>
            <a
                class="btn btn-outline-primary"
                href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'availableVacantPosts']) ?>"
            >
                उपलब्ध रिक्त पदे
            </a>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>अ.क्र.</th>
                        <th>Log ID</th>
                        <th>Application ID</th>
                        <th>Stage</th>
                        <th>Stage Remark</th>
                        <th>Created By</th>
                        <th>Created At</th>
                        <th>Transaction ID</th>
                        <th>Stage Mode</th>
                        <th>Stage Document</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($applicationLogs) === 0): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted">
                                या जिल्ह्यासाठी Staff Onboarding नोंदी उपलब्ध नाहीत.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($applicationLogs as $index => $log): ?>
                            <?php
                            $createdAt = $log->created_at ?? null;
                            $createdAtDisplay = is_numeric($createdAt)
                                ? date('Y-m-d H:i:s', (int)$createdAt)
                                : ($createdAt ?? '-');
                            ?>
                            <tr>
                                <td><?= h($index + 1) ?></td>
                                <td><?= h($log->id) ?></td>
                                <td><?= h($log->app_id) ?></td>
                                <td><?= h($log->app_stage ?? '-') ?></td>
                                <td class="text-break"><?= h($log->stage_remark ?? '-') ?></td>
                                <td><?= h($log->created_by ?? '-') ?></td>
                                <td><?= h($createdAtDisplay) ?></td>
                                <td><?= h($log->transaction_id ?? '-') ?></td>
                                <td><?= h($log->app_stage_mode ?? '-') ?></td>
                                <td class="text-break"><?= h($log->stage_doc ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
