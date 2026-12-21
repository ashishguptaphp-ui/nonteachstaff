<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1">जिल्ह्यातील उपलब्ध रिक्त पदे</h4>
            <p class="text-muted mb-0">
                जाहिरात अर्जासाठी आधी नोंद न केलेली पदे.
            </p>
        </div>
        <span class="badge bg-primary fs-6">
            एकूण उपलब्ध रिक्त पदे: <?= h(count($vacancies)) ?>
        </span>
       <?php echo $this->element('recruit/districtclerk/menu');?>
       
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>अ.क्र.</th>
                        <th>पद संकेतांक</th>
                        <th>पदाचे नाव</th>
                        <th>sanch post id</th>
                        <th>prefix</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($vacancies) === 0): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">
                                या जिल्ह्यात जाहिरात अर्जासाठी कोणतीही उपलब्ध रिक्त पदे नाहीत.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $currentSchoolCode = null;
                        $postIndex = 0;
                        foreach ($vacancies as $vacancy):
                            $schoolCode = (string)$vacancy->udise_code;
                            if ($currentSchoolCode !== $schoolCode):
                                $currentSchoolCode = $schoolCode;
                                $postIndex = 0;
                        ?>
                            <tr class="table-secondary">
                                <th colspan="3">
                                    <?= h($vacancy->school_name) ?>
                                    <span class="text-muted fw-normal">
                                        (UDISE: <?= h($vacancy->udise_code) ?>)
                                    </span>
                                </th>
                            </tr>
                        <?php endif; ?>
                            <tr>
                                <td class="ps-4"><?= h(++$postIndex) ?></td>
                                <td><?= h($vacancy->post_id) ?></td>
                                <td><?= h($vacancy->post_name) ?></td>
                                 <td><?= h($vacancy->sanch_post_id) ?></td>
                                 <td><?= h($vacancy->prefix) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
