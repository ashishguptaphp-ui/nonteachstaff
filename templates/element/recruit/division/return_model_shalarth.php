
<div class="modal fade" id="staffReturnSignerModal" tabindex="-1" aria-labelledby="staffReturnSignerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 92vw;">
        <div class="modal-content" style="height: 90vh;">
            <div class="modal-header">
                <h5 class="modal-title" id="staffReturnSignerModalLabel"> त्रुटी पुरतेनासाठी परत पाठवा (दुरुस्तीसाठी) व डिजिटल स्वाक्षरी करा</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 flex-grow-1">
                <iframe id="staffReturnPdfFrame" title="Staff onboarding rejection PDF" src="about:blank" style="width: 100%; height: 100%; border: 0;"></iframe>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <div>
                    <span id="staffReturnSignStatus" class="small" aria-live="polite"></span>
                    <a id="staffReturnSignedDownload" class="btn btn-sm btn-outline-primary ms-2 d-none" href="#" download="signed-staff-Return.pdf">Signed PDF डाउनलोड करा</a>
                </div>
                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="staffReturnSignBtn" class="btn btn-warning btn-sm" disabled>Sign with DSC</button>
                    <button type="button" id="staffReturnFinalizeBtn" class="btn btn-danger btn-sm" disabled>Submit Signed Return</button>
                </div>
            </div>
        </div>
    </div>
</div>