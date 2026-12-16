<style>
    .post-summary-page {
        --border: #374151;
        --header: #e8eef7;
        --subheader: #f3f6fa;
        --total: #e7f3e8;
        --text: #172033;
        color: var(--text);
    }

    .post-summary-page .summary-tabs {
        border-bottom: 1px solid #dbe3ef;
    }

    .post-summary-page .summary-tab {
        border: 0;
        border-radius: 8px 8px 0 0;
        color: #596781;
        font-weight: 600;
        margin-bottom: -1px;
        padding: 10px 16px;
    }

    .post-summary-page .summary-tab.active {
        background: #fff;
        border: 1px solid #dbe3ef;
        border-bottom: 1px solid #fff;
        color: #2947a9;
    }

    .post-summary-report {
        background: #fff;
        border: 1px solid #dbe3ef;
        border-radius: 0 10px 10px;
        box-shadow: 0 4px 18px rgba(20, 35, 60, .07);
        padding: 24px;
    }

    .post-summary-report h1 {
        font-size: 25px;
        margin: 0 0 6px;
        text-align: center;
    }

    .post-summary-year {
        color: #4b5563;
        font-size: 15px;
        margin: 0 0 20px;
        text-align: center;
    }

    .post-summary-table-wrap {
        overflow-x: auto;
    }

    .post-summary-table {
        border-collapse: collapse;
        font-size: 14px;
        min-width: 850px;
        text-align: center;
        width: 100%;
    }

    .post-summary-table th,
    .post-summary-table td {
        border: 1px solid var(--border);
        padding: 10px 8px;
    }

    .post-summary-table thead tr:first-child th {
        background: var(--header);
        font-size: 15px;
    }

    .post-summary-table thead tr:nth-child(2) th {
        background: var(--subheader);
    }

    .post-summary-table th[rowspan="2"] {
        vertical-align: middle;
    }

    .post-summary-table td.school {
        font-weight: 600;
        text-align: left;
    }

    .post-summary-table tbody tr:nth-child(even) {
        background: #fafbfd;
    }

    .post-summary-table tfoot th,
    .post-summary-table tfoot td {
        background: var(--total);
        font-weight: 700;
    }

    .post-summary-empty {
        border: 1px dashed #cbd4e4;
        border-radius: 8px;
        color: #596781;
        padding: 24px;
        text-align: center;
    }

    @media print {
        .summary-tabs,
        .navbar,
        header,
        footer {
            display: none !important;
        }
        .post-summary-report {
            border: 0;
            box-shadow: none;
            padding: 0;
        }
        .post-summary-table {
            font-size: 11px;
            min-width: 0;
        }
        .post-summary-table th,
        .post-summary-table td {
            padding: 8px 5px;
        }
        .tab-pane {
            display: block !important;
            opacity: 1;
        }
    }
</style>

