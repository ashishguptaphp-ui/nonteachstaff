<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h4 mb-1">शालार्थ मान्यता अर्ज - जिल्हानिहाय अहवाल</h2>
            <p class="text-muted mb-0">staff_onboarding_appointments मधील अर्जांची स्थितीनुसार संख्या</p>
        </div>
        <div class="badge bg-primary fs-6">
            एकूण अर्ज: <?= h($totalApplications) ?>
        </div>
    </div>

    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-bordered table-striped table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">अ.क्र.</th>
                    <th scope="col">जिल्हा</th>
                    <?php foreach ($applicationStatuses as $status): ?>
                        <th scope="col"><?= h($status) ?></th>
                    <?php endforeach; ?>
                    <th scope="col">एकूण अर्ज</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($districtSummary as $index => $district): ?>
                    <tr>
                        <td><?= h($index + 1) ?></td>
                        <th scope="row"><?= h($district['district_name']) ?></th>
                        <?php foreach ($applicationStatuses as $status): ?>
                            <td><?= h($district['statuses'][$status] ?? 0) ?></td>
                        <?php endforeach; ?>
                        <td class="fw-bold"><?= h($district['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <th colspan="2" scope="row">एकूण</th>
                    <?php foreach ($applicationStatuses as $status): ?>
                        <td><?= h(array_sum(array_map(
                            static fn(array $district): int => (int)($district['statuses'][$status] ?? 0),
                            $districtSummary
                        ))) ?></td>
                    <?php endforeach; ?>
                    <td><?= h($totalApplications) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
