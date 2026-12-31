
<div class="modal fade" id="staffRejectSignerModal" tabindex="-1" aria-labelledby="staffRejectSignerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 92vw;">
        <div class="modal-content" style="height: 90vh;">
            <div class="modal-header">
                <h5 class="modal-title" id="staffRejectSignerModalLabel">नकार आदेश तपासा व डिजिटल स्वाक्षरी करा</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 flex-grow-1">
                <iframe id="staffRejectPdfFrame" title="Staff onboarding rejection PDF" src="about:blank" style="width: 100%; height: 100%; border: 0;"></iframe>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <div>
                    <span id="staffRejectSignStatus" class="small" aria-live="polite"></span>
                    <a id="staffRejectSignedDownload" class="btn btn-sm btn-outline-primary ms-2 d-none" href="#" download="signed-staff-rejection.pdf">Signed PDF डाउनलोड करा</a>
                </div>
                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="staffRejectSignBtn" class="btn btn-warning btn-sm" disabled>Sign with DSC</button>
                    <button type="button" id="staffRejectFinalizeBtn" class="btn btn-danger btn-sm" disabled>Submit Signed Rejection</button>
                </div>
            </div>
        </div>
    </div>
</div>