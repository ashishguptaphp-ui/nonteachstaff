<?php echo $this->element('recruit/districtclerk/menu'); ?>
<div class="container-fluid py-3">
    <h4 class="mb-3">सर्व संस्था माहिती (All Sanstha Fields)</h4>

    <div class="alert alert-info">
        एकूण संस्था: <strong><?= count($sansthas) ?></strong>
    </div>

    <?php if (count($sansthas) === 0): ?>
        <div class="alert alert-warning">या जिल्ह्यात संस्था उपलब्ध नाहीत.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>क्र.</th>
                        <?php foreach ($columns as $column): ?>
                            <th><?= h(ucwords(str_replace('_', ' ', $column))) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sansthas as $index => $sanstha): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <?php foreach ($columns as $column): ?>
                                <?php
                                $value = $sanstha->get($column);
                                if ($value instanceof \DateTimeInterface) {
                                    $value = $value->format('Y-m-d H:i:s');
                                } elseif (is_array($value) || is_object($value)) {
                                    $value = json_encode(
                                        $value,
                                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                                    );
                                } elseif (is_bool($value)) {
                                    $value = $value ? 'Yes' : 'No';
                                } elseif ($value === null) {
                                    $value = '-';
                                }
                                ?>
                                <td><?= h((string)$value) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
