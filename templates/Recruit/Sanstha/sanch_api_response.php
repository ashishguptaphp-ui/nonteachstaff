<style>
    .sanch-viewer {
        color: #23304a;
    }

    .sanch-viewer-card,
    .sanch-viewer-stat {
        background: #fff;
        border: 1px solid #e4e9f2;
        border-radius: 14px;
        box-shadow: 0 5px 18px rgba(27, 45, 80, 0.06);
    }

    .sanch-viewer-card {
        padding: 22px;
    }

    .sanch-viewer-hero {
        background: linear-gradient(120deg, #173b74, #386bd1);
        border-radius: 16px;
        color: #fff;
        padding: 26px;
    }

    .sanch-viewer-hero p {
        color: rgba(255, 255, 255, 0.8);
        margin: 0;
    }

    .sanch-viewer-stat {
        height: 100%;
        padding: 18px;
    }

    .sanch-viewer-stat-label {
        color: #65718a;
        font-size: 0.82rem;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .sanch-viewer-stat-value {
        color: #2947a9;
        font-size: 1.5rem;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .sanch-viewer-table-wrap {
        overflow-x: auto;
    }

    .sanch-viewer-table {
        margin: 0;
        min-width: 900px;
    }

    .sanch-viewer-table thead th {
        background: #f5f7fc;
        color: #596781;
        font-size: 0.75rem;
        white-space: nowrap;
    }

    .sanch-viewer-empty {
        border: 1px dashed #cbd4e4;
        border-radius: 12px;
        color: #596781;
        padding: 28px;
        text-align: center;
    }

    .sanch-viewer-json {
        background: #111827;
        border-radius: 10px;
        color: #dbeafe;
        font-size: 0.82rem;
        max-height: 520px;
        overflow: auto;
        padding: 18px;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .sanch-viewer-spinner {
        height: 1rem;
        width: 1rem;
    }
</style>

<main class="container-fluid py-4 sanch-viewer">
    <section class="sanch-viewer-hero mb-4">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="rounded-circle bg-white bg-opacity-10 d-flex align-items-center justify-content-center"
                 style="height: 54px; width: 54px;">
                <i class="fa-solid fa-building-columns fs-4"></i>
            </div>
            <div>
                <h1 class="h4 mb-1">School Sanch API Viewer</h1>
                <p>Choose a school to view its non-teaching sanctioned-post response for 2024-25.</p>
            </div>
        </div>
    </section>

    <form id="sanch-search-form"
          class="sanch-viewer-card mb-4"
          data-api-url="<?= h($this->Url->build([
              'prefix' => 'Recruit',
              'controller' => 'SanchApi',
              'action' => 'fetchNonteachingSanctionedPosts'
          ])) ?>">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-8">
                <label for="school-search" class="form-label fw-semibold">School name</label>
                <input id="school-search"
                       class="form-control"
                       type="search"
                       list="sanch-school-options"
                       placeholder="Type and select a school name"
                       autocomplete="off"
                       required>
                <datalist id="sanch-school-options">
                    <?php foreach ($schools as $school): ?>
                        <option value="<?= h($school->school_name . ' (' . $school->udise_code . ')') ?>"
                                data-school-code="<?= h($school->udise_code) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <input id="school-code" type="hidden" name="school_code">
                <div class="form-text">Only schools registered to your Sanstha are available.</div>
            </div>
            <div class="col-12 col-lg-2">
                <label class="form-label fw-semibold" for="academic-year">Academic year</label>
                <select id="academic-year" class="form-select" name="ac_year">
                    <option value="2024-25" selected>2024-25</option>
                    <option value="2025-26" selected>2025-26</option>
                </select>
            </div>
            <div class="col-12 col-lg-2">
                <button id="sanch-submit" type="submit" class="btn btn-primary w-100">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Get response
                </button>
            </div>
        </div>
    </form>

    <div id="sanch-status" class="alert d-none" role="status" aria-live="polite"></div>
    <section id="sanch-results" class="d-none" aria-live="polite">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h2 id="result-school-name" class="h5 mb-1"></h2>
                <div class="text-secondary small">
                    UDISE: <span id="result-school-code"></span>
                    <span class="mx-1">·</span>
                    Academic year: <span id="result-academic-year"></span>
                </div>
            </div>
            <span class="badge rounded-pill text-bg-success px-3 py-2">
                <i class="fa-solid fa-circle-check me-1"></i> Response received
            </span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6">
                <div class="sanch-viewer-stat">
                    <div class="sanch-viewer-stat-label">Post records</div>
                    <div id="result-post-count" class="sanch-viewer-stat-value">0</div>
                </div>
            </div>
            <div class="col-12 col-sm-6">
                <div class="sanch-viewer-stat">
                    <div class="sanch-viewer-stat-label">Total sanctioned posts</div>
                    <div id="result-sanctioned-total" class="sanch-viewer-stat-value">0</div>
                </div>
            </div>
        </div>

        <div class="sanch-viewer-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 mb-1">Sanctioned post details</h2>
                    <p class="text-secondary small mb-0">Values returned by the Sanch API.</p>
                </div>
            </div>
            <div id="sanch-empty-posts" class="sanch-viewer-empty d-none">
                No post records were included in the API response. Check the original response below.
            </div>
            <div id="sanch-table-wrap" class="sanch-viewer-table-wrap d-none">
                <table class="table table-hover align-middle sanch-viewer-table">
                    <thead>
                        <tr>
                            <th scope="col">Post type</th>
                            <th scope="col">Post ID</th>
                            <th class="text-end" scope="col">Sanctioned</th>
                            <th scope="col">Sanction date</th>
                            <th scope="col">Non-teaching SM date</th>
                            <th scope="col">Highest class</th>
                        </tr>
                    </thead>
                    <tbody id="sanch-post-rows"></tbody>
                </table>
            </div>
        </div>

        <details class="sanch-viewer-card">
            <summary class="fw-semibold">View original API response (JSON)</summary>
            <pre id="sanch-raw-json" class="sanch-viewer-json mt-3 mb-0"></pre>
        </details>
    </section>
</main>

<script>
(() => {
    const form = document.getElementById('sanch-search-form');
    const schoolInput = document.getElementById('school-search');
    const schoolCodeInput = document.getElementById('school-code');
    const submitButton = document.getElementById('sanch-submit');
    const statusBox = document.getElementById('sanch-status');
    const results = document.getElementById('sanch-results');
    const datalistOptions = Array.from(document.querySelectorAll('#sanch-school-options option'));
    const knownRecordKeys = new Set([
        'posttype', 'posttypeid', 'postid', 'postcode', 'sanctionedaided',
        'sanctionedposts', 'sanctionedcount', 'sanctionedpostcount', 'numposts'
    ]);

    function normalizeKey(key) {
        return String(key).toLowerCase().replace(/[^a-z0-9]/g, '');
    }

    function findPostRecords(value, records) {
        if (Array.isArray(value)) {
            value.forEach((item) => findPostRecords(item, records));
            return;
        }

        if (!value || typeof value !== 'object') {
            return;
        }

        const keys = Object.keys(value).map(normalizeKey);
        if (keys.some((key) => knownRecordKeys.has(key))) {
            records.push(value);
            return;
        }

        Object.values(value).forEach((item) => findPostRecords(item, records));
    }

    function field(record, aliases) {
        const normalized = {};
        Object.entries(record).forEach(([key, value]) => {
            normalized[normalizeKey(key)] = value;
        });

        for (const alias of aliases) {
            if (normalized[alias] !== undefined && normalized[alias] !== null && normalized[alias] !== '') {
                return normalized[alias];
            }
        }

        return '-';
    }

    function setStatus(message, type) {
        statusBox.textContent = message;
        statusBox.className = 'alert alert-' + type;
    }

    function renderResponse(payload) {
        const apiResponse = payload.api_response;
        const records = [];
        findPostRecords(apiResponse, records);

        document.getElementById('result-school-name').textContent = payload.school.name;
        document.getElementById('result-school-code').textContent = payload.school.code;
        document.getElementById('result-academic-year').textContent = payload.ac_year;
        document.getElementById('result-post-count').textContent = String(records.length);
        document.getElementById('sanch-raw-json').textContent = JSON.stringify(apiResponse, null, 2);

        const totalSanctioned = records.reduce((total, record) => {
            const count = Number(field(record, [
                'sanctionedaided', 'sanctionedposts', 'sanctionedcount',
                'sanctionedpostcount', 'numposts'
            ]));
            return total + (Number.isFinite(count) ? count : 0);
        }, 0);
        document.getElementById('result-sanctioned-total').textContent = String(totalSanctioned);

        const rows = document.getElementById('sanch-post-rows');
        rows.replaceChildren();
        records.forEach((record) => {
            const row = document.createElement('tr');
            [
                field(record, ['posttype', 'posttypeid']),
                field(record, ['postid', 'postcode']),
                field(record, [
                    'sanctionedaided', 'sanctionedposts', 'sanctionedcount',
                    'sanctionedpostcount', 'numposts'
                ]),
                field(record, ['sanchmanyatadatesec']),
                field(record, ['nonteachingsmdate']),
                field(record, ['highestclass'])
            ].forEach((value, index) => {
                const cell = document.createElement('td');
                cell.textContent = String(value);
                if (index === 2) {
                    cell.className = 'text-end fw-semibold';
                }
                row.appendChild(cell);
            });
            rows.appendChild(row);
        });

        document.getElementById('sanch-table-wrap').classList.toggle('d-none', records.length === 0);
        document.getElementById('sanch-empty-posts').classList.toggle('d-none', records.length !== 0);
        results.classList.remove('d-none');
    }

    schoolInput.addEventListener('input', () => {
        const match = datalistOptions.find((option) => option.value === schoolInput.value);
        schoolCodeInput.value = match ? match.dataset.schoolCode : '';
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!schoolCodeInput.value) {
            setStatus('Choose a school from the suggestions so the correct school can be identified.', 'warning');
            schoolInput.focus();
            return;
        }

        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm sanch-viewer-spinner me-2" role="status" aria-hidden="true"></span>Loading...';
        statusBox.className = 'alert alert-info';
        statusBox.textContent = 'Requesting the latest response from Sanch...';
        results.classList.add('d-none');

        try {
            const response = await fetch(form.dataset.apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrfToken"]').content
                },
                body: JSON.stringify({
                    school_code: schoolCodeInput.value,
                    ac_year: document.getElementById('academic-year').value
                })
            });
            const payload = await response.json();

            if (!response.ok || payload.success !== true) {
                throw new Error(payload.message || 'Unable to load the Sanch API response.');
            }

            renderResponse(payload);
            setStatus('API response loaded successfully.', 'success');
        } catch (error) {
            setStatus(error.message || 'Unable to load the Sanch API response. Please try again.', 'danger');
        } finally {
            submitButton.disabled = false;
            submitButton.innerHTML = '<i class="fa-solid fa-magnifying-glass me-1"></i> Get response';
        }
    });
})();
</script>