<main class="container-fluid py-4 post-summary-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <form method="get" action="<?= $this->Url->build([
            'prefix' => 'Recruit',
            'controller' => 'Sanstha',
            'action' => 'postSummary'
        ]) ?>" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="academic_year" class="form-label mb-1">Academic year</label>
                <select id="academic_year" name="academic_year" class="form-select" required>
                    <?php foreach ($academicYears as $year): ?>
                        <option value="<?= h($year) ?>" <?= $year === $academicYear ? 'selected' : '' ?>>
                            <?= h($year) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Show summary</button>
        </form>
    </div>

    <p class="text-muted small mb-3">
        Working-post totals use the records in the working-post table, which does not store an academic year.
    </p>
    <?php if (!$isAcademicYearValid): ?>
        <div class="alert alert-warning" role="alert">
            The requested academic year is not available. Showing <?= h($academicYear) ?>.
        </div>
    <?php endif; ?>

    <?php
    $reportTypes = [
        'secondary' => 'माध्यमिक विद्यालय – रिक्त व अतिरिक्त पदांची स्थिती',
        'higher_secondary' => 'उच्च माध्यमिक विद्यालय – रिक्त व अतिरिक्त पदांची स्थिती'
    ];
    ?>

    <ul class="nav summary-tabs mb-0" role="tablist">
        <?php $index = 0; ?>
        <?php foreach ($reportTypes as $key => $title): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link summary-tab <?= $index === 0 ? 'active' : '' ?>"
                        id="<?= h($key) ?>-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#<?= h($key) ?>-report"
                        type="button"
                        role="tab">
                    <?= h(str_replace(' Sansthas – Post Summary', '', $title)) ?>
                </button>
            </li>
            <?php $index++; ?>
        <?php endforeach; ?>
    </ul>

    <div class="tab-content">
        <?php $index = 0; ?>
        <?php foreach ($reportTypes as $key => $title): ?>
            <?php
            $rows = $summaries[$key] ?? [];
            $totals = [
                'sanctioned' => ['lab' => 0, 'lib' => 0, 'clerk' => 0],
                'working' => ['lab' => 0, 'lib' => 0, 'clerk' => 0]
            ];
            ?>
            <div class="tab-pane fade <?= $index === 0 ? 'show active' : '' ?>"
                 id="<?= h($key) ?>-report"
                 role="tabpanel"
                 aria-labelledby="<?= h($key) ?>-tab">
                <section class="post-summary-report">
                    <h1><?= h($title) ?></h1>
                    <p class="post-summary-year">Academic Year: <?= h($academicYear) ?></p>

                    <?php if (empty($rows)): ?>
                        <div class="post-summary-empty">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            No <?= $key === 'secondary' ? 'secondary' : 'higher secondary' ?> school details found.
                        </div>
                    <?php else: ?>
                        <div class="post-summary-table-wrap">
                            <table class="post-summary-table">
                                <thead>
                                    <tr>
                                        <th rowspan="2">Sr. No.</th>
                                        <th rowspan="2">UDISE ID</th>
                                        <th rowspan="2">School Name</th>
                                        <th colspan="3">Sanctioned Posts</th>
                                        <th colspan="3">Working Posts</th>
                                        <th colspan="3">Vacant / Excess Posts</th>
                                    </tr>
                                    <tr>
                                        <th>Lab Assistant</th>
                                        <th>Librarian</th>
                                        <th>Jr. Clerk</th>
                                        <th>Lab Assistant</th>
                                        <th>Librarian </th>
                                        <th>Jr. Clerk</th>
                                        <th>Lab Assistant</th>
                                        <th>Library Assistant</th>
                                        <th>Jr. Clerk</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $srNo => $row): ?>
                                        <?php
                                        foreach (['lab', 'lib', 'clerk'] as $category) {
                                            $totals['sanctioned'][$category] += $row['sanctioned'][$category];
                                            $totals['working'][$category] += $row['working'][$category];
                                        }
                                        ?>
                                        <tr>
                                            <td><?= h($srNo + 1) ?></td>
                                            <td><?= h($row['udise_code']) ?></td>
                                            <td class="school"><?= h($row['school_name']) ?></td>
                                            <td><?= h($row['sanctioned']['lab']) ?></td>
                                            <td><?= h($row['sanctioned']['lib']) ?></td>
                                            <td><?= h($row['sanctioned']['clerk']) ?></td>
                                            <td><?= h($row['working']['lab']) ?></td>
                                            <td><?= h($row['working']['lib']) ?></td>
                                            <td><?= h($row['working']['clerk']) ?></td>
                                            <td><?= h($row['sanctioned']['lab'] - $row['working']['lab']) ?></td>
                                            <td><?= h($row['sanctioned']['lib'] - $row['working']['lib']) ?></td>
                                            <td><?= h($row['sanctioned']['clerk'] - $row['working']['clerk']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3">Total</th>
                                        <td><?= h($totals['sanctioned']['lab']) ?></td>
                                        <td><?= h($totals['sanctioned']['lib']) ?></td>
                                        <td><?= h($totals['sanctioned']['clerk']) ?></td>
                                        <td><?= h($totals['working']['lab']) ?></td>
                                        <td><?= h($totals['working']['lib']) ?></td>
                                        <td><?= h($totals['working']['clerk']) ?></td>
                                        <td><?= h($totals['sanctioned']['lab'] - $totals['working']['lab']) ?></td>
                                        <td><?= h($totals['sanctioned']['lib'] - $totals['working']['lib']) ?></td>
                                        <td><?= h($totals['sanctioned']['clerk'] - $totals['working']['clerk']) ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
            <?php $index++; ?>
        <?php endforeach; ?>
    </div>
</main>
