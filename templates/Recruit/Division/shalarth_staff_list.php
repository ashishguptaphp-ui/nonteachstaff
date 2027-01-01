<?php echo $this->element('recruit/division/style_css_division') ?>

<h5 style="margin:0px;padding:10px; color: #1a237e; border-bottom: 2px solid #1a237e;">
       
        🔜👨‍💼 कर्मचारी निवड आणि रुजू प्रक्रिया
      
</h5>
<!-- Bootstrap + Bootstrap Icons -->
<div style="background: #fff; padding:10px;">      
    
        

        <table id="staffTable" class="table table-bordered table-striped table-hover align-middle">
            <thead class="table-light">
            <tr>
                <th>#</th>
                 <!--<th>Aid Type</th> -->
                <th>Post</th> 
                 <!--<th>Staff Name</th>  --> 
                <th style="width: 20%;">School/Udise Code</th>
                <th style="width: 20%;">Sansthas/Code</th>
                <th>Candidate name</th>
                <th>District name</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>  
                <?php if (count($ng2g) === 0): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No records found.</td>
                    </tr>
                <?php else: ?>                       
                <?php 
                $idx =1;
                //dd($staffs);
                
                foreach ($ng2g as $post): 

                   
                    $approvedLogdydDocument = $approvedLogdydDocuments[$post->soa_id] ?? null;
                    $approvedLogdydUrl = null;
                    if (!empty($approvedLogdydDocument)) {
                        $approvedLogdydUrl = preg_match('/^https?:\/\//i', $approvedLogdydDocument)
                            ? $approvedLogdydDocument
                            : $this->Url->build('/' . ltrim($approvedLogdydDocument, '/'));
                    }

                    $rejectLogdydDocument = $rejectLogdydDocuments[$post->soa_id] ?? null;
                    $rejectLogdydUrl = null;
                    if (!empty($rejectLogdydDocument)) {
                        $rejectLogdydUrl = preg_match('/^https?:\/\//i', $rejectLogdydDocument)
                            ? $rejectLogdydDocument
                            : $this->Url->build('/' . ltrim($rejectLogdydDocument, '/'));
                    }

                    $returnLogdydDocument = $returnLogdydDocuments[$post->soa_id] ?? null;
                    $returnLogdydUrl = null;
                    if (!empty($returnLogdydDocument)) {
                        $returnLogdydUrl = preg_match('/^https?:\/\//i', $returnLogdydDocument)
                            ? $returnLogdydDocument
                            : $this->Url->build('/' . ltrim($returnLogdydDocument, '/'));
                    }

                    if($post->post_type == 1){
                        continue;
                    }
                   
                ?>
                <tr>
                    <td><?= h($idx++) ?></td>
                   
                    <td>
                        <?= h($post->post_name) ?> 
                    </td>
                                     
                   <td>
                      
                        <?= h($post->school_name) ?>
                    	<br>                      
                        <?= h($post->udise_code) ?>
                    </td>
                     <td>
                      
                        <?= h($post->institution_name) ?>
                        	<br>
                        	 <?= h($post->institution_code) ?>
                    </td>
                    	<td><?= h($post->candidate_name) ?></td>
                    <td>
                    <?= h($post->district_name) ?></td>
                    	<td> <?= h($post->status) ?>
                    </td>

                    <td id="actionBtns_<?= h($post->id) ?>" data-status="<?= h($post->status) ?>">
                        <?php
                            if($post->is_onboarding_submitted == 1) {
                               
                                                          
                                                               
                            echo "<a href='#' style='text-decoration:none;' class='startApplication-open-onboarding' data-staffObject='". json_encode($post, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)."' data-mode='1'  data-id='".$post->id."'>
                                <i class='fa-solid fa-address-card'></i>  अर्ज पहा
                            </a><br/>";


                        if($approvedLogdydUrl!=null){
                            echo "<a href='" . h($approvedLogdydUrl) . "' style='text-decoration:none;' class='approved-order-pdf' data-pdf-title='आदेश'>
                                    <i class='fa-solid fa-reorder'></i>  DYD आदेश
                                </a><br/>";  
                        }

                      if($rejectLogdydUrl!=null){
                            echo "<a href='" . h($rejectLogdydUrl) . "' style='text-decoration:none;' class='approved-order-pdf' data-pdf-title='नामंजूर आदेश'>
                                    <i class='fa-solid fa-reorder'></i>  DYD नामंजूर आदेश
                                </a><br/>";  
                        }
                      if($returnLogdydUrl!=null){
                            echo "<a href='" . h($returnLogdydUrl) . "' style='text-decoration:none;' class='approved-order-pdf' data-pdf-title='परत आदेश'>
                                    <i class='fa-solid fa-reorder'></i>  DYD परत आदेश
                                </a><br/>";  
                        }
                        


                            echo "<a href='#' style='text-decoration:none;' class='startApplicationHistory-open-view' data-staffObject='". json_encode($post, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)."' data-mode='1'  data-id='".$post->id."'>
                                <i class='fa-solid fa-comments'></i>  टिप्पणी
                            </a><br/>";
                           if($post->status === 'Forwarded_dyd_deis' || $post->status === 'Forwarded_dyd_dei') {

                            echo "<a href='#' style='text-decoration:none;color:green;'  class='approvedApplication-open-transfer' data-staffObject='". json_encode($post, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)."' data-mode='1'  data-id='".$post->id."'>
                                <i class='fa-solid fa-arrow-trend-up'></i>   मंजूर करा
                            </a><br/>";
                              echo "<a href='#' style='text-decoration:none;color:red;' class='rejectApplication-open-transfer' data-staffObject='". json_encode($post, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)."' data-mode='1'  data-id='".$post->id."'>
                                <i class='fa-solid fa-arrow-trend-down'></i>   नामंजूर करा
                            </a><br/>";

                             echo "<a href='#' style='text-decoration:none;color:#c98813;' class='returnApplication-open-transfer' data-staffObject='". json_encode($post, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ."' data-id='".$post->id."' data-seq='".$idx."'>
                                    <i class='fa-solid fa-arrow-trend-down'></i>  त्रुटी पुरतेनासाठी परत पाठवा (दुरुस्तीसाठी)
                                </a>";

                           }
                            if($post->status == 'approved_dyd'){ 
                                echo "<a href='javascript:void(0);'
                                    style='text-decoration:none;'
                                    class='infoApplication-open-transfer'
                                    data-staffObject='" . htmlspecialchars(
                                        json_encode($post, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) . "'
                                    data-mode='1'
                                    data-id='" . $post->soa_id . "'>

                                    <i class='fa-solid fa-arrow-trend-down'></i>
                                    शालार्थला माहिती पाठवा
                                </a><br/>";
                                
                              
                            }
                                

                             }else{
                                 echo "";
                            }                         
                        
                        ?>
                       
                         
                    </td>
                </tr>
                <?php endforeach; ?>
                 <?php endif; ?>
            </tbody>
        </table>
       
</div>




<!-- Slide Panel -->
<div id="startApplicationSlider" class="slide-panel" aria-hidden="true" style="border:3px solid #537895;">
     <!-- Header -->
    <div class="slide-header d-flex justify-content-between align-items-center">
        <div style="width:100%;">
            <h5 class="mb-0"><i class="fas fa-arrow-trend-up me-1"></i> Staff Onboarding </h5>
            <!--<small class="text-muted">Case ID: <span id="caseId"></span></small>-->
            
           
        </div>
        <button class="btn btn-sm btn-outline-danger startApplication-close-slider">X</button>
    </div>

    <!-- Body -->
    <div class="slide-body">
        <div class="form-container">
            <div id="saStep1">
                <form id="saFormStep1" enctype="multipart/form-data">
                    <input type="hidden" id="sa_basic_data">
                    <!--
                        <button type="submit" class="btn btn-lg btn-primary w-100">Submit</button>
                
                    </form><form>-->
                    <input type="hidden" value="" name="staffId" id="staffId">
                    <div class="section">
                        <div class="section-title">👤 <span id="empNameDetails"></span></div>
                        <input type="hidden" id="appointmentDate" name="appointmentDate" class="form-control">
                        <div class="row mb-2">
                            <div class="col-md-3">
                                <label for="institutionCode" class="form-label marathi-label">संस्था कोड <span class="english-label">(Institution Code)</span> &rarr; <span class="txtval"><?= h($user["username"]) ?></span></label>                            
                            </div>
                            <div class="col-md-6">                            
                                <label for="institutionName" class="form-label marathi-label">संस्थेचे नाव <span class="english-label">(Institution Name)</span> &rarr; <span class="txtval"><?= h($sanstha["name"]) ?></span></label> 
                            </div>
                             <div class="col-md-3">                            
                                <?php if($sanstha["minority_sanstha"]==2 || $sanstha["minority_sanstha"] == 3): ?>
                                    <span class="badge rounded-pill bg-success">Minority Sanstha (<?php echo h($sanstha["sanstha_minority_name"]); ?>)</span>
                                 <?php else: ?>    
                                    <span class="badge rounded-pill bg-warning text-dark">Non-Minority Sanstha</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-3">
                            <label for="udiseNumber" class="form-label marathi-label">UDISE क्रमांक 
                                <span class="english-label">(UDISE Code)</span> &rarr; <span class="txtval" id="udiseNumber">  
                                    </span></label> 
                        </div>
                    
                        <div class="col-md-9">
                            <label for="schoolName" class="form-label marathi-label">शाळेचे नाव 
                                <span class="english-label">(School Name)</span> &rarr; <span class="txtval" id="schoolName"></span></label> 
                        </div>                  
                        
                       
                    </div>
                                        
                   
                    <!-- 1.4 अध्यापन विषय -->
                    <div class="row mb-3">
                         <div class="col-md-3">
                            <label for="candidateName " class="form-label english-label required-field">Candidate Name </label>
                            <input type="text"
                                class="form-control"
                                id="candidateName"
                                name="candidateName"
                                required>
                        </div>
                        <div class="col-md-3">
                            <label for="panNumber" class="form-label marathi-label required-field">पॅन क्रमांक <span class="english-label">(PAN)</span></label>
                            <input type="text"
                                class="form-control"
                                id="panNumber"
                                name="panNumber"
                                pattern="^[A-Za-z]{5}[0-9]{4}[A-Za-z]$"
                                maxlength="10"
                                style="text-transform:uppercase"
                                required>
                        </div>
                            <!-- 1.9 आधार क्रमांक -->
                            <div class="col-md-3">
                            <label for="aadharNumber" class="form-label marathi-label required-field">आधार क्रमांक <span class="english-label">(Aadhar)</span></label>
                            <input type="text"
                                class="form-control"
                                id="aadharNumber"
                                name="aadharNumber"
                                pattern="^[0-9]{12}$"
                                maxlength="12"
                                inputmode="numeric"
                                oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                                required>
                            
                        </div>
                      
                    </div>
                    
                          
                    <!-- Additional Details Row -->
                    <div class="row mb-3" id="casteCategoryBox">
                        <div class="col-md-4">
                            <label for="originalCategory" class="form-label marathi-label required-field">मूळ आरक्षण प्रवर्ग <span class="english-label">(Original)</span></label>
                            <select class="form-select" id="originalCategory" name="originalCategory" required>                            
                                <option value="">-- Select Original Category --</option>
                                <?php 
                                    foreach($casteCategories as $cc){
                                        echo '<option value="'.$cc->code.'">'.$cc->category_name.'</option>';
                                    }
                                ?>
                            </select> 
                        </div>
                        <div class="col-md-4">
                            <label for="appointmentCategory" class="form-label marathi-label required-field">नियुक्तीचा आरक्षण प्रवर्ग <span class="english-label">(Appointment)</span></label>
                            <select class="form-select" id="appointmentCategory" name="appointmentCategory" required>                   
                                <option value="">-- Select Appointment Category --</option>
                                <?php 
                                    foreach($casteCategories as $cc){
                                        echo '<option value="'.$cc->code.'">'.$cc->category_name.'</option>';
                                    }
                                ?>
                            </select> 
                        </div>
                        <div class="col-md-4">
                            <label for="appointmentCategory" class="form-label marathi-label required-field">समांतर आरक्षण प्रवर्ग <span class="english-label">(Horizontal)</span></label>
                            <select class="form-select" id="horizontalCategory" name="horizontalCategory" required>                   
                                <option value="">-- Select Horizontal Category --</option>
                                <?php 
                                    foreach($horizontalCategories as $hc){
                                        echo '<option value="'.$hc->id.'">'.$hc->name.'</option>';
                                    }
                                ?>
                            </select> 
                        </div>
                        
                    </div>



                    <div class="pdf-field">
                        <h3 class="section-title">शैक्षणिक व व्यावसायिक अर्हता. <small style="font-size:10px;">संबंधित शिक्षकाची शैक्षणिक व व्यावसायिक अर्हता प्रमाणपत्रे • शासन निर्णय दिनांक 25.02.2019 नुसार.</small></h3>
                        <div class="row">
                            <div class="col-md-3 ">
                                <label for="sscFile" class="form-label marathi-label required-field">
                                     माध्यमिक <span class="english-label">(SSC)</span>
                                </label>
                                <input type="file" id="sscFile" name="sscFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>    
                            <div class="col-md-3">
                                <label for="hscFile" class="form-label marathi-label required-field">
                                    उच्च माध्यमिक <span class="english-label">(HSC)</span>
                                </label>
                                <input type="file" id="hscFile" name="hscFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>                     
                            <div class="col-md-3">
                                <label for="graduateFile" class="form-label marathi-label">
                                    पदवी <span class="english-label">(Graduate Degree)</span>
                                </label>
                                <input type="file" id="graduateFile" name="graduateFile" class="form-control" accept=".pdf">                      
                            </div>
                                <div class="col-md-3">
                                <label for="postGraduateFile" class="form-label marathi-label">
                                    पदव्युत्तर पदवी  <span class="english-label">(Post Graduate Degree)</span>
                                </label>
                                <input type="file" id="postGraduateFile" name="postGraduateFile" class="form-control" accept=".pdf">                      
                            </div>     
                                
                        </div>
                        <hr/>                        
                    </div>   


                    <div class="pdf-field">
                        <h3 class="section-title">Advertisment Details.</h3>
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advApprovelFile" class="form-label english-label required-field">
                                     Advertisement Approval Letter 
                                </label>                                
                            </div>    
                            <div class="col-md-3">
                                <input type="file" id="advApprovelFile" name="advApprovelFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>      
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-3 mt-2">
                                <label for="advertisementFile" class="form-label english-label required-field">
                                   Advertisement
                                </label>                                    
                            </div>     
                            <div class="col-md-3">
                                <input type="file" id="advertisementFile" name="advertisementFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>   
                        </div>
                        <hr/>                        
                    </div> 

                    <div class="pdf-field">
                        <h3 class="section-title">Selection Procedure</h3>
                        <div class="row mt-2">
                            <div class="col-md-2 mt-2">
                                <label for="signatureFile" class="form-label english-label required-field">
                                     Candidate Signature List 
                                </label>                                
                            </div>    
                            <div class="col-md-3">
                                <input type="file" id="signatureFile" name="signatureFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>      
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-2 mt-2">
                                <label for="markingFile" class="form-label english-label required-field">
                                  Candidate Marking
                                </label>                                    
                            </div>     
                            <div class="col-md-3">
                                <input type="file" id="markingFile" name="markingFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>   
                        </div>
                          <div class="row mt-3">
                            <div class="col-md-2 mt-2">
                                <label for="resolutionFile" class="form-label english-label required-field">
                                  Sanstha Resolution
                                </label>                                    
                            </div>     
                            <div class="col-md-3">
                                <input type="file" id="resolutionFile" name="resolutionFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>   
                        </div>

                          <div class="row mt-3">
                            <div class="col-md-2 mt-2">
                                <label for="orderFile" class="form-label english-label required-field">
                                  Order
                                </label>                                    
                            </div>     
                            <div class="col-md-3">
                                <input type="file" id="orderFile" name="orderFile" class="form-control file-upload-check" accept=".pdf" required>      
                            </div>   
                        </div>

                        <hr/>                        
                    </div> 

                    <div class="pdf-field">
                        <h3 class="section-title">Roster</h3>

                        <div class="card">
                        <label class="checkbox-label">
                        <label class="checkbox-label">
                            Is this school has single vacancy?  &rarr;
                            </label>
                            <label class="checkbox-label">
                            <input type="radio" id="courtRosterYes"  name="courtRoster" value="1" onchange="hideDiv('courtRosterDiv')"> होय 
                            </label><label class="checkbox-label">
                            <input type="radio" id="courtRosterNo"  name="courtRoster" value="2" onchange="showDiv('courtRosterDiv')">  नाही
                            </label>
                        
                        </label>
                        
                        <div id="courtRosterDiv" class="transfer-section">                        
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <input type="file" id="courtRosterFile" name="courtRosterFile" class="form-control file-upload-check" accept=".pdf">
                                </div>
                            </div>                    
                        </div>
                    </div>

                    </div>    
                    
                    <div class="card">
                        <label class="checkbox-label">
                        <label class="checkbox-label">
                            या प्रकरणासंदर्भात कोणताही न्यायालयीन आदेश निर्गमित झाला आहे का?  &rarr;
                            </label>
                            <label class="checkbox-label">
                            <input type="radio" id="courtOrderYes"  name="courtOrder" value="1" onchange="showDiv('courtOrderDiv')"> होय 
                            </label><label class="checkbox-label">
                            <input type="radio" id="courtOrderNo"  name="courtOrder" value="2" onchange="hideDiv('courtOrderDiv')">  नाही
                            </label>
                        
                        </label>
                        
                        <div id="courtOrderDiv" class="transfer-section">                        
                            <div class="row mb-3">     
                                <div class="col-md-3">                            
                                        <input type="text" placeholder="याचिका क्रमांक" class="form-control" id="courtOrderPetitionNumber" name="courtOrderPetitionNumber">
                               </div>  
                                <div class="col-md-3">                                    
                                        <input type="date" placeholder="दिनांक" class="form-control" id="courtOrderDate" name="courtOrderDate">
                                </div>                
                                <div class="col-md-6">
                                    <input type="file" id="courtOrderFile" name="courtOrderFile" class="form-control file-upload-check" accept=".pdf">
                                </div>
                            </div>                    
                        </div>
                    </div>
                        
                    
                    <!-- Submit Button -->
                    <div class="form-section">
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="declaration" required>
                            <label class="form-check-label marathi-label" for="declaration">&nbsp;&nbsp;
                                मी खात्रीपूर्वक सांगतो/सांगते की, वरील सर्व माहिती खरी आहे व सर्व कागदपत्रे खरी आहेत. कोणतीही चुकीची माहिती दिल्यास, माझ्यावर योग्य कायदेशीर कारवाई केली जाऊ शकते याची मला पूर्ण कल्पना / जाणीव आहे.
                            </label>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="d-flex justify-content-between mt-4">
                        <!--<button type="button" class="btn btn-outline-secondary" id="saveDraftBtn">
                            <i class="bi bi-save"></i> ड्राफ्ट सेव्ह करा
                        </button>-->
                        <button type="submit" class="btn btn-submit" id="saSubmitBtn_step6">
                            <i class="bi bi-send-check"></i> अर्ज सबमिट करा
                        </button>
                                                

                    </div>
                </form>
            </div>  
                    
              
            
        </div>

    </div>

    <!-- Footer -->
    <div class="slide-footer text-end">
         <div class="row" id="sa_footerBox">
            <div id="sa_footerMsgBox"></div>
            <div class="col-md-12" style="text-align: right;">
                <button class="btn btn-danger btn-sm startApplication-close-slider">Close</button>
            </div>
            
        </div>
    </div>

</div>


<!-- Slide Panel -->
<div id="startApplicationonBoardingSlider" class="slide-panel" aria-hidden="true" style="border:3px solid #537895;">
     <!-- Header -->
    <div class="slide-header d-flex justify-content-between align-items-center">
        <div style="width:100%;">
            <h5 class="mb-0"><i class="fas fa-arrow-trend-up me-1"></i> Staff Onboarding View </h5>
            <!--<small class="text-muted">Case ID: <span id="caseId"></span></small>-->
            
           
        </div>
        <button class="btn btn-sm btn-outline-danger startApplicationonBoarding-close-slider">X</button>
    </div>

    <!-- Body -->
    <div class="slide-body">
        <div class="form-container">
            <div id="saStep1">
                <form id="saFormStep1" enctype="multipart/form-data">
                    <input type="hidden" id="sa_basic_data">
                   
                    <input type="hidden" value="" name="staffId" id="staffId">
                  
                   
                               
                  
                   
                    <div id="htmldiv_onboard"></div>  
                                           

                    <div class="card">
                        <label class="checkbox-label">
                        <label class="checkbox-label">
                            या प्रकरणासंदर्भात कोणताही न्यायालयीन आदेश निर्गमित झाला आहे का?  &rarr;
                            </label>
                            <div id="orderCourtRoster_onboard">
                                       
                                    </div>
                        
                        </label>
                        
                        <div id="orderCourtRosterDiv_onbord" class="">                        
                            <div class="row mb-3">     
                                <div class="col-md-3">                            
                                        <input type="text" placeholder="याचिका क्रमांक" class="form-control" id="courtOrderPetitionNumber_onboard" name="courtOrderPetitionNumber" readonly>
                               </div>  
                                <div class="col-md-3">                                    
                                        <input type="date" placeholder="दिनांक" class="form-control" id="courtOrderDate_onboard" name="courtOrderDate" readonly>
                                </div>                
                                <div class="col-md-6">
                                    <div id="courtOrder_onboard_file">
                                        <a>कागदपत्र पहा</a>
                                    </div>
                                </div>
                            </div>                    
                        </div>
                    </div>


                </form>
            </div>  
                    
              
            
        </div>

    </div>

    <!-- Footer -->
    <div class="slide-footer text-end">
         <div class="row" id="sa_footerBox">
            <div id="sa_footerMsgBox"></div>
            <div class="col-md-12" style="text-align: right;">
                <button class="btn btn-danger btn-sm startApplicationonBoarding-close-slider">Close</button>
            </div>
            
        </div>
    </div>

</div>


<!-- Slide Panel for Correction Form -->
<div id="correctionApplicationSlider" class="slide-panel" aria-hidden="true" style="border:3px solid #537895;">
     <!-- Header -->
    <div class="slide-header d-flex justify-content-between align-items-center">
        <div style="width:100%;">
            <h5 class="mb-0"><i class="fas fa-arrow-trend-up me-1"></i> Non-Grant → Aided Transfer <div class="text-muted" style="float:right;color:#fff !important;font-size:12px;margin-right:50px;">Staff Name: <span id="empName"></span></div></h5>
            <!--<small class="text-muted">Case ID: <span id="caseId"></span></small>-->
            
           
        </div>
        <button class="btn btn-sm btn-outline-danger correctionApplication-close-slider">X</button>
    </div>

    <!-- Body -->
    <div class="slide-body">
        <div class="form-container">
           
            
               
               
                    <!--
                        <button type="submit" class="btn btn-lg btn-primary w-100">Submit</button>
                
                    </form><form>-->
                    <input type="hidden" value="" name="staffId" id="staffId">
                    <div class="section">
                        <div class="section-title">👤 <span id="empNameDetails"></span></div>
                        <input type="hidden" id="appointmentDate" name="appointmentDate" class="form-control">
                        <div class="row mb-2">
                            <div class="col-md-3">
                                <label for="institutionCode" class="form-label marathi-label">संस्था कोड <span class="english-label">(Institution Code)</span> &rarr; <span class="txtval"><?= h($user["username"]) ?></span></label>                            
                            </div>
                            <div class="col-md-9">                            
                                <label for="institutionName" class="form-label marathi-label">संस्थेचे नाव <span class="english-label">(Institution Name)</span> &rarr; <span class="txtval"></span></label> 
                            </div>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-3">
                            <label for="udiseNumber" class="form-label marathi-label">UDISE क्रमांक 
                                <span class="english-label">(UDISE Code)</span> &rarr; <span class="txtval" id="udiseNumber">  
                                    </span></label> 
                        </div>
                    
                        <div class="col-md-9">
                            <label for="schoolName" class="form-label marathi-label">शाळेचे नाव 
                                <span class="english-label">(School Name)</span> &rarr; <span class="txtval" id="schoolName"></span></label> 
                        </div>                  
                        
                        <!-- 1.1 शाळेचे ठिकाण -->
                        <div class="col-md-12">
                            <label for="schoolLocation" class="form-label marathi-label">शाळेचे ठिकाण <span class="english-label">(School Location)</span> &rarr; <span class="txtval" id="schoolLocation"></span></label> 
                        </div>
                    </div>



                    <form id="correctionForm" enctype="multipart/form-data"></form>
                    
                
                    
                   
                    
                        
                    
                    
              
          
                    
              
           
        </div>

    </div>

    <!-- Footer -->
    <div class="slide-footer text-end">
         <div class="row" id="sa_footerBox">
            <div id="sa_footerMsgBox"></div>
            <div class="col-md-12" style="text-align: right;">
                <button class="btn btn-danger btn-sm correctionApplication-close-slider">Close</button>
            </div>
            
        </div>
    </div>

</div>





<!-- Slide Panel -->
<div id="forwardApplicationSlider"
     class="slide-panel"
     aria-hidden="true"
     style="border:3px solid #537895;">

    <!-- Header -->
    <div class="slide-header d-flex justify-content-between align-items-center">
        <div style="width:100%;">
            <h5 class="mb-0">
                <i class="fas fa-arrow-trend-up me-1"></i>
                कर्मचारी निवड
            </h5>
        </div>

        <button style="font-size:27px;"
                class="btn btn-sm btn-outline-danger forwardApplication-close-slider">
            X
        </button>
    </div>

    <!-- Body -->
    <div class="slide-body">

        <div class="container-fluid">

            <!-- Application Information -->
            <div class="card shadow-sm border-0 mb-1">
              

                <div class="card-body">

                    <div class="row g-1">
                        <div class="col-md-9">
                            <div class="form-control bg-light">
                                संस्थेचे नाव &rarr; <b id="app_sanstha_name"></b>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-control bg-light">
                                अर्ज क्रमांक:- <b>MAHAEDU/STAff/TRF/<span id='app_year'></span>/<span id='app_id'></span></b>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="form-control bg-light">
                                कर्मचाऱ्यांचे नाव &rarr; <b id="app_staff_name"></b>
                            </div>
                        </div>      

                        <div class="col-md-3">
                            <div class="form-control bg-light">
                                अर्ज दिनांक:- <b id="app_date"></b>
                            </div>
                        </div>
                        
                        

                    </div>


                    

                </div>
            </div>

            <!-- Approval Section -->
            <div class="card shadow-sm border-0">

                <div class="card-header bg-success text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-check-circle me-2"></i>
                        पुढे करा
                    </h6>
                </div>

                <div class="card-body">

                    <form id="forwardForm" enctype="multipart/form-data">

                       
                        <!-- Remark -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                शेरा / Remark
                            </label>

                            <textarea class="form-control"
                                      name="app_remark"
                                      id="app_remark"
                                      rows="5"
                                      placeholder="कृपया शेरा नमूद करा..."
                                      required></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fas fa-check-circle me-1"></i>
                            पुढे करा
                        </button>
                    </form>

                </div>
            </div>

        </div>

    </div>

    <!-- Footer -->
    <div class="slide-footer text-end">

        <button class="btn btn-secondary btn-sm forwardApplication-close-slider">
            Close
        </button>

    </div>

</div>



<?php echo $this->element('recruit/division/approved_pdf_model') ?>

<?php echo $this->element('recruit/division/reject_model_shalarth') ?>

<?php echo $this->element('recruit/division/return_model_shalarth') ?>

<?php echo $this->element('recruit/division/approved_shalarth') ?>

<?php echo $this->element('recruit/division/comment') ?>

<?php echo $this->element('recruit/division/reject_shalarth') ?>

<?php echo $this->element('recruit/division/return_shalarth') ?>

<?php echo $this->element('recruit/division/script_file_division') ?>

