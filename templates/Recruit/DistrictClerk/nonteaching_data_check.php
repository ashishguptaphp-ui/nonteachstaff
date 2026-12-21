 <?php echo $this->element('recruit/districtclerk/menu');?> 
<div class="container-fluid py-3">
    <div class="mb-4">
        <h4 class="mb-1">Non-teaching Data Check</h4>
        <p class="text-muted mb-0">Search all three non-teaching data tables by school UDISE code.</p>
    </div>

    <form method="get" action="<?= $this->Url->build([
        'prefix' => 'Recruit',
        'controller' => 'DistrictClerk',
        'action' => 'nonteachingDataCheck',
    ]) ?>" class="card card-body mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-6 col-lg-4">
                <label for="udise_code" class="form-label">School UDISE code</label>
                <input
                    type="text"
                    id="udise_code"
                    name="udise_code"
                    class="form-control"
                    value="<?= h($udiseCode) ?>"
                    inputmode="numeric"
                    pattern="[0-9]{1,20}"
                    maxlength="20"
                    required
                >
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Check data</button>
            </div>
        </div>
    </form>

    <?php if ($isSearchSubmitted && !$isValidUdiseCode) : ?>
        <div class="alert alert-warning" role="alert">
            Enter a UDISE code containing 1 to 20 digits.
        </div>
    <?php elseif ($isSearchSubmitted && !$isSchoolInDistrict) : ?>
        <div class="alert alert-warning" role="alert">
            No school was found in your district for this UDISE code.
        </div>
    <?php elseif ($isSearchSubmitted) : ?>
        <?php
        $sections = [
            'sanctionedPosts' => 'nonteaching_sanch_post_master',
            'workingPosts' => 'nonteaching_working_post_details',
            'ddoVacancies' => 'ddo_vacant_master',
        ];
        ?>

        <?php foreach ($sections as $dataSetKey => $tableName) : ?>
            <?php $rows = $dataSets[$dataSetKey]; ?>
            <section class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <strong><?= h($tableName) ?></strong>
                    <span class="badge bg-secondary"><?= h(count($rows)) ?> record(s)</span>
                </div>
                <div class="card-body p-0">
                    <?php if ($rows === []) : ?>
                        <p class="text-muted text-center my-3">No records found for this UDISE code.</p>
                    <?php else : ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <?php foreach (array_keys($rows[0]) as $column) : ?>
                                            <th scope="col"><?= h($column) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row) : ?>
                                        <tr>
                                            <?php foreach ($row as $value) : ?>
                                                <?php
                                                if ($value === null) {
                                                    $displayValue = '-';
                                                } elseif (is_bool($value)) {
                                                    $displayValue = $value ? 'true' : 'false';
                                                } elseif (is_scalar($value)) {
                                                    $displayValue = (string)$value;
                                                } else {
                                                    $displayValue = json_encode(
                                                        $value,
                                                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                                                    ) ?: '';
                                                }
                                                ?>
                                                <td><?= h($displayValue) ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
