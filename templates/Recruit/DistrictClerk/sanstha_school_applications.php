<?php echo $this->element('recruit/districtclerk/menu'); ?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">संस्था → शाळा → कर्मचारी ऑनबोर्डिंग अर्ज</h4>
        <a
            class="btn btn-outline-secondary"
            href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'advertisementList']) ?>"
        >
            जाहिरातींची यादी
        </a>
    </div>

    <div class="alert alert-info">
        एकूण अर्ज: <strong><?= count($applications) ?></strong>
    </div>

    <?php if (count($applications) === 0): ?>
        <div class="alert alert-warning">या जिल्ह्यात ऑनबोर्डिंग अर्ज उपलब्ध नाहीत.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>क्र.</th>
                        <th>अर्ज क्रमांक</th>
                        <th>पद क्रमांक</th>
                        <th>उमेदवाराचे नाव</th>
                        <th>पद</th>
                        <th>स्थिती</th>
                        <th>अर्ज दिनांक</th>
                        <th>जाहिरात क्रमांक / स्थिती</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $currentSansthaCode = null;
                    $currentUdiseCode = null;
                    $rowNumber = 0;
                    foreach ($applications as $application):
                        $sansthaCode = (string)$application->sanstha_code;
                        $udiseCode = (string)$application->udise_code;

                        if ($currentSansthaCode !== $sansthaCode):
                            $currentSansthaCode = $sansthaCode;
                            $currentUdiseCode = null;
                    ?>
                        <tr class="table-primary">
                            <th colspan="8">
                                संस्था: <?= h($application->sanstha_name) ?>
                                (<?= h($sansthaCode) ?>)
                            </th>
                        </tr>
                    <?php
                        endif;

                        if ($currentUdiseCode !== $udiseCode):
                            $currentUdiseCode = $udiseCode;
                    ?>
                        <tr class="table-secondary">
                            <th colspan="8">
                                शाळा: <?= h($application->school_name) ?>
                                (UDISE: <?= h($udiseCode) ?>)
                            </th>
                        </tr>
                    <?php
                        endif;

                        $rowNumber++;
                        $createdAt = $application->created_at ?? null;
                        $createdAtText = $createdAt instanceof \DateTimeInterface
                            ? $createdAt->format('d-m-Y H:i')
                            : (is_string($createdAt) ? $createdAt : '');
                    ?>
                        <tr>
                            <td><?= $rowNumber ?></td>
                            <td><?= h($application->id) ?></td>
                            <td><?= h($application->staff_id) ?></td>
                            <td><?= h($application->candidate_name ?: '-') ?></td>
                            <td><?= h($application->post_name ?: '-') ?></td>
                            <td><?= h($application->status ?: '-') ?></td>
                            <td><?= h($createdAtText ?: '-') ?></td>
                            <td>
                                <?= h($application->post_advertisement_id ?: '-') ?>
                                /
                                <?= h($application->post_advertisement_status ?: '-') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
