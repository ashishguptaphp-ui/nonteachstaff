<div class="container-fluid py-4">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h1 class="h5 mb-0">रिक्त पदांची यादी</h1>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="districtFilter">जिल्हा</label>
                    <select class="form-select" id="districtFilter">
                        <option value="">जिल्हा निवडा</option>
                        <?php foreach ($districts as $district): ?>
                            <option value="<?= h($district->id) ?>"><?= h($district->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="blockFilter">तालुका / ब्लॉक</label>
                    <select class="form-select" id="blockFilter" disabled>
                        <option value="">आधी जिल्हा निवडा</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="clusterFilter">क्लस्टर</label>
                    <select class="form-select" id="clusterFilter" disabled>
                        <option value="">आधी ब्लॉक निवडा</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="schoolFilter">शाळा</label>
                    <select class="form-select" id="schoolFilter" disabled>
                        <option value="">आधी क्लस्टर निवडा</option>
                    </select>
                </div>
            </div>

            <div id="vacancyStatus" class="mt-3" role="status" aria-live="polite"></div>

            <div class="table-responsive mt-3">
                <table class="table table-bordered table-striped table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>अ.क्र.</th>
                            <th>पदाचे नाव</th>
                            <th>पद क्रमांक</th>
                            <th>वेतनश्रेणी</th>
                            <th>नियुक्ती प्रवर्ग</th>
                            <th>शाळा</th>
                            <th>UDISE कोड</th>
                            <th>कारवाई</th>
                        </tr>
                    </thead>
                    <tbody id="vacantPostsBody">
                        <tr>
                            <td colspan="8" class="text-center text-muted">रिक्त पदे पाहण्यासाठी शाळा निवडा.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$(function () {
    const endpoint = <?= json_encode($this->Url->build([
        'prefix' => 'Recruit',
        'controller' => 'DivisionClerk',
        'action' => 'vacantPostOptions'
    ])) ?>;
    const vacancyFormEndpoint = <?= json_encode($this->Url->build([
        'prefix' => 'Recruit',
        'controller' => 'DivisionClerk',
        'action' => 'vacantPostForm'
    ])) ?>;
    const csrfToken = $('meta[name="csrfToken"]').attr('content');
    const selectors = {
        district: $('#districtFilter'),
        block: $('#blockFilter'),
        cluster: $('#clusterFilter'),
        school: $('#schoolFilter')
    };

    function setPlaceholder($select, text) {
        $select.empty().append($('<option>', {value: '', text: text})).prop('disabled', true);
    }

    function resetAfter(level) {
        const order = ['block', 'cluster', 'school'];
        const placeholders = {
            block: 'आधी जिल्हा निवडा',
            cluster: 'आधी ब्लॉक निवडा',
            school: 'आधी क्लस्टर निवडा'
        };
        const index = order.indexOf(level);
        order.slice(index).forEach(function (name) {
            setPlaceholder(selectors[name], placeholders[name]);
        });
        showVacancies([]);
    }

    function showMessage(message, isError) {
        $('#vacancyStatus')
            .toggleClass('text-danger', Boolean(isError))
            .toggleClass('text-muted', !isError)
            .text(message || '');
    }

    function showVacancies(items) {
        const $body = $('#vacantPostsBody').empty();
        if (!items.length) {
            $body.append($('<tr>').append(
                $('<td>', {
                    colspan: 8,
                    class: 'text-center text-muted',
                    text: 'या शाळेसाठी रिक्त पदे उपलब्ध नाहीत.'
                })
            ));
            return;
        }

        items.forEach(function (item, index) {
            const $row = $('<tr>');
            [
                index + 1,
                item.post_name,
                item.post_id,
                item.pay_scale,
                item.appointment_category,
                item.school_name,
                item.udise_code
            ].forEach(function (value) {
                $row.append($('<td>').text(value || '-'));
            });
            const formUrl = new URL(vacancyFormEndpoint, window.location.href);
            formUrl.searchParams.set('vacancy_id', item.id);
            $row.append($('<td>').append(
                $('<a>', {
                    class: 'btn btn-sm btn-primary',
                    href: formUrl.toString(),
                    text: 'अर्ज भरा'
                })
            ));
            $body.append($row);
        });
    }

    function loadOptions(level, payload, $select, placeholder, itemLabel) {
        setPlaceholder($select, 'लोड होत आहे...');
        showMessage('');

        $.ajax({
            url: endpoint,
            type: 'POST',
            dataType: 'json',
            data: Object.assign({level: level}, payload),
            headers: {'X-CSRF-Token': csrfToken}
        }).done(function (response) {
            if (!response.success) {
                setPlaceholder($select, placeholder);
                showMessage(response.message || 'माहिती लोड करता आली नाही.', true);
                return;
            }

            setPlaceholder($select, placeholder);
            response.items.forEach(function (item) {
                $select.append($('<option>', {
                    value: item.id,
                    text: item[itemLabel] || item.name || item.school_name
                }));
            });
            $select.prop('disabled', false);
            if (response.items.length === 0) {
                showMessage('या निवडीसाठी माहिती उपलब्ध नाही.', false);
            }
        }).fail(function (xhr) {
            setPlaceholder($select, placeholder);
            showMessage(
                xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'माहिती लोड करताना त्रुटी आली.',
                true
            );
        });
    }

    selectors.district.on('change', function () {
        resetAfter('block');
        if (this.value) {
            loadOptions('blocks', {district_id: this.value}, selectors.block, 'ब्लॉक निवडा', 'name');
        }
    });

    selectors.block.on('change', function () {
        resetAfter('cluster');
        if (this.value) {
            loadOptions('clusters', {
                district_id: selectors.district.val(),
                block_id: this.value
            }, selectors.cluster, 'क्लस्टर निवडा', 'name');
        }
    });

    selectors.cluster.on('change', function () {
        resetAfter('school');
        if (this.value) {
            loadOptions('schools', {
                district_id: selectors.district.val(),
                block_id: selectors.block.val(),
                cluster_id: this.value
            }, selectors.school, 'शाळा निवडा', 'school_name');
        }
    });

    selectors.school.on('change', function () {
        showVacancies([]);
        if (!this.value) {
            return;
        }
        showMessage('रिक्त पदे लोड होत आहेत...');
        $.ajax({
            url: endpoint,
            type: 'POST',
            dataType: 'json',
            data: {
                level: 'vacancies',
                district_id: selectors.district.val(),
                block_id: selectors.block.val(),
                cluster_id: selectors.cluster.val(),
                school_id: this.value
            },
            headers: {'X-CSRF-Token': csrfToken}
        }).done(function (response) {
            if (!response.success) {
                showMessage(response.message || 'रिक्त पदे लोड करता आली नाहीत.', true);
                return;
            }
            showVacancies(response.items);
            showMessage(response.items.length ? 'उपलब्ध रिक्त पदे.' : 'या शाळेसाठी रिक्त पदे उपलब्ध नाहीत.', false);
        }).fail(function (xhr) {
            showMessage(
                xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'रिक्त पदे लोड करताना त्रुटी आली.',
                true
            );
        });
    });
});
</script>
