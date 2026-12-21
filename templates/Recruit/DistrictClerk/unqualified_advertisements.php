<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1">शैक्षणिक स्तर निवडलेली नसलेली जाहिरात</h4>
            <p class="text-muted mb-0">
                थेट मंजुरी दिलेल्या आणि कोणताही शैक्षणिक स्तर निवडलेला नसलेल्या जाहिराती.
            </p>
        </div>
        <span class="badge bg-primary fs-6">
            एकूण जाहिराती: <?= h(count($advertisements)) ?>
        </span>

         <?php echo $this->element('recruit/districtclerk/menu');?>

       
           
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>अ.क्र.</th>
                        <th>जाहिरात ID</th>
                        <th>संस्थेचे नाव</th>
                        <th>संस्था संकेतांक</th>
                        <th>दिनांक</th>
                        <th>स्थिती</th>
                        <th>प्राथमिक</th>
                        <th>माध्यमिक</th>
                        <th>उच्च माध्यमिक</th>
                        <th>रिक्त पदे / संपूर्ण तपशील</th>
                        <th>शैक्षणिक स्तर अद्ययावत करा</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($advertisements) === 0) : ?>
                        <tr>
                            <td colspan="11" class="text-center text-muted">
                                या जिल्ह्यात अशा जाहिराती उपलब्ध नाहीत.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($advertisements as $index => $advertisement) : ?>
                            <tr>
                                <td><?= h($index + 1) ?></td>
                                <td><?= h($advertisement->id) ?></td>
                                <td><?= h($advertisement->institution_name) ?></td>
                                <td><?= h($advertisement->institution_code) ?></td>
                                <td><?= h($advertisement->created_at ?? '-') ?></td>
                                <td><?= h($advertisement->status ?? '-') ?></td>
                                <td><?= h($advertisement->is_primary ? 'होय' : 'नाही') ?></td>
                                <td><?= h($advertisement->secondary ? 'होय' : 'नाही') ?></td>
                                <td><?= h($advertisement->higher_secondary ? 'होय' : 'नाही') ?></td>
                                <td>
                                    <?php $vacancies = $advertisement->post_advertisement_vacancies ?? []; ?>
                                    <span class="badge bg-secondary">
                                        <?= h(count($vacancies)) ?> पदे
                                    </span>
                                    <?php if (count($vacancies) > 0) : ?>
                                        <details class="mt-2">
                                            <summary>संपूर्ण तपशील पहा</summary>
                                            <?php foreach ($vacancies as $vacancyIndex => $vacancy) : ?>
                                                <div class="table-responsive mt-2">
                                                    <table class="table table-sm table-bordered mb-2">
                                                        <tbody>
                                                            <?php foreach ($vacancy->toArray() as $field => $value) : ?>
                                                                <?php
                                                                if ($value === null) {
                                                                    $displayValue = '-';
                                                                } elseif (is_scalar($value)) {
                                                                    $displayValue = (string)$value;
                                                                } else {
                                                                    $displayValue = json_encode($value);
                                                                }
                                                                ?>
                                                                <tr>
                                                                    <?php if ($field === 'id') : ?>
                                                                        <th colspan="2">
                                                                            रिक्त पद #<?= h($vacancyIndex + 1) ?>
                                                                            (ID: <?= h($displayValue) ?>)
                                                                        </th>
                                                                    <?php else : ?>
                                                                        <th><?= h($field) ?></th>
                                                                        <td><?= h($displayValue) ?></td>
                                                                    <?php endif; ?>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php endforeach; ?>
                                        </details>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $this->Form->create(null, [
                                        'url' => [
                                            'prefix' => 'Recruit',
                                            'controller' => 'DistrictClerk',
                                            'action' => 'updateAdvertisementEducationLevel',
                                        ],
                                    ]) ?>
                                    <?= $this->Form->hidden('id', [
                                        'value' => $advertisement->id,
                                    ]) ?>
                                    <?= $this->Form->select(
                                        'education_level',
                                        $educationLevelOptions,
                                        [
                                            'empty' => 'स्तर निवडा',
                                            'required' => true,
                                            'class' => 'form-select form-select-sm mb-2',
                                        ]
                                    ) ?>
                                    <?= $this->Form->button('अद्ययावत करा', [
                                        'class' => 'btn btn-sm btn-primary d-none',
                                    ]) ?>
                                    <?= $this->Form->end() ?>
                                    <?= $this->Form->create(null, [
                                        'url' => [
                                            'prefix' => 'Recruit',
                                            'controller' => 'DistrictClerk',
                                            'action' => 'deleteAdvertisement',
                                        ],
                                        'class' => 'mt-2',
                                        'onsubmit' => 'return confirm("ही जाहिरात आणि संबंधित डेटा हटवायचा आहे का?");',
                                    ]) ?>
                                    <?= $this->Form->hidden('id', [
                                        'value' => $advertisement->id,
                                    ]) ?>
                                    <?= $this->Form->button('हटवा', [
                                        'type' => 'submit',
                                        'class' => 'btn btn-sm btn-danger d-none',
                                    ]) ?>
                                    <?= $this->Form->end() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
