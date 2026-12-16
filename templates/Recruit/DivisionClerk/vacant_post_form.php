<style>
    .vacancy-form-page {
        max-width: 1280px;
        margin: 0 auto;
    }

    .vacancy-form-page .vacancy-form-card {
        border: 0;
        border-radius: 16px;
        overflow: hidden;
    }

    .vacancy-form-page .vacancy-form-header {
        background: linear-gradient(120deg, #155e9b, #2878b8);
        padding: 1.1rem 1.5rem;
    }

    .vacancy-form-page .vacancy-summary {
        background: #f5f9ff;
        border: 1px solid #dce8f5 !important;
        border-radius: 12px;
    }

    .vacancy-form-page .vacancy-summary-label {
        color: #64748b;
        display: block;
        font-size: 0.8rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .vacancy-form-page .vacancy-summary-value {
        color: #174a76;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .vacancy-form-page .form-section-heading {
        background: #f8fafc;
        border-left: 4px solid #2878b8;
        border-radius: 4px;
        color: #1e3a5f;
        font-weight: 700;
        margin: 0 0 0.25rem;
        padding: 0.7rem 0.9rem;
        scroll-margin-top: 1rem;
    }

    .vacancy-form-page .form-label {
        color: #334155;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .vacancy-form-page .form-control,
    .vacancy-form-page .form-select {
        min-height: 44px;
    }

    .vacancy-form-page input[type="file"].form-control {
        height: auto;
        min-height: 44px;
        padding: 0.45rem;
    }

    .vacancy-form-page .form-check-group {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        height: 100%;
        padding: 1rem;
    }

    .vacancy-form-page .form-check-inline {
        align-items: center;
        display: inline-flex;
        gap: 0.4rem;
        margin: 0 1rem 0 0;
    }

    .vacancy-form-page .form-check-input[type="radio"] {
        border-radius: 50%;
        flex: 0 0 1rem;
        height: 1rem;
        margin: 0;
        padding: 0;
        width: 1rem;
    }

    .vacancy-form-page .form-check-label {
        display: inline-block;
        margin: 0;
    }

    .vacancy-form-page .form-navigation {
        display: flex;
        flex-wrap: nowrap;
        gap: 0.5rem;
        overflow-x: auto;
        padding-bottom: 0.5rem;
    }

    .vacancy-form-page .form-navigation a {
        flex: 0 0 auto;
    }

    .vacancy-form-page .conditional-details {
        transition: opacity 0.2s ease;
    }

    @media (max-width: 576px) {
        .vacancy-form-page {
            padding-left: 0.5rem;
            padding-right: 0.5rem;
        }

        .vacancy-form-page .card-body {
            padding: 1rem;
        }

        .vacancy-form-page .vacancy-form-header {
            align-items: flex-start !important;
            flex-direction: column;
            gap: 0.5rem;
            padding: 1rem;
        }
    }
</style>

<div class="container-fluid py-4 vacancy-form-page">
    <div class="card shadow-sm vacancy-form-card">
        <div class="card-header vacancy-form-header text-white d-flex justify-content-between align-items-center">
            <h1 class="h5 mb-0"><?= h($vacancy->post_name) ?></h1>
            <span class="badge bg-light text-primary">रिक्त पद अर्ज</span>
        </div>
        <div class="card-body">
            <div class="vacancy-summary p-3 mb-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <span class="vacancy-summary-label">शाळेचे नाव (School Name)</span>
                        <div class="vacancy-summary-value"><?= h($vacancy->school_name) ?></div>
                    </div>
                    <div class="col-md-6">
                        <span class="vacancy-summary-label">UDISE क्रमांक (UDISE Code)</span>
                        <div class="vacancy-summary-value"><?= h($vacancy->udise_code) ?></div>
                    </div>
                    <div class="col-md-4">
                        <span class="vacancy-summary-label">पदाचे नाव</span>
                        <div class="vacancy-summary-value"><?= h($vacancy->post_name) ?></div>
                    </div>
                    <div class="col-md-4">
                        <span class="vacancy-summary-label">पद क्रमांक</span>
                        <div class="vacancy-summary-value"><?= h($vacancy->post_id) ?></div>
                    </div>
                    <div class="col-md-4">
                        <span class="vacancy-summary-label">वेतनश्रेणी</span>
                        <div class="vacancy-summary-value"><?= h($vacancy->pay_scale) ?></div>
                    </div>
                </div>
            </div>

            <div class="alert alert-info" role="status">
                आवश्यक माहिती व कागदपत्रे भरून अर्ज सबमिट करा. अर्ज जतन झाल्यावर हे पद रिक्त पदांच्या यादीतून वगळले जाईल.
            </div>

            <nav class="form-navigation mb-3" aria-label="फॉर्म विभाग">
                <a class="btn btn-sm btn-outline-primary" href="#candidate-section">उमेदवार</a>
                <a class="btn btn-sm btn-outline-primary" href="#nominee-section">नामनिर्देशित व्यक्ती</a>
                <a class="btn btn-sm btn-outline-primary" href="#reservation-section">आरक्षण</a>
                <a class="btn btn-sm btn-outline-primary" href="#qualification-section">शैक्षणिक अर्हता</a>
                <a class="btn btn-sm btn-outline-primary" href="#advertisement-section">जाहिरात</a>
                <a class="btn btn-sm btn-outline-primary" href="#selection-section">निवड प्रक्रिया</a>
                <a class="btn btn-sm btn-outline-primary" href="#legal-section">कायदेशीर माहिती</a>
            </nav>

            <form
                id="vacantPostCandidateForm"
                action="<?= h($this->Url->build([
                    'prefix' => 'Recruit',
                    'controller' => 'DivisionClerk',
                    'action' => 'saveVacantPostApplication',
                ])) ?>"
                method="post"
                enctype="multipart/form-data"
            >
                <input type="hidden" name="vacancy_id" value="<?= h($vacancy->id) ?>">
                <input type="hidden" id="appointmentDate" name="appointmentDate">
                <div class="row g-3">
                    <div class="col-12">
                        <h2 class="h6 form-section-heading">शाळेची माहिती</h2>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="headmastername">मुख्याध्यापक <span class="text-danger">*</span></label>
                        <input class="form-control" id="headmastername" name="headmastername" maxlength="100" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="heademail">ई-मेल <span class="text-danger">*</span></label>
                        <input class="form-control" type="email" id="heademail" name="heademail" maxlength="150" placeholder="example@gmail.com" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="headmobilenumber">मोबाईल क्रमांक <span class="text-danger">*</span></label>
                        <input class="form-control" type="tel" id="headmobilenumber" name="headmobilenumber" pattern="[6-9][0-9]{9}" maxlength="10" minlength="10" inputmode="numeric" placeholder="10 अंकी मोबाईल क्रमांक" required>
                    </div>

                    <div class="col-12 mt-4">
                        <h2 id="candidate-section" class="h6 form-section-heading">उमेदवाराची माहिती</h2>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="candidate_firstname">उमेदवाराचे पहिले नाव <span class="text-danger">*</span></label>
                        <input class="form-control" id="candidate_firstname" name="candidate_firstname" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="candidate_middlename">उमेदवाराचे वडिलांचे नाव <span class="text-danger">*</span></label>
                        <input class="form-control" id="candidate_middlename" name="candidate_middlename" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="candidate_lastname">उमेदवाराचे आडनाव <span class="text-danger">*</span></label>
                        <input class="form-control" id="candidate_lastname" name="candidate_lastname" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="gender">लिंग <span class="text-danger">*</span></label>
                        <select class="form-select" id="gender" name="gender" required>
                            <option value="">लिंग निवडा</option>
                            <option value="male">पुरुष</option>
                            <option value="female">महिला</option>
                            <option value="third_gender">तृतीयपंथी</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="dob_date">जन्मतारीख <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="dob_date" name="dob_date" max="<?= h(date('Y-m-d', strtotime('-1 day'))) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="matrimonial_status">अविवाहित / विवाहित <span class="text-danger">*</span></label>
                        <select class="form-select" id="matrimonial_status" name="matrimonial_status" required>
                            <option value="">स्थिती निवडा</option>
                            <option value="Single">अविवाहित</option>
                            <option value="Married">विवाहित</option>
                            <option value="Divorced">घटस्फोटित</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="candidateemail">ई-मेल <span class="text-danger">*</span></label>
                        <input class="form-control" type="email" id="candidateemail" name="candidateemail" maxlength="150" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="candidatemobile">मोबाईल क्रमांक <span class="text-danger">*</span></label>
                        <input class="form-control" type="tel" id="candidatemobile" name="candidatemobile" pattern="[6-9][0-9]{9}" maxlength="10" minlength="10" inputmode="numeric" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="panNumber">पॅन क्रमांक (PAN) <span class="text-danger">*</span></label>
                        <input class="form-control text-uppercase" id="panNumber" name="panNumber" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]" maxlength="10" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="aadharNumber">आधार क्रमांक (Aadhaar) <span class="text-danger">*</span></label>
                        <input class="form-control" type="text" id="aadharNumber" name="aadharNumber" pattern="[0-9]{12}" maxlength="12" inputmode="numeric" required>
                    </div>

                    <div class="col-12 mt-4">
                        <h2 id="nominee-section" class="h6 form-section-heading">नामनिर्देशित व्यक्ती</h2>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="nominee_name_1">पूर्ण नाव <span class="text-danger">*</span></label>
                        <input class="form-control" id="nominee_name_1" name="nominee_name_1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="nominee_dob_1">जन्मतारीख <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="nominee_dob_1" name="nominee_dob_1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="nominee_address_1">संपूर्ण पत्ता <span class="text-danger">*</span></label>
                        <input class="form-control" id="nominee_address_1" name="nominee_address_1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="relationship_1">उमेदवाराशी नाते <span class="text-danger">*</span></label>
                        <input class="form-control" id="relationship_1" name="relationship_1" required>
                    </div>

                    <div class="col-12 mt-4">
                        <h2 id="reservation-section" class="h6 form-section-heading">आरक्षण व वेतनश्रेणी</h2>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="originalCategory">मूळ आरक्षण प्रवर्ग <span class="text-danger">*</span></label>
                        <select class="form-select" id="originalCategory" name="originalCategory" required>
                            <option value="">प्रवर्ग निवडा</option>
                            <?php foreach ($casteCategories as $category): ?>
                                <option value="<?= h($category->code) ?>"><?= h($category->category_name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="horizontalCategory">समांतर आरक्षण प्रवर्ग <span class="text-danger">*</span></label>
                        <select class="form-select" id="horizontalCategory" name="horizontalCategory" required>
                            <option value="">प्रवर्ग निवडा</option>
                            <?php foreach ($horizontalCategories as $category): ?>
                                <option value="<?= h($category->id) ?>"><?= h($category->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="horizontalcertificateFile">समांतर प्रवर्ग प्रमाणपत्र (लागू असल्यास)</label>
                        <input class="form-control" type="file" id="horizontalcertificateFile" name="horizontalcertificateFile" accept=".pdf">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="appointmentCategory">नियुक्तीचा आरक्षण प्रवर्ग <span class="text-danger">*</span></label>
                        <select class="form-select" id="appointmentCategory" name="appointmentCategory" required>
                            <option value="">प्रवर्ग निवडा</option>
                            <?php foreach ($casteCategories as $category): ?>
                                <option value="<?= h($category->code) ?>"><?= h($category->category_name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="pay_scale">वेतनश्रेणी (Pay Scale)</label>
                        <input class="form-control" id="pay_scale" name="pay_scale" value="<?= h($vacancy->pay_scale) ?>" readonly>
                    </div>

                    <div class="col-12 mt-4">
                        <h2 id="qualification-section" class="h6 form-section-heading">शैक्षणिक व व्यावसायिक अर्हता</h2>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="sscFile">माध्यमिक (SSC) प्रमाणपत्र <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="sscFile" name="sscFile" accept=".pdf" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="hscFile">उच्च माध्यमिक (HSC) प्रमाणपत्र <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="hscFile" name="hscFile" accept=".pdf" required>
                    </div>
                    <div class="col-md-3" id="casteCertificateDiv">
                        <label class="form-label" for="casteCertificate">जात प्रमाणपत्र <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="casteCertificate" name="casteCertificate" accept=".pdf" required>
                    </div>
                    <div class="col-md-3" id="casteValidityDiv">
                        <label class="form-label" for="casteValidity">वैध जात प्रमाणपत्र <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="casteValidity" name="casteValidity" accept=".pdf" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="degree">पदवी</label>
                        <select class="form-select mb-2" id="degree" name="degree">
                            <option value="">पदवी निवडा</option>
                            <option value="BA">B.A. - कला शाखा</option>
                            <option value="BSc">B.Sc. - विज्ञान शाखा</option>
                            <option value="BCom">B.Com. - वाणिज्य शाखा</option>
                            <option value="BEd">B.Ed. - शिक्षणशास्त्र</option>
                            <option value="BE">B.E. - अभियांत्रिकी</option>
                            <option value="BTech">B.Tech. - तंत्रज्ञान</option>
                            <option value="BCA">B.C.A. - संगणक अनुप्रयोग</option>
                            <option value="BBA">B.B.A. - व्यवसाय प्रशासन</option>
                            <option value="LLB">LL.B. - विधी</option>
                            <option value="Other">इतर</option>
                        </select>
                        <input class="form-control" type="file" id="graduateFile" name="graduateFile" accept=".pdf">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="post_graduate_degree">पदव्युत्तर पदवी</label>
                        <select class="form-select mb-2" id="post_graduate_degree" name="post_graduate_degree">
                            <option value="">पदव्युत्तर पदवी निवडा</option>
                            <option value="MA">M.A. - कला शाखा</option>
                            <option value="MSc">M.Sc. - विज्ञान शाखा</option>
                            <option value="MCom">M.Com. - वाणिज्य शाखा</option>
                            <option value="MBA">M.B.A. - व्यवसाय प्रशासन</option>
                            <option value="MCA">M.C.A. - संगणक अनुप्रयोग</option>
                            <option value="MTech">M.Tech. - तंत्रज्ञान</option>
                            <option value="ME">M.E. - अभियांत्रिकी</option>
                            <option value="MEd">M.Ed. - शिक्षणशास्त्र</option>
                            <option value="MSW">M.S.W. - समाजकार्य</option>
                            <option value="LLM">LL.M. - विधी</option>
                            <option value="MPharm">M.Pharm. - औषधनिर्माणशास्त्र</option>
                            <option value="MPed">M.P.Ed. - शारीरिक शिक्षण</option>
                            <option value="MMS">M.M.S. - व्यवस्थापन अभ्यास</option>
                            <option value="MCS">M.C.S. - संगणकशास्त्र</option>
                            <option value="MScIT">M.Sc. IT - माहिती तंत्रज्ञान</option>
                            <option value="Other">इतर</option>
                        </select>
                        <input class="form-control" type="file" id="postGraduateFile" name="postGraduateFile" accept=".pdf">
                    </div>

                    <div class="col-12 mt-4">
                        <h2 id="advertisement-section" class="h6 form-section-heading">जाहिरात व मंजुरी कागदपत्रे</h2>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="advertisementFile">जाहिरात <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="advertisementFile" name="advertisementFile" accept=".pdf" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="approvalLetterFile">जाहिरात मंजुरी पत्र <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="approvalLetterFile" name="approvalLetterFile" accept=".pdf" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="governmentFile">शासन / संस्थापक वाढीव पद अनुज्ञेय आदेश</label>
                        <input class="form-control" type="file" id="governmentFile" name="governmentFile" accept=".pdf">
                    </div>

                    <div class="col-12 mt-4">
                        <h2 id="selection-section" class="h6 form-section-heading">निवड प्रक्रिया व नियुक्ती आदेश</h2>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="signatureFile">उमेदवारांच्या स्वाक्षरीची यादी <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="signatureFile" name="signatureFile" accept=".pdf" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="markingFile">उमेदवार गुणांकन <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="markingFile" name="markingFile" accept=".pdf" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="resolutionFile">संस्थेचा ठराव <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="resolutionFile" name="resolutionFile" accept=".pdf" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sansthaDate">संस्थेची तारीख <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="sansthaDate" name="sansthaDate" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sansthaNo">संस्थेचा क्रमांक</label>
                        <input class="form-control" id="sansthaNo" name="sansthaNo">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="orderFile">नियुक्ती आदेश <span class="text-danger">*</span></label>
                        <input class="form-control" type="file" id="orderFile" name="orderFile" accept=".pdf" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="aadeshDate">आदेश तारीख <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="aadeshDate" name="aadeshDate" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="aadeshNo">आदेश क्रमांक</label>
                        <input class="form-control" id="aadeshNo" name="aadeshNo">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="appointmentOrderDate">नियुक्तीची तारीख <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="appointmentOrderDate" name="appointmentOrderDate" required>
                    </div>

                    <div class="col-12 mt-4">
                        <h2 id="legal-section" class="h6 form-section-heading">रोस्टर व न्यायालयीन आदेश</h2>
                    </div>
                    <div class="col-md-6">
                        <fieldset class="form-check-group">
                            <legend class="fs-6 fw-semibold">या संस्थेमध्ये एकच शिक्षकेतर पद आहे का?</legend>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" id="courtRosterYes" name="courtRoster" value="1" aria-controls="courtRosterDetails">
                                <label class="form-check-label" for="courtRosterYes">होय</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" id="courtRosterNo" name="courtRoster" value="2" aria-controls="courtRosterDetails">
                                <label class="form-check-label" for="courtRosterNo">नाही</label>
                            </div>
                        </fieldset>
                    </div>
                    <div class="col-md-6">
                        <fieldset class="form-check-group">
                            <legend class="fs-6 fw-semibold">या प्रकरणासंदर्भात न्यायालयीन आदेश आहे का?</legend>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" id="courtOrderYes" name="courtOrder" value="1" aria-controls="courtOrderDetails">
                                <label class="form-check-label" for="courtOrderYes">होय</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" id="courtOrderNo" name="courtOrder" value="2" aria-controls="courtOrderDetails">
                                <label class="form-check-label" for="courtOrderNo">नाही</label>
                            </div>
                        </fieldset>
                    </div>
                    <div id="courtRosterDetails" class="col-12 conditional-details d-none" aria-hidden="true">
                        <label class="form-label" for="courtRosterFile">रोस्टर प्रमाणपत्र</label>
                        <input class="form-control" type="file" id="courtRosterFile" name="courtRosterFile" accept=".pdf">
                    </div>
                    <div id="courtOrderDetails" class="row g-3 conditional-details d-none" aria-hidden="true">
                        <div class="col-md-4">
                            <label class="form-label" for="courtOrderPetitionNumber">याचिका क्रमांक</label>
                            <input class="form-control" id="courtOrderPetitionNumber" name="courtOrderPetitionNumber">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="courtOrderDate">न्यायालयीन आदेश तारीख</label>
                            <input class="form-control" type="date" id="courtOrderDate" name="courtOrderDate">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="courtOrderFile">न्यायालयीन आदेश प्रत</label>
                            <input class="form-control" type="file" id="courtOrderFile" name="courtOrderFile" accept=".pdf">
                        </div>
                    </div>

                    <div class="col-12 mt-4">
                        <div class="form-check">
                            <input class="form-check-input me-2" type="checkbox" id="declaration" name="declaration" value="1" required>
                            <label class="form-check-label fw-bold" for="declaration">
                                मी खात्रीपूर्वक सांगतो/सांगते की, वरील सर्व माहिती खरी आहे व सर्व कागदपत्रे खरी आहेत.
                            </label>
                        </div>
                    </div>
                    <div class="col-12 mt-3">
                        <div id="applicationSaveStatus" class="d-none mb-3" role="status" aria-live="polite"></div>
                        <button class="btn btn-primary px-4" type="submit" id="saveVacantPostApplication">
                            अर्ज सबमिट करा
                        </button>
                    </div>
                </div>
            </form>

            <script>
                (function () {
                    const categorySelect = document.getElementById('originalCategory');
                    const casteDocuments = [
                        document.getElementById('casteCertificateDiv'),
                        document.getElementById('casteValidityDiv')
                    ];

                    function updateCasteDocuments() {
                        const isGeneralCategory = categorySelect.value === '1';
                        casteDocuments.forEach(function (container) {
                            container.classList.toggle('d-none', isGeneralCategory);
                            container.querySelector('input').required = !isGeneralCategory;
                        });
                    }

                    function configureConditionalDetails(fieldName, detailsId) {
                        const details = document.getElementById(detailsId);
                        const radios = document.querySelectorAll('input[name="' + fieldName + '"]');

                        function updateDetails() {
                            const selected = document.querySelector('input[name="' + fieldName + '"]:checked');
                            const isVisible = selected && selected.value === '1';
                            details.classList.toggle('d-none', !isVisible);
                            details.setAttribute('aria-hidden', isVisible ? 'false' : 'true');
                        }

                        radios.forEach(function (radio) {
                            radio.addEventListener('change', updateDetails);
                        });
                        updateDetails();
                    }

                    categorySelect.addEventListener('change', updateCasteDocuments);
                    updateCasteDocuments();
                    configureConditionalDetails('courtRoster', 'courtRosterDetails');
                    configureConditionalDetails('courtOrder', 'courtOrderDetails');

                    $('#vacantPostCandidateForm').on('submit', function (event) {
                        event.preventDefault();
                        const $form = $(this);
                        const $button = $('#saveVacantPostApplication');
                        const $status = $('#applicationSaveStatus');

                        $status.removeClass('alert-success alert-danger').addClass('d-none').text('');
                        $button.prop('disabled', true);

                        $.ajax({
                            url: $form.attr('action'),
                            type: 'POST',
                            data: new FormData(this),
                            processData: false,
                            contentType: false,
                            dataType: 'json',
                            headers: {
                                'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content')
                            }
                        }).done(function (response) {
                            if (!response.success) {
                                $status.removeClass('d-none').addClass('alert alert-danger').text(
                                    response.message || 'अर्ज जतन करता आला नाही.'
                                );
                                $button.prop('disabled', false);
                                return;
                            }

                            $status.removeClass('d-none').addClass('alert alert-success').text(response.message);
                            window.location.assign(
                                <?= json_encode($this->Url->build([
                                    'prefix' => 'Recruit',
                                    'controller' => 'DivisionClerk',
                                    'action' => 'staffSeniorityList',
                                ])) ?>
                            );
                        }).fail(function (xhr) {
                            const message = xhr.responseJSON && xhr.responseJSON.message
                                ? xhr.responseJSON.message
                                : 'अर्ज जतन करताना त्रुटी आली.';
                            $status.removeClass('d-none').addClass('alert alert-danger').text(message);
                            $button.prop('disabled', false);
                        });
                    });
                })();
            </script>

            <div class="d-flex justify-content-end mt-4">
                <?= $this->Html->link(
                    'रिक्त पदांकडे परत जा',
                    ['prefix' => 'Recruit', 'controller' => 'DivisionClerk', 'action' => 'vacantPosts'],
                    ['class' => 'btn btn-outline-secondary']
                ) ?>
            </div>
        </div>
    </div>
</div>
