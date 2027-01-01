<script>
    
 $(document).ready(function() {


     $(document).on('click', '.returnApplication-open-transfer', function () {
            const caseId = $(this).data('id');    
           $(document).trigger('returnApplication:openSlider', [caseId]);
        });

        // Close slider
        $(document).on('click', '.returnApplication-close-slider', function () {
            $(document).trigger('returnApplication:closeSlider');
        });

        // Custom event handlers for Slider 2
        var return_app_id = 0 ;
        $(document).on('returnApplication:openSlider', function (e, caseId) {
            return_app_id = caseId ;
            loadReturnAdvertDetails(caseId);
            $('#returnApplicationSlider').addClass('open').attr('aria-hidden', 'false');
        });

        $(document).on('returnApplication:closeSlider', function () {
            $('#returnApplicationSlider').removeClass('open').attr('aria-hidden', 'true');
        });


         loadReturnAdvertDetails = function(caseId){

            $("#returnHtmlForm").html('<div class="dots-loader"><img src="https://edustaff.maharashtra.gov.in/images/logo.png" alt="Maha Logo" class="me-2"> Loading</div>');
            $.ajax({
                url: '<?php echo $this->Url->build(["controller" => "GeneralUtilities", "action" => "returnAdvertForm"]); ?>/'+caseId,
                type: 'GET',
                headers: {
                    'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content') 
                },
                    success: function (response) {
                      if(response.success){
                        //if(response.data.id>0){
                            ng2g = response.data;
                            $("#returnHtmlForm").html(response.html);
                           
                        //}                       
                    }
                    
                },
                error: function () {
                    $("#returnHtmlForm").html('<option>Error loading data</option>');
                }
            });
        }
        
 });//doument ready last

         function submitReturnAdvertisement() {
        const form = document.getElementById('returnApplicationForm');
        if (!form) {
            alert('Return form is not available.');
            return;
        }

        const remark = $.trim($('#overall_remark').val() || '');
        if (remark === '') {
            $('#overall_remark').focus();
            alert('Please enter the correction remarks.');
            return;
        }

        const selectedFields = [];
        const selectedCheckboxes = form.querySelectorAll(
            'input[name="return_fields[]"]:checked'
        );
        for (const checkbox of selectedCheckboxes) {
            const row = checkbox.closest('tr');
            const fieldRemark = row
                ? row.querySelector('.return-advertisement-remark')
                : null;
            const reason = fieldRemark ? $.trim(fieldRemark.value) : '';
            if (reason === '') {
                if (fieldRemark) {
                    fieldRemark.focus();
                }
                alert('Please enter a correction remark for each selected field.');
                return;
            }

            selectedFields.push({
                key: checkbox.value,
                remark: reason
            });
        }

        if (selectedFields.length === 0) {
            alert('Please select at least one field to return for correction.');
            return;
        }

        const postId = form.querySelector('[name="application_id"]').value;
        const button = form.querySelector('button[onclick="submitReturnAdvertisement()"]');
        $.ajax({
            url: '<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'Division', 'action' => 'advertisementReturnPrepare']); ?>',
            type: 'POST',
            data: {
                post_id: postId,
                remark: remark,
                fields: JSON.stringify(selectedFields)
            },
            headers: {
                'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content')
            },
            beforeSend: function () {
                if (button) {
                    button.disabled = true;
                }
            },
            success: function (response) {
                if (!response.success || !response.url) {
                    alert(response.message || 'Unable to generate the correction return PDF.');
                    return;
                }

                window.pendingReturnPostId = response.post_id;
                window.pendingReturnReason = remark;
                window.pendingReturnPdfBase64 = '';
                window.pendingReturnSignedPdfData = '';

                $('#advertReturnPdfFrame').attr('src', response.url);
                $('#advertReturnSignStatus').text('Loading correction return PDF...');
                $('#advertReturnSignBtn').prop('disabled', true);
                $('#advertReturnFinalizeBtn').prop('disabled', true);
                $('#advertReturnSignedDownload').addClass('d-none').attr('href', '#');

                const modalElement = document.getElementById('advertReturnSignerModal');
                if (!modalElement) {
                    alert('The advertisement return signing dialog is not available.');
                    return;
                }
                if (modalElement.parentElement !== document.body) {
                    document.body.appendChild(modalElement);
                }
                bootstrap.Modal.getOrCreateInstance(modalElement).show();

                pdfUrlToBase64(response.url).then(function (pdfBase64) {
                    window.pendingReturnPdfBase64 = pdfBase64;
                    $('#advertReturnSignStatus').text('Review the PDF, then sign it with your DSC.');
                    $('#advertReturnSignBtn').prop('disabled', false);
                }).catch(function (error) {
                    console.error('Unable to load correction PDF for signing:', error);
                    $('#advertReturnSignStatus').text(
                        'Unable to load the PDF for signing. Close this window and retry.'
                    );
                });
            },
            error: function (xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Unable to generate the correction return PDF.';
                alert(message);
            },
            complete: function () {
                if (button) {
                    button.disabled = false;
                }
            }
        });
    }


   

</script>