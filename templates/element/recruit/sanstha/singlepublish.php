<!-- Slide Panel -->
<div id="startApplicationSinglePublishedSlider" class="slide-panel" aria-hidden="true" style="border:3px solid #537895;">
     <!-- Header -->
    <div class="slide-header d-flex justify-content-between align-items-center">
        <div style="width:100%;">
            <h5 class="mb-0"><i class="fas fa-arrow-trend-up me-1"></i> नवीन जाहिरात मंजुरी अर्ज </h5>
           
        </div>
        <button class="btn btn-sm btn-outline-danger startApplicationSinglePublished-close-slider">X</button>
    </div>

    <!-- Body -->
    <div class="slide-body">
        <div class="form-container">
            <div id="spStep1">
                <form id="spFormStep1" enctype="multipart/form-data">
                    <input type="hidden" id="sp_basic_data">
                    <div style="background: #fff; padding:10px;">       
        

                    <table id="spublishTable" class="table table-bordered table-striped table-hover align-middle">
                        <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>शाळेचे नाव</th> 
                            <th>UDISE Code</th> 
                            <th>पदाचे नाव</th>
                            <th>कारवाई</th>
                        </tr>
                        </thead>
                        <tbody>                        
                            <?php
                            $idx = 1;
                            foreach ($vacanciesBySchoolLevel as $schoolLevel => $levelVacancies):
                            ?>
                            <tr class="table-secondary">
                                <th colspan="5"><?= h($schoolLevelLabels[$schoolLevel]) ?></th>
                            </tr>
                            <?php if (empty($levelVacancies)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No record found.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($levelVacancies as $vacant): ?>
                            <tr>
                                <td><?= h($idx) ?>.</td>
                                <td><?= h($vacant->school_name) ?></td>
                                <td><?= h($vacant->udise_code) ?></td>                                    
                                <td><?= h($vacant->post_name) ?></td> 
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary view-vacancy-details"
                                        data-vacancy-id="<?= h($vacant->id) ?>"
                                        data-school-level="<?= h($schoolLevel) ?>"
                                        data-school-name="<?= h($vacant->school_name) ?>"
                                        data-udise-code="<?= h($vacant->udise_code) ?>"
                                        data-post-name="<?= h($vacant->post_name) ?>"
                                        data-highest-class="<?= h($vacant->highest_class) ?>"
                                        >
                                        <i class="bi bi-eye"></i> View
                                    </button>                                  
                            </tr>
                            <?php $idx++; endforeach; ?>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                
                    </div>    
                                    
                    <!-- Submit Button -->
                    <div class="d-flex justify-content-between mt-4">
                        <!--<button type="button" class="btn btn-outline-secondary" id="savePublishBtn">
                            <i class="bi bi-save"></i> ड्राफ्ट सेव्ह करा
                        </button>-->
                        <!-- <button type="submit" class="btn btn-submit" id="spSubmitBtn_step1">
                            <i class="bi bi-send-check"></i> Next
                        </button> -->
                                                

                    </div>
                </form>
            </div>  
            

             <div id="spStep2" class="d-none">
                <form id="spFormStep2" enctype="multipart/form-data">
                    <input type="hidden" id="sp_basic_data">
                    <div style="background: #fff; padding:10px;">  
                        <table id="publishTable2" class="table table-bordered table-striped table-hover align-middle">
                            <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>शाळेचे नाव</th> 
                                <th>UDISE Code</th> 
                                <th>पदाचे नाव</th>
                                <th>श्रेणी</th>
                            
                            </tr>
                            </thead>
                              <tbody id="spSelectedVacancyList">
                            </tbody>

                        </table>                
                     </div>

                    <!-- Remark -->

                    <div class="pdf-field mt-2">
                        <h3 class="section-title">जाहिरात मान्यता जोडा.</h3>
                        <div class="row mt-1" >   
                               <div class="col-md-3 mt-2">
                                <label for="advApprovelFile" class="form-label marathi-label required-field">
                                     जाहिरात मंजूरी पत्र 
                                </label>                                
                            </div>    
                            <div class="col-md-3">
                               <input type="file" id="advApprovelFile" name="advApprovelFile" class="form-control file-upload-check" accept=".pdf" required>
                            </div>                      
                                     
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-3 mt-2">
                                <label for="advertisementFile" class="form-label marathi-label required-field">
                                   जाहिरात
                                </label>                                    
                            </div>     
                            <div class="col-md-3">
                                <input type="file" id="advertisementFile" name="advertisementFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>   
                        </div>
                        <hr/>                        
                    </div> 


                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                शेरा / Remark
                            </label>

                            <textarea class="form-control"
                                      name="sp_remark"
                                      id="sp_remark"
                                      rows="5"
                                      placeholder="कृपया शेरा नमूद करा..."
                                      required></textarea>
                        </div>


                       <!-- Submit Button -->
                    <div class="form-section">
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="sp_publish_declaration" required>
                            <label class="form-check-label marathi-label" for="sp_publish_declaration">&nbsp;&nbsp;
                                मी खात्रीपूर्वक सांगतो/सांगते की, वरील सर्व माहिती खरी आहे व सर्व कागदपत्रे खरी आहेत. कोणतीही चुकीची माहिती दिल्यास, माझ्यावर योग्य कायदेशीर कारवाई केली जाऊ शकते याची मला पूर्ण कल्पना / जाणीव आहे.
                            </label>
                        </div>

                        <div class="d-flex flex-column align-items-end">
                        <p id="fullNamep" class="mb-0"></p>
                        <p id="mobilenumberp" class="mb-0"></p>
                        </div>

                    </div>


                    <!-- Submit Button -->
                    <div class="d-flex justify-content-between mt-4">
                         <button type="button"
                                    id="spCategoryBackBtn"
                                    class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>
                                Back
                            </button>
                         <button type="submit" class="btn btn-submit" id="spSubmitBtn_step6">
                            <i class="bi bi-send-check"></i> अर्ज सबमिट करा
                        </button>
                                                

                    </div>
                </form>
            </div>

        </div>
    </div>


    <!-- Footer -->
    <div class="slide-footer text-end">
         <div class="row" id="sp_footerBox">
            <div id="sp_footerMsgBox"></div>
            <div class="col-md-12" style="text-align: right;">
                <button class="btn btn-danger btn-sm startApplicationSinglePublished-close-slider">Close</button>
            </div>
            
        </div>
    </div>

</div>