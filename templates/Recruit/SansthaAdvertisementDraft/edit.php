<?php
$minority = in_array((string)$minoritySanstha, ['2', '3'], true);
$schoolLevels = ['S', 'HS', 'P'];
$vacancyCategories = ['SC', 'ST', 'OBC', 'VJNT', 'EWS', 'SEBC', 'GENERAL'];
$grandOptions = \App\Model\Table\PostAdvertisementVacanciesTable::GRAND_OPTIONS;
$reasonOptions = \App\Model\Table\PostAdvertisementVacanciesTable::VACANT_REASON_OPTIONS;
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="mb-1">जाहिरात अर्ज संपादित करा</h3>
            <div class="text-muted">अर्ज क्रमांक: <?= h($applicationId) ?></div>
        </div>
        <?= $this->Html->link('अर्जांच्या यादीवर परत जा', ['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'advertisementList'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <div id="draftEditError" class="alert alert-danger d-none" role="alert"></div>
    <div id="draftEditLoading" class="alert alert-info">अर्जाची माहिती लोड होत आहे...</div>
    <form id="advertisementDraftEditForm" class="card card-body d-none">
        <section id="draftEditStep1">
            <h5>टप्पा १: पदे निवडा</h5>
            <p class="text-muted">या अर्जातील निवडलेली पदे आधीच निवडलेली दिसतील. वापरात असलेली इतर अर्जांची पदे उपलब्ध नाहीत.</p>
            <?php foreach ($schoolLevels as $schoolLevel): ?>
                <?php if (!empty($vacanciesByLevel[$schoolLevel])): ?>
                    <h6 class="mt-3"><?= h($schoolLevelLabels[$schoolLevel] ?? $schoolLevel) ?></h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>निवडा</th>
                                    <th>शाळा</th>
                                    <th>UDISE</th>
                                    <th>पद</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vacanciesByLevel[$schoolLevel] as $vacancy): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input draft-vacancy" value="<?= h($vacancy->id) ?>"
                                                data-school-level="<?= h($schoolLevel) ?>"
                                                data-school-name="<?= h($vacancy->school_name) ?>"
                                                data-udise-code="<?= h($vacancy->udise_code) ?>"
                                                data-post-name="<?= h($vacancy->post_name) ?>">
                                        </td>
                                        <td><?= h($vacancy->school_name) ?></td>
                                        <td><?= h($vacancy->udise_code) ?></td>
                                        <td><?= h($vacancy->post_name) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <button type="button" class="btn btn-primary" id="draftEditNext">पुढे</button>
        </section>

        <section id="draftEditStep2" class="d-none">
            <h5>टप्पा २: अर्जाची माहिती व कागदपत्रे</h5>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>शाळा</th>
                            <th>पद</th>
                            <?php if (!$minority): ?><th>प्रवर्ग</th><?php endif; ?>
                            <th>रिक्त पदाचे कारण</th>
                            <th>अनुदान</th>
                        </tr>
                    </thead>
                    <tbody id="draftSelectedVacancies"></tbody>
                </table>
            </div>

            <fieldset class="mb-3">
                <legend class="fs-6">पदाचा कालावधी</legend>
                <label class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="period" value="1">
                    <span class="form-check-label">पायाभूत</span>
                </label>
                <label class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="period" value="2">
                    <span class="form-check-label">सन २०२३-२४ नंतर पद मंजूर</span>
                </label>
                <div id="draftPeriodFileWrap" class="mt-2 d-none">
                    <label class="form-label">पायाभूत पदाचा PDF</label>
                    <input type="file" class="form-control draft-pdf" name="periodFile" accept=".pdf">
                </div>
                <div id="draftPeriodApprovalWrap" class="mt-2 d-none">
                    <div>संचालक/शासन मान्यता घेतली आहे का?</div>
                    <label class="form-check form-check-inline"><input class="form-check-input" type="radio" name="period2324" value="1"> <span class="form-check-label">होय</span></label>
                    <label class="form-check form-check-inline"><input class="form-check-input" type="radio" name="period2324" value="2"> <span class="form-check-label">नाही</span></label>
                </div>
                <div id="draftPeriod2324FileWrap" class="mt-2 d-none">
                    <label class="form-label">मान्यता PDF</label>
                    <input type="file" class="form-control draft-pdf" name="period2324File" accept=".pdf">
                </div>
            </fieldset>

            <?php if (!$minority): ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">रोस्टर PDF</label>
                        <input type="file" class="form-control draft-pdf" name="advApprovelFile" accept=".pdf">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">मंजुरीची तारीख</label>
                        <input type="date" class="form-control" id="draftSanctionsDate" name="sanctions_date">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">जावक क्रमांक</label>
                        <input type="text" class="form-control" id="draftOutwardNumber" name="outward_number">
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">संस्थेचा ठराव PDF</label>
                    <input type="file" class="form-control draft-pdf" name="resolutionFile" accept=".pdf">
                </div>
                <div class="col-md-4">
                    <label class="form-label">अनुकंपा माहिती PDF</label>
                    <input type="file" class="form-control draft-pdf" name="CADetailsFile" accept=".pdf">
                </div>
                <div class="col-md-4">
                    <label class="form-label">अनुकंपा माहिती</label>
                    <label class="form-check form-check-inline"><input class="form-check-input" type="radio" name="cadetails" value="1"> <span class="form-check-label">होय</span></label>
                    <label class="form-check form-check-inline"><input class="form-check-input" type="radio" name="cadetails" value="2"> <span class="form-check-label">नाही</span></label>
                </div>
            </div>

            <div id="draftSchoolDocuments" class="mb-3"></div>

            <fieldset class="mb-3">
                <legend class="fs-6">या प्रकरणासंदर्भात न्यायालयीन आदेश निर्गमित झाला आहे का?</legend>
                <label class="form-check form-check-inline"><input class="form-check-input" type="radio" name="courtOrder" value="1"> <span class="form-check-label">होय</span></label>
                <label class="form-check form-check-inline"><input class="form-check-input" type="radio" name="courtOrder" value="0"> <span class="form-check-label">नाही</span></label>
                <div id="draftCourtOrderWrap" class="row g-3 mt-1 d-none">
                    <div class="col-md-4"><label class="form-label">याचिका क्रमांक</label><input type="text" class="form-control" name="courtOrderPetitionNumber"></div>
                    <div class="col-md-4"><label class="form-label">दिनांक</label><input type="date" class="form-control" name="courtOrderDate"></div>
                    <div class="col-md-4"><label class="form-label">न्यायालयीन आदेश PDF</label><input type="file" class="form-control draft-pdf" name="courtOrderFile" accept=".pdf"></div>
                </div>
            </fieldset>

            <div id="draftEditProgress" class="mb-3" aria-live="polite"></div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="draftDeclaration">
                <label class="form-check-label" for="draftDeclaration">मी खात्रीपूर्वक सांगतो/सांगते की, वरील सर्व माहिती व कागदपत्रे खरी आहेत.</label>
            </div>
            <button type="button" class="btn btn-outline-secondary" id="draftEditBack">मागे</button>
            <button type="submit" class="btn btn-success" id="draftEditSubmit">बदल जतन करा</button>
        </section>
    </form>
</div>

<script>
$(function () {
    const applicationId = <?= json_encode((string)$applicationId) ?>;
    const minoritySanstha = <?= json_encode($minority) ?>;
    const categoryOptions = <?= json_encode($vacancyCategories) ?>;
    const grandOptions = <?= json_encode($grandOptions) ?>;
    const reasonOptions = <?= json_encode($reasonOptions) ?>;
    const getDraftUrl = <?= json_encode($this->Url->build(['prefix' => 'Recruit', 'controller' => 'SansthaAdvertisementDraft', 'action' => 'getAdvertisementDraft'])) ?>;
    const updateDraftUrl = <?= json_encode($this->Url->build(['prefix' => 'Recruit', 'controller' => 'SansthaAdvertisementDraft', 'action' => 'updateAdvertisementDraft'])) ?>;
    const uploadUrl = <?= json_encode($this->Url->build(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'uploadAdvertisementDocument'])) ?>;
    const listUrl = <?= json_encode($this->Url->build(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'advertisementList'])) ?>;
    const csrfToken = $('meta[name="csrfToken"]').attr('content');
    let draftData = null;
    let submissionKey = createUuid();
    const uploadCache = new Map();
    const categoryLabels = {
        SC: 'SC', ST: 'ST', OBC: 'OBC', VJNT: 'VJNT',
        EWS: 'EWS', SEBC: 'SEBC', GENERAL: 'General'
    };

    function createUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (char) {
            const random = Math.random() * 16 | 0;
            return (char === 'x' ? random : (random & 3 | 8)).toString(16);
        });
    }

    function fail(message) {
        $('#draftEditError').removeClass('d-none').text(message);
    }

    function loadDraft() {
        if (!csrfToken) {
            fail('सुरक्षा टोकन उपलब्ध नाही. पृष्ठ पुन्हा लोड करा.');
            $('#draftEditLoading').addClass('d-none');
            return;
        }
        $.ajax({
            url: getDraftUrl,
            type: 'POST',
            data: JSON.stringify({post_id: applicationId}),
            contentType: 'application/json; charset=utf-8',
            dataType: 'json',
            headers: {'X-CSRF-Token': csrfToken}
        }).done(function (response) {
            if (!response.success || !response.data) {
                fail(response.message || 'अर्जाची माहिती लोड करता आली नाही.');
                return;
            }
            draftData = response.data;
            const selectedIds = new Set(draftData.vacancies.map(function (item) {
                return String(item.vacancy_id);
            }));
            $('.draft-vacancy').each(function () {
                this.checked = selectedIds.has(String(this.value));
            });
            $('input[name="period2324"][value="' + String(draftData.application.period2324 || '') + '"]').prop('checked', true);
            $('input[name="period"][value="' + String(draftData.application.period) + '"]').prop('checked', true).trigger('change');
            if (String(draftData.application.period) === '2') {
                $('input[name="period2324"]:checked').trigger('change');
            }
            $('input[name="cadetails"][value="' + String(draftData.application.cadetails || '') + '"]').prop('checked', true);
            $('input[name="courtOrder"][value="' + (String(draftData.application.court_order) === '1' || String(draftData.application.court_order).toLowerCase() === 't' ? '1' : '0') + '"]').prop('checked', true).trigger('change');
            $('input[name="courtOrderPetitionNumber"]').val(draftData.application.court_order_petition_number || '');
            $('input[name="courtOrderDate"]').val(draftData.application.court_order_date || '');
            $('#draftSanctionsDate').val(draftData.application.sanctions_date || '');
            $('#draftOutwardNumber').val(draftData.application.outward_number || '');
            $('#draftEditLoading').addClass('d-none');
            $('#advertisementDraftEditForm').removeClass('d-none');
        }).fail(function (xhr) {
            fail(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'अर्जाची माहिती लोड करता आली नाही.');
        });
    }

    function optionHtml(options, selected) {
        return Object.keys(options).map(function (value) {
            const isSelected = String(value) === String(selected) ? ' selected' : '';
            return '<option value="' + $('<div>').text(value).html() + '"' + isSelected + '>' +
                $('<div>').text(options[value]).html() + '</option>';
        }).join('');
    }

    function selectedVacancies() {
        return $('.draft-vacancy:checked').map(function () {
            return {
                vacancy_id: String(this.value),
                school_level: this.dataset.schoolLevel,
                school_name: this.dataset.schoolName,
                udise_code: this.dataset.udiseCode,
                post_name: this.dataset.postName
            };
        }).get();
    }

    function renderSelectedVacancies(selected) {
        const saved = new Map(draftData.vacancies.map(function (vacancy) {
            return [String(vacancy.vacancy_id), vacancy];
        }));
        const rows = selected.map(function (vacancy) {
            const previous = saved.get(vacancy.vacancy_id) || {};
            const categorySelect = minoritySanstha
                ? '<input type="hidden" class="draft-category" value="">'
                : '<select class="form-select draft-category"><option value="">प्रवर्ग निवडा</option>' +
                    categoryOptions.map(function (category) {
                        const selectedAttribute = category === previous.category ? ' selected' : '';
                        return '<option value="' + category + '"' + selectedAttribute + '>' + categoryLabels[category] + '</option>';
                    }).join('') + '</select>';
            return '<tr data-vacancy-id="' + vacancy.vacancy_id + '" data-school-level="' + vacancy.school_level + '">' +
                '<td>' + $('<div>').text(vacancy.school_name).html() + '</td>' +
                '<td>' + $('<div>').text(vacancy.post_name).html() + '</td>' +
                (!minoritySanstha ? '<td>' + categorySelect + '</td>' : '') +
                '<td><select class="form-select draft-reason"><option value="">कारण निवडा</option>' +
                    optionHtml(reasonOptions, previous.vacant_reason) + '</select></td>' +
                '<td><select class="form-select draft-grand"><option value="">अनुदान निवडा</option>' +
                    optionHtml(grandOptions, previous.grand) + '</select></td></tr>';
        }).join('');
        $('#draftSelectedVacancies').html(rows);
    }

    function renderSchoolDocuments(selected) {
        const savedDetails = draftData.application.sm_details || {};
        const schools = new Map();
        selected.forEach(function (vacancy) {
            schools.set(vacancy.udise_code, vacancy.school_name);
        });
        const markup = Array.from(schools.entries()).map(function (entry) {
            const udise = entry[0];
            const schoolName = entry[1];
            const saved = savedDetails[udise] || {};
            const checkedYes = String(saved.smdetails) === '1' ? ' checked' : '';
            const checkedNo = String(saved.smdetails) === '2' ? ' checked' : '';
            const safeUdise = $('<div>').text(udise).html();
            return '<div class="card card-body mb-3 draft-school-document" data-udise="' + safeUdise + '">' +
                '<h6>' + $('<div>').text(schoolName).html() + ' (' + safeUdise + ')</h6>' +
                '<div class="mb-2">संस्थेमध्ये शिक्षकेतर अतिरिक्त कर्मचारी आहे का?</div>' +
                '<label class="form-check form-check-inline"><input class="form-check-input draft-sm-choice" type="radio" name="smdetails[' + safeUdise + ']" value="1"' + checkedYes + '> <span class="form-check-label">होय</span></label>' +
                '<label class="form-check form-check-inline"><input class="form-check-input draft-sm-choice" type="radio" name="smdetails[' + safeUdise + ']" value="2"' + checkedNo + '> <span class="form-check-label">नाही</span></label>' +
                '<div class="mt-2"><label class="form-label">संच मान्यता PDF</label><input type="file" class="form-control draft-pdf draft-sanch-file" accept=".pdf" data-udise="' + safeUdise + '"></div>' +
                '<div class="mt-2 draft-sm-file-wrap ' + (checkedNo ? '' : 'd-none') + '"><label class="form-label">अतिरिक्त कर्मचारी माहिती PDF</label><input type="file" class="form-control draft-pdf draft-sm-file" accept=".pdf" data-udise="' + safeUdise + '"></div>' +
                '</div>';
        }).join('');
        $('#draftSchoolDocuments').html(markup);
    }

    function showStep2(selected) {
        renderSelectedVacancies(selected);
        renderSchoolDocuments(selected);
        $('#draftEditStep1').addClass('d-none');
        $('#draftEditStep2').removeClass('d-none');
    }

    function currentSchoolLevel(selected) {
        return selected.length ? selected[0].school_level : '';
    }

    function addDescriptor(descriptors, input, documentType, udiseCode) {
        const file = input && input.files ? input.files[0] : null;
        if (!file) {
            throw new Error('कृपया आवश्यक PDF निवडा: ' + documentType + (udiseCode ? ' (' + udiseCode + ')' : ''));
        }
        if (file.size < 1 || file.size > 2 * 1024 * 1024) {
            throw new Error(file.name + ' फाईलचा आकार 2 MB पेक्षा कमी असावा.');
        }
        if (!/\.pdf$/i.test(file.name) || (file.type && file.type !== 'application/pdf')) {
            throw new Error(file.name + ' ही PDF फाईल नाही.');
        }
        const key = documentType + ':' + (udiseCode || '');
        const signature = [file.name, file.size, file.lastModified].join('|');
        let cached = uploadCache.get(key);
        if (!cached || cached.signature !== signature) {
            cached = {signature: signature, clientUploadId: createUuid(), token: null};
            uploadCache.set(key, cached);
        }
        descriptors.push({key: key, type: documentType, udise: udiseCode || '', file: file, cached: cached});
    }

    function uploadFile(descriptor, csrf) {
        if (descriptor.cached.token) {
            return Promise.resolve(descriptor.cached.token);
        }
        const formData = new FormData();
        formData.append('file', descriptor.file, descriptor.file.name);
        formData.append('document_type', descriptor.type);
        formData.append('udise_code', descriptor.udise);
        formData.append('client_upload_id', descriptor.cached.clientUploadId);
        return new Promise(function (resolve, reject) {
            $.ajax({
                url: uploadUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                headers: {'X-CSRF-Token': csrf},
                success: function (response) {
                    if (!response.success || !response.upload_token) {
                        reject(new Error(response.message || 'PDF अपलोड करता आला नाही.'));
                        return;
                    }
                    descriptor.cached.token = response.upload_token;
                    resolve(response.upload_token);
                },
                error: function (xhr) {
                    reject(new Error(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'PDF अपलोड करता आला नाही.'));
                }
            });
        });
    }

    function saveDraft(selected) {
        if (!$('#draftDeclaration').is(':checked')) {
            throw new Error('कृपया घोषणेला संमती द्या.');
        }
        if (!csrfToken) {
            throw new Error('सुरक्षा टोकन उपलब्ध नाही. पृष्ठ पुन्हा लोड करा.');
        }
        const period = $('input[name="period"]:checked').val();
        const period2324 = $('input[name="period2324"]:checked').val() || '';
        const caDetails = $('input[name="cadetails"]:checked').val();
        const courtOrder = $('input[name="courtOrder"]:checked').val();
        const sanctionsDate = $('#draftSanctionsDate').val();
        const outwardNumber = $.trim($('#draftOutwardNumber').val() || '');
        const schoolDetails = {};
        const descriptors = [];
        const vacancies = [];
        $('#draftSelectedVacancies tr').each(function () {
            const category = $(this).find('.draft-category').val() || '';
            const grand = $(this).find('.draft-grand').val();
            const reason = $(this).find('.draft-reason').val();
            if (!minoritySanstha && !category) {
                throw new Error('प्रत्येक पदासाठी प्रवर्ग निवडा.');
            }
            if (grand === '' || reason === '') {
                throw new Error('प्रत्येक पदासाठी अनुदान आणि रिक्त पदाचे कारण निवडा.');
            }
            vacancies.push({
                vacancy_id: $(this).data('vacancy-id'),
                category: category,
                grand: grand,
                vacant_reason: reason
            });
        });
        if (!['1', '2'].includes(String(period)) || !['1', '2'].includes(String(caDetails)) ||
            (period === '2' && !['1', '2'].includes(String(period2324)))) {
            throw new Error('कृपया आवश्यक अर्ज पर्याय निवडा.');
        }
        if (courtOrder !== '0' && courtOrder !== '1') {
            throw new Error('कृपया न्यायालयीन आदेशाबाबत निवडा.');
        }
        if (!minoritySanstha && (!sanctionsDate || !outwardNumber)) {
            throw new Error('मंजुरीची तारीख आणि जावक क्रमांक भरा.');
        }
        if (period === '1') {
            addDescriptor(descriptors, $('input[name="periodFile"]')[0], 'periodFile');
        } else if (period2324 === '1') {
            addDescriptor(descriptors, $('input[name="period2324File"]')[0], 'period2324File');
        }
        if (!minoritySanstha) {
            addDescriptor(descriptors, $('input[name="advApprovelFile"]')[0], 'advApprovelFile');
        }
        addDescriptor(descriptors, $('input[name="resolutionFile"]')[0], 'resolutionFile');
        addDescriptor(descriptors, $('input[name="CADetailsFile"]')[0], 'CADetailsFile');
        if (courtOrder === '1') {
            addDescriptor(descriptors, $('input[name="courtOrderFile"]')[0], 'courtOrderFile');
        }
        const uniqueSchools = Array.from(new Set(selected.map(function (vacancy) { return vacancy.udise_code; })));
        uniqueSchools.forEach(function (udise) {
            const schoolCard = $('.draft-school-document').filter(function () {
                return String($(this).data('udise')) === String(udise);
            });
            schoolDetails[udise] = schoolCard.find('.draft-sm-choice:checked').val();
            if (!['1', '2'].includes(String(schoolDetails[udise]))) {
                throw new Error('प्रत्येक शाळेसाठी शिक्षकेतर कर्मचाऱ्यांबाबत उत्तर निवडा.');
            }
            addDescriptor(descriptors, schoolCard.find('.draft-sanch-file')[0], 'sanch_manyata', udise);
            if (schoolDetails[udise] === '2') {
                addDescriptor(descriptors, schoolCard.find('.draft-sm-file')[0], 'smDetailsFile', udise);
            }
        });

        const button = $('#draftEditSubmit').prop('disabled', true).text('PDF अपलोड होत आहेत...');
        $('#draftEditProgress').empty();
        return descriptors.reduce(function (promise, descriptor) {
            return promise.then(function () {
                const row = $('<div class="small"></div>').text(descriptor.file.name + ': अपलोड होत आहे');
                $('#draftEditProgress').append(row);
                return uploadFile(descriptor, csrfToken).then(function () {
                    row.text(descriptor.file.name + ': अपलोड पूर्ण');
                });
            });
        }, Promise.resolve()).then(function () {
            const uploadTokens = {};
            descriptors.forEach(function (descriptor) {
                if (descriptor.udise) {
                    uploadTokens[descriptor.type] = uploadTokens[descriptor.type] || {};
                    uploadTokens[descriptor.type][descriptor.udise] = descriptor.cached.token;
                } else {
                    uploadTokens[descriptor.type] = descriptor.cached.token;
                }
            });
            const payload = {
                edit_advertisement_id: applicationId,
                submission_key: submissionKey,
                school_level: currentSchoolLevel(selected),
                vacancies: vacancies,
                period: period,
                period2324: period2324,
                cadetails: caDetails,
                courtOrder: courtOrder,
                courtOrderPetitionNumber: $('input[name="courtOrderPetitionNumber"]').val() || '',
                courtOrderDate: $('input[name="courtOrderDate"]').val() || '',
                sanctions_date: sanctionsDate,
                outward_number: outwardNumber,
                minority_sanstha: <?= json_encode((string)$minoritySanstha) ?>,
                smdetails: schoolDetails,
                upload_tokens: uploadTokens
            };
            $('#draftEditProgress').append($('<div class="small"></div>').text('अर्ज जतन होत आहे...'));
            return $.ajax({
                url: updateDraftUrl,
                type: 'POST',
                data: JSON.stringify(payload),
                contentType: 'application/json; charset=utf-8',
                dataType: 'json',
                headers: {'X-CSRF-Token': csrfToken}
            });
        }).then(function (response) {
            if (!response.success) {
                throw new Error(response.message || 'अर्ज जतन करता आला नाही.');
            }
            alert(response.message || 'अर्ज यशस्वीरीत्या जतन केला.');
            window.location.href = listUrl;
        }).catch(function (error) {
            if (error.responseJSON && error.responseJSON.code === 'UPLOAD_TOKENS_STALE') {
                descriptors.forEach(function (descriptor) {
                    descriptor.cached.clientUploadId = createUuid();
                    descriptor.cached.token = null;
                });
            }
            const message = error.responseJSON && error.responseJSON.message
                ? error.responseJSON.message
                : (error.message && error.message !== 'error' ? error.message : 'अर्ज जतन करता आला नाही.');
            fail(message);
            $('#draftEditSubmit').prop('disabled', false).text('बदल जतन करा');
        });
    }

    $('#draftEditNext').on('click', function () {
        const selected = selectedVacancies();
        if (!selected.length) {
            fail('कृपया किमान एक पद निवडा.');
            return;
        }
        if (selected.some(function (vacancy) { return vacancy.school_level !== selected[0].school_level; })) {
            fail('एकाच शाळेच्या स्तरातील पदे निवडा.');
            return;
        }
        $('#draftEditError').addClass('d-none');
        showStep2(selected);
    });

    $('#draftEditBack').on('click', function () {
        $('#draftEditStep2').addClass('d-none');
        $('#draftEditStep1').removeClass('d-none');
    });

    $('input[name="period"]').on('change', function () {
        const isBase = this.value === '1';
        $('#draftPeriodFileWrap').toggleClass('d-none', !isBase);
        $('#draftPeriodApprovalWrap').toggleClass('d-none', isBase);
        if (isBase) {
            $('input[name="period2324"]').prop('checked', false);
            $('#draftPeriod2324FileWrap').addClass('d-none');
        }
    });
    $('input[name="period2324"]').on('change', function () {
        $('#draftPeriod2324FileWrap').toggleClass('d-none', this.value !== '1');
    });
    $('input[name="courtOrder"]').on('change', function () {
        $('#draftCourtOrderWrap').toggleClass('d-none', this.value !== '1');
    });
    $(document).on('change', '.draft-sm-choice', function () {
        const wrap = $(this).closest('.draft-school-document').find('.draft-sm-file-wrap');
        wrap.toggleClass('d-none', this.value !== '2');
    });
    $('#advertisementDraftEditForm').on('submit', function (event) {
        event.preventDefault();
        $('#draftEditError').addClass('d-none');
        const selected = selectedVacancies();
        try {
            saveDraft(selected);
        } catch (error) {
            fail(error.message);
        }
    });

    loadDraft();
});
</script>
