<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1">जाहिरात अर्ज ऑडिट लॉग</h4>
            <p class="text-muted mb-0">आपल्या जिल्ह्यातील जाहिरात अर्जांवरील नोंदी.</p>
        </div>
        <span class="badge bg-primary fs-6">
            एकूण नोंदी: <?= h(count($auditLogs)) ?>
        </span>

         <?php echo $this->element('recruit/districtclerk/menu');?>
         
        <div class="d-flex flex-wrap gap-2">
            <a
                class="btn btn-outline-secondary"
                href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'staffOnboardApplicationLogs']) ?>"
            >
                Staff Onboarding Logs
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
                        <th>Advertisement ID</th>
                        <th>Date</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Previous Status</th>
                        <th>New Status</th>
                        <th>Remarks</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($auditLogs) === 0): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted">
                                या जिल्ह्यासाठी जाहिरात ऑडिट नोंदी उपलब्ध नाहीत.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($auditLogs as $index => $log): ?>
                            <tr>
                                <td><?= h($index + 1) ?></td>
                                <td><?= h($log->id) ?></td>
                                <td><?= h($log->post_advertisement_id) ?></td>
                                <td><?= h($log->created_at ?? '-') ?></td>
                                <td><?= h($log->user_name ?? '-') ?></td>
                                <td><?= h($log->action ?? '-') ?></td>
                                <td><?= h($log->previous_status ?? '-') ?></td>
                                <td><?= h($log->new_status ?? '-') ?></td>
                                <td class="text-break"><?= h($log->remarks ?? '-') ?></td>
                                <td><?= h($log->ip_address ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
