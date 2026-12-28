<style>
    /* Overlay Styling */
    .sync-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.9);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    }

    /* Centered Box */
    .sync-box {
    text-align: center;
    background: #f9fafc;
    padding: 40px 60px;
    border-radius: 16px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    animation: fadeIn 0.5s ease-in-out;
    }

    /* Spinner */
    .spinner {
    border: 6px solid #e0e0e0;
    border-top: 6px solid #007bff;
    border-radius: 50%;
    width: 70px;
    height: 70px;
    margin: 0 auto 20px auto;
    animation: spin 1.2s linear infinite;
    }

    /* Text */
    .sync-message {
    font-size: 1.1rem;
    color: #333;
    font-weight: 500;
    }

    /* Animations */
    @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
    }

    @keyframes fadeIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
    }
    #syncMessage {
      font-size: 1.2rem;
      font-weight: 500;
      background: #fff;
      padding: 20px 40px;
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
      border-left: 4px solid #1565c0;
      min-width: 420px;
      text-align: center;
    }

    #okButton {
      
      background-color: #28a745;
      border: none;
      color: white;
      padding: 10px 25px;
      border-radius: 6px;
      font-size: 1rem;
      cursor: pointer;
      margin-top: 15px;
      transition: background 0.3s;
    }

    #okButton:hover {
      background-color: #218838;
    }
    table tbody tr td{
        font-size: 14px;
        font-family: Roboto EMOJI;
    }

    @media (prefers-color-scheme: dark) {
        #saSelectedVacancyList .vacancy-category option:disabled {
            color: #adb5bd;
            background-color: #343a40;
        }
    }

    [data-bs-theme="dark"] #saSelectedVacancyList .vacancy-category option:disabled {
        color: #adb5bd;
        background-color: #343a40;
    }
</style>
    

<style>
    /* Slide Panel */
    .slide-panel {
        position: fixed;
        top: 0;
        right: -100%;
        width: 100%;
        height: 100%;
        background: #ffffff;
        box-shadow: -2px 0 10px rgba(0,0,0,0.15);
        transition: right 0.3s ease-in-out;
        z-index: 1050;
        display: flex;
        flex-direction: column;
    }
    /* Slide Panel */
    .slide-panel1 {
        position: fixed;
        top: 10%;
        right: -100%;
        width: 30%;
        height: 90%;
        background: #ffffff;
        box-shadow: -2px 0 10px rgba(0,0,0,0.15);
        transition: right 0.3s ease-in-out;
        z-index: 1050;
        display: flex;
        flex-direction: column;
    }

    .slide-panel.open {
        right: 0;
    }

    /* Mobile */
    @media (max-width: 768px) {
        .slide-panel .slide-panel1{
            width: 100%;
            right: -100%;
        }
    }

    .slide-header,
    .slide-footer {
        padding: 12px 16px;
        border-bottom: 1px solid #dee2e6;
        background: #1c8a8b;
        color:#fff;
    }

    .slide-footer {
        border-top: 1px solid #dee2e6;
        margin-top: auto;
    }

    .slide-body {
        padding: 3px;
        overflow-y: auto;
    }
</style>

<style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
        }
        
        body {
            font-family: 'Segoe UI', 'Nirmala UI', sans-serif;
           
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 15px 0;
            border-radius: 0 0 10px 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 10px;
            margin-bottom: 30px;
        }
        
        .section-title {
            color: var(--primary-color);
            border-bottom: 1px solid var(--secondary-color);
            padding-bottom: 3px;
            margin-bottom: 3px;
            font-weight: 600;
            font-size:18px;
        }
        
        .form-label {
            font-weight: 600;
            color: #444;
            margin-bottom: 8px;
        }
        
        .marathi-label {
            color: #2c3e50;
            font-weight: 600;
        }
        
        .english-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            font-style: italic;
        }
        
        .required-field::after {
            content: " *";
            color: var(--accent-color);
        }
        
        .file-upload-area {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 5px;
            text-decoration:none;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            background-color: #f9f9f9;
        }
        
        .file-upload-area:hover {
            border-color: var(--secondary-color);
            background-color: #f0f7ff;
        }
        
        .file-upload-area.dragover {
            border-color: var(--secondary-color);
            background-color: #e8f4fc;
        }
        
        .file-list {
            margin-top: 15px;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            background-color: #f1f8ff;
            border-radius: 5px;
            margin-bottom: 8px;
            border-left: 4px solid var(--secondary-color);
        }
        
        .file-icon {
            color: var(--secondary-color);
            margin-right: 10px;
        }
        
        .btn-submit {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 12px 30px;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .progress-section {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 300px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
       
        
        .pdf-field {
            background:#fff;
            padding:10px 0px;;
            margin-bottom: 0px;
            border-bottom: 1px solid #333;
        }
        
        .form-section {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #6d6868;
        }
        
        @media (max-width: 768px) {
            .form-container {
                padding: 10px;
            }
            
            .progress-section {
                position: static;
                width: 100%;
                margin-top: 20px;
            }
        }
        .txtval{
            color: #004884;
            padding-left: 10px;
        }
</style>



<style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
        }
        
        body {
            font-family: 'Segoe UI', 'Nirmala UI', sans-serif;
           
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 15px 0;
            border-radius: 0 0 10px 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 10px;
            margin-bottom: 30px;
        }
        
        .section-title {
            color: var(--primary-color);
            border-bottom: 1px solid var(--secondary-color);
            padding-bottom: 3px;
            margin-bottom: 3px;
            font-weight: 600;
            font-size:18px;
        }
        
        .form-label {
            font-weight: 600;
            color: #444;
            margin-bottom: 8px;
        }
        
        .marathi-label {
            color: #2c3e50;
            font-weight: 600;
        }
        
        .english-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            font-style: italic;
        }
        
        .required-field::after {
            content: " *";
            color: var(--accent-color);
        }
        
        .file-upload-area {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 5px;
            text-decoration:none;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            background-color: #f9f9f9;
        }
        
        .file-upload-area:hover {
            border-color: var(--secondary-color);
            background-color: #f0f7ff;
        }
        
        .file-upload-area.dragover {
            border-color: var(--secondary-color);
            background-color: #e8f4fc;
        }
        
        .file-list {
            margin-top: 15px;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            background-color: #f1f8ff;
            border-radius: 5px;
            margin-bottom: 8px;
            border-left: 4px solid var(--secondary-color);
        }
        
        .file-icon {
            color: var(--secondary-color);
            margin-right: 10px;
        }
        
        .btn-submit {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 12px 30px;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .progress-section {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 300px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
       
        
        .pdf-field {
            background:#fff;
            padding:10px 0px;;
            margin-bottom: 0px;
            border-bottom: 1px solid #333;
        }
        
        .form-section {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #6d6868;
        }
        
        @media (max-width: 768px) {
            .form-container {
                padding: 10px;
            }
            
            .progress-section {
                position: static;
                width: 100%;
                margin-top: 20px;
            }
        }
        .txtval{
            color: #004884;
            padding-left: 10px;
        }
        .section {
                margin-top: 0px;
        

            .section-title {
                font-size: 16px;
                font-weight: 700;
                color: #0b5ed7;
                margin-bottom: 14px;
                border-left: 4px solid #0b5ed7;
                padding-left: 10px;
            }

            .grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
                gap: 16px;
            }

            .field {
                background: #f9fafb;
                border-radius: 12px;
                padding: 14px 16px;
            }

            .label {
                font-size: 13px;
                color: #6b7280;
                margin-bottom: 4px;
            }

            .value {
                font-size: 15px;
                font-weight: 600;
                color: #111827;
            }

            .highlight {
                background: #eef2ff;
                border-left: 5px solid #6366f1;
            }
        }

        .card {
        background: #ffffff;
        border-left: 6px solid #2b6cb0;
        padding: 10px;
        
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        margin-bottom: 20px;
    }

    .checkbox-label {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 17px;
        font-weight: 600;
        cursor: pointer;
    }

    input[type="checkbox"] {
        width: 20px;
        height: 20px;
        accent-color: #2b6cb0;
        cursor: pointer;
    }

    .transfer-section {
        display: none;
        margin-top: 0px;
        padding: 10px;
        border: 1px dashed #cbd5e0;
        border-radius: 8px;
        background: #f8fafc;
    }

    .transfer-section h4 {
        margin: 0 0 3px;
        color: #2b6cb0;
    }

    .field {
        margin-bottom: 3px;
    }

    .field label {
        font-weight: 600;
        display: block;
        margin-bottom: 4px;
    }

    .field input select {
        width: 100%;
        padding: 8px 10px;
        border: 1px solid #cbd5e0;
        border-radius: 6px;
    }
    #approvedOrderPdfModal {
    z-index: 10002 !important;
}
</style>

    <style>
        .hidden { display: none; }
        .form-group { margin: 10px 0; }
    </style>


<div class="d-flex justify-content-between align-items-center"
     style="padding: 5px 10px; border-bottom: 2px solid #1a237e;">

    <!-- Left Side -->
    <h5 style="margin:0; color:#1a237e;">
        🔜👨‍💼 जाहिरातींची यादी
    </h5>

      <!-- Right Side Buttons -->
    <div class="d-flex gap-2">

     <button  class="btn btn-primary btn-sm action-ud startApplication-open-already-published"
                    data-staffObject='<?php echo json_encode($staff, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>'
                    data-id='NGG-2025-001'
                    data-mode='2' app-step='1'>
                जाहिरात प्रसिद्ध केली आहे <!--/ जाहिरात आवश्यक नाही -->
            </button>
    <button  class="btn btn-primary btn-sm action-ud startApplication-open-transfer"
                    data-staffObject='<?php echo json_encode($staff, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>' 
                    data-id='NGG-2025-001'
                    data-mode='2' app-step='1'>
        नवीन जाहिरात मंजुरी अर्ज
    </button>

    </div>

 </div> 



<!-- Bootstrap + Bootstrap Icons -->
<div style="background: #fff; padding:10px;height: 560px !important;overflow-y: auto;">      
    
        

        <table id="staffTable" class="table table-bordered table-striped table-hover align-middle">
            <thead class="table-light">
            <tr>
                <th>अनु. क्र.</th>
                <th>अर्ज दिनांक</th> 
                 <th>निवडलेली पदे</th> 
                <th>अर्जाची स्थिती</th>
                <th>कृती</th>
            </tr>
            </thead>
            <tbody>   
               <?php
                $ng2g = !empty($ng2g) ? $ng2g : [];
                ?>

                <?php if (count($ng2g) > 0): ?>               
                <?php 
                $idx =1;
               foreach ($ng2g as $request): 
                 $approvedLogDocument = $approvedLogDocuments[$request->id] ?? null;
                   
                $approvedLogUrl = null;
                if (!empty($approvedLogDocument)) {
                    $approvedLogUrl = preg_match('/^https?:\/\//i', $approvedLogDocument)
                        ? $approvedLogDocument
                        : $this->Url->build('/' . ltrim($approvedLogDocument, '/'));
                }

                $rejectLogDocument = $rejectLogDocuments[$request->id] ?? null;
                   
                $rejectLogUrl = null;
                if (!empty($rejectLogDocument)) {
                    $rejectLogUrl = preg_match('/^https?:\/\//i', $rejectLogDocument)
                        ? $rejectLogDocument
                        : $this->Url->build('/' . ltrim($rejectLogDocument, '/'));
                }
                ?>
                <tr>
                    <td> <?= h($idx) ?>.</td>
                    <td>
                        <?= h($request->created_at->format('d/m/Y')) ?>
                    </td>
                    <td>
                        <?= h($request->vacancy_count) ?>
                    </td>                                    
                    <td>                     
                        <?= h($request->status) ?>
                    </td>     
                    <td id="actionBtns111_<?= h($request->id) ?>">
                        <?php
                           echo "<a href='#' style='text-decoration:none;' class='startApplication-open-view' data-mode='2' app-step='1'  data-staffObject='". json_encode($request, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ."' data-id='".$request->id."'> <i class='fa-solid fa-address-card'></i> पहा</a><br>";
                           if ((string)$request->status === 'draft') {
                               echo $this->Html->link(
                                   '<i class="fa-solid fa-pen-to-square"></i> Edit',
                                   [
                                       'prefix' => 'Recruit',
                                       'controller' => 'SansthaAdvertisementDraft',
                                       'action' => 'edit',
                                       'id' => (int)$request->id,
                                   ],
                                   ['escape' => false, 'style' => 'text-decoration:none;']
                               ) . '<br>';
                           }
                       
                       if($approvedLogUrl!=null){
                           
                             echo "<a href='" . h($approvedLogUrl) . "' style='text-decoration:none;' class='approved-order-pdf' data-pdf-title='आदेश'>
                                    <i class='fa-solid fa-reorder'></i>  आदेश
                                </a><br/>";
                           }

                             if($rejectLogUrl!=null){
                              echo "<a href='" . h($rejectLogUrl) . "' style='text-decoration:none;' class='approved-order-pdf' data-pdf-title='नकार आदेश'>
                                <i class='fa-solid fa-reorder'></i>  नकार आदेश
                            </a><br/>";
                           }
                       ?>                    
                         
                    </td>
                </tr>
                <?php $idx++; endforeach; ?>
                <?php else: ?>
                <tr>
                        <td colspan="5"
                            class="text-center text-muted">
                            No Record found.
                        </td>
                    </tr>
                  <?php endif; ?>
            </tbody>
        </table>
       
</div>


<!-- Slide Panel -->
<div id="startApplicationSlider" class="slide-panel" aria-hidden="true" style="border:3px solid #537895;">
     <!-- Header -->
    <div class="slide-header d-flex justify-content-between align-items-center">
        <div style="width:100%;">
            <h5 class="mb-0"><i class="fas fa-arrow-trend-up me-1"></i> नवीन जाहिरात मंजुरी अर्ज </h5>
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
                    <input type="hidden" id="minority_sanstha" name="minority_sanstha" value="<?= h($minority_sanstha) ?>">
                    <div class="alert alert-light border mb-3">
                        <div><strong>संस्थेचे नाव:</strong> <?= h($sanstha_name) ?></div>
                        <div>
                            <strong>अल्पसंख्याक स्थिती:</strong>
                            <?php if (in_array((string)$minority_sanstha, ['2', '3'], true)): ?>
                                अल्पसंख्याक संस्था<?= !empty($sanstha_minority_name) ? ' (' . h($sanstha_minority_name) . ')' : '' ?>
                            <?php else: ?>
                               <span class="badge rounded-pill bg-warning text-dark">Non-Minority Sanstha</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="background: #fff; padding:10px;">       
        
                   <div class="text-center fw-bold fs-5 mb-2 <?= in_array((string)$minority_sanstha, ['2', '3'], true) ? 'd-none' : '' ?>">
                        बिंदू नामावली
                    </div>
                <table class="table table-bordered text-center <?= in_array((string)$minority_sanstha, ['2', '3'], true) ? 'd-none' : '' ?>" id="categoryTable">
                    <thead>
                        <tr>
                            <th>प्रवर्ग</th>
                            <th>मंजूर</th>
                            <th>कार्यरत</th>
                            <th>रिक्त</th>
                        </tr>
                    </thead>

                    <tbody>

                       <?php foreach ($casteCategoriesArray as $category): ?>
                        <tr>
                            <td><?= h($category->category_name) ?></td>

                            <!-- मंजूर -->
                            <td>
                                <input type="number"
                                    name="sanctioned[<?= h($category->code) ?>]"
                                    class="form-control sanctioned"
                                    value="0"
                                    min="0">
                            </td>

                            <!-- कार्यरत -->
                            <td>
                                <input type="number"
                                    name="working[<?= h($category->code) ?>]"
                                    class="form-control working"
                                    value="0"
                                    min="0">
                            </td>

                            <!-- रिक्त (Read Only) -->
                            <td>
                                <input type="number"
                                    name="vacant[<?= h($category->code) ?>]"
                                    class="form-control vacant"
                                    data-category-name="<?= h($category->category_name) ?>"
                                    value="0"
                                    readonly>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                    </tbody>

                    <tfoot>
                        <tr class="fw-bold">
                            <td>TOTAL</td>
                            <td id="totalSanctioned">0</td>
                            <td id="totalWorking">0</td>
                            <td id="totalVacant">0</td>
                        </tr>
                    </tfoot>
                </table>
                    
                    <table id="staffTable" class="table table-bordered table-striped table-hover align-middle">
                        <thead class="table-light">
                        <tr>
                            <th>निवडा</th>
                            <th>शाळेचे नाव</th> 
                            <th>UDISE Code</th> 
                            <th>पदाचे नाव</th>
                           
                        </tr>
                        </thead>
                        <tbody>                        
                            <?php
                            $idx = 1;
                            foreach ($allVacancies as $schoolLevel => $levelVacancies):
                            ?>
                            <tr class="table-secondary">
                                <th colspan="4"><?= h($schoolLevelLabels[$schoolLevel]) ?></th>
                            </tr>
                            <?php if (empty($levelVacancies)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">No record found.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($levelVacancies as $vacant): ?>
                            <tr>
                                <td> <input type="checkbox"  name="post_ids[]" class="row-select"
                                    value="<?= h($vacant->id) ?>"
                                    data-school-level="<?= h($schoolLevel) ?>"
                                    data-school-name="<?= h($vacant->school_name) ?>"
                                    data-udise-code="<?= h($vacant->udise_code) ?>"
                                    data-post-name="<?= h($vacant->post_name) ?>"
                                    ></td>
                                <td><?= h($vacant->school_name) ?></td>
                                <td><?= h($vacant->udise_code) ?></td>                                    
                                <td><?= h($vacant->post_name) ?></td>                                   
                            </tr>
                            <?php $idx++; endforeach; ?>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                
                    </div>    
                                    
                    <!-- Submit Button -->
                    <div class="d-flex justify-content-between mt-4">
                        <!--<button type="button" class="btn btn-outline-secondary" id="saveDraftBtn">
                            <i class="bi bi-save"></i> ड्राफ्ट सेव्ह करा
                        </button>-->
                        <button type="submit" class="btn btn-submit" id="saSubmitBtn_step1">
                            <i class="bi bi-send-check"></i> Next
                        </button>
                                                

                    </div>
                </form>
            </div>  
            

             <div id="saStep2" class="d-none">
                <form id="saFormStep2" enctype="multipart/form-data">
                    <input type="hidden" id="sa_basic_data">
                    <div style="background: #fff; padding:10px;">  
                        <table id="staffTable" class="table table-bordered table-striped table-hover align-middle">
                            <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>शाळेचे नाव</th> 
                                <th>UDISE Code</th> 
                                <th>पदाचे नाव</th>
                                <th class="<?= in_array((string)$minority_sanstha, ['2', '3'], true) ? 'd-none' : '' ?>">प्रवर्ग</th>
                                <th>पद रिक्त <br>होण्याची कारणे</th>
                                <th>अनुदानाचे प्रकार</th>
                            
                            </tr>
                            </thead>
                              <tbody id="saSelectedVacancyList">
                            </tbody>

                        </table>                
                     </div>

                     
                 

                    <div class="col-md-12 mt-3">

                        <label class="form-label fw-bold d-block">
                            सदर पद सन २०२३-२४ च्या संयमान्यतेनुसार आहे किंवा त्यापूर्वीचे पायाभूत आहे.
                            <span class="text-danger">*</span>
                        </label>

                        <div class="mt-3">

                            <div class="form-check mb-3">
                                <input
                                    class="form-check-input"
                                    type="radio"
                                    id="periodYes"
                                    name="period"
                                    value="1"
                                    required
                                    onchange="hideDiv('periodDiv');showDiv('periodFileDiv');hideDiv('period2324Div');showBtn('saSubmitBtn_step6')"
                                >
                                <label class="form-check-label ms-2" for="periodYes">
                                    पायाभूत
                                </label>
                            </div>

                            <div class="form-check">
                                <input
                                    class="form-check-input"
                                    type="radio"
                                    id="periodNo"
                                    name="period"
                                    value="2"
                                    onchange="hideDiv('periodFileDiv');showDiv('periodDiv');hideDiv('period2324Div')"
                                >
                                <label class="form-check-label ms-2" for="periodNo">
                                    सन २०२३-२४ नंतर पद मंजूर
                                </label>
                            </div>

                        </div>


                        <div id="periodDiv" class="mt-3 hidden">
                            <label for="courtOrdertext" class="form-label marathi-label required-field">
                                 आकृतिबंधाच्या मर्यादित २०२३-२४ च्या नंतरचे असल्यास, संचालक/शासन मान्यता घेतली आहे का? 
                            </label>
                          <div class="d-flex w-25 mt-2">
                            <div class="form-check flex-fill">
                                <input class="form-check-input" type="radio"
                                    id="period2324Yes" name="period2324" value="1"
                                    onchange="showDiv('period2324Div');showBtn('saSubmitBtn_step6');">
                                <label class="form-check-label ms-2" for="period2324Yes">
                                    होय
                                </label>
                            </div>

                            <div class="form-check flex-fill">
                                <input class="form-check-input" type="radio"
                                    id="period2324No" name="period2324" value="2"
                                    onchange="hideDiv('period2324Div');hideBtn('saSubmitBtn_step6');">
                                <label class="form-check-label ms-2" for="period2324No">
                                    नाही
                                </label>
                            </div>
                        </div> 
                        </div>

                        <div id="period2324Div" class="form-group mt-2 hidden">      
                            <input type="file" id="period2324File" name="period2324File" class="form-control file-upload-check" accept=".pdf">
                        </div>

                        <div id="periodFileDiv" class="form-group mt-2 hidden">      
                            <input type="file" id="periodFile" name="periodFile" class="form-control file-upload-check" accept=".pdf">
                        </div>
                    </div>


                     <input type="hidden" id="minority_sanstha" name="minority_sanstha" value="<?= h($minority_sanstha) ?>">
                    <?php if (!in_array((string)$minority_sanstha, ['2', '3'], true)) { ?>
                     <div class="pdf-field">
                        <h3 class="section-title">Roster </h3>
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="advApprovelFile" class="form-label marathi-label required-field">
                                     रोस्टर अपलोड करा
                                </label>                                
                            </div>
                            <div class="col-md-3">
                                <input type="file" id="advApprovelFile" name="advApprovelFile" class="form-control file-upload-check" accept=".pdf" required>
                            </div>
                        </div>

                          <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="sanctions_date" class="form-label marathi-label required-field">
                                    मंजुरीची तारीख
                                </label>
                            </div>
                            <div class="col-md-3">
                                <input type="date" id="sanctions_date" name="sanctions_date" class="form-control" required>
                            </div>
                         </div>

                         <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="outward_number" class="form-label marathi-label required-field">
                                    जावक क्रमांक
                                </label>
                            </div>
                            <div class="col-md-3">
                                <input type="text" id="outward_number" name="outward_number" class="form-control" required>
                            </div>
                         </div>

                        <hr/>
                    </div>
                    <?php }?>

                     <div class="pdf-field">
    <h3 class="section-title">संस्थेचा ठराव</h3>

    <div class="row mt-1">

        <!-- संस्थेचा ठराव -->
        <div class="col-md-3 mt-2">
            <label for="resolutionFile" class="form-label marathi-label required-field">
                संस्थेचा ठराव
            </label>
        </div>

        <div class="col-md-3">
            <input
                type="file"
                id="resolutionFile"
                name="resolutionFile"
                class="form-control file-upload-check"
                accept=".pdf"
                required
            >
        </div>

        <br>
        
        <div class="col-md-12 mt-2">
            <label class="form-label marathi-label required-field">
                अनुकंपा माहिती
            </label>
        </div>

        <div class="col-md-12">

           
            <div class="d-flex gap-4 mt-2">

                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="radio"
                        id="CADetailsYes"
                        name="cadetails"
                        value="1"
                        onchange="hideDiv('CADetailsDiv'); showDiv('CADetailsDiv');"
                    >
                    <label class="form-check-label ms-2" for="CADetailsYes">
                        होय
                    </label>
                </div>

                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="radio"
                        id="CADetailsNo"
                        name="cadetails"
                        value="2"
                        onchange="hideDiv('CADetailsDiv'); showDiv('CADetailsDiv');"
                    >
                    <label class="form-check-label ms-2" for="CADetailsNo">
                        नाही
                    </label>
                </div>

            </div>

            
            <div id="CADetailsDiv" class="form-group mt-2 hidden">
                <input
                    type="file"
                    id="CADetailsFile"
                    name="CADetailsFile"
                    class="form-control file-upload-check"
                    accept=".pdf"
                >
            </div>

        </div>

    </div>

</div>

                    <div class="pdf-field">
                        <h3 class="section-title">संच मान्यता</h3>

                        <div id="sanchManyataDocuments">
                            <!-- Dynamic UDISE-wise PDF inputs will come here -->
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
                            <input type="radio" id="courtOrderNo"  name="courtOrder" value="0" onchange="hideDiv('courtOrderDiv')">  नाही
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
                    <div id="saUploadProgress" class="mb-3" aria-live="polite"></div>

                    <div class="form-section">
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="declaration" required>
                            <label class="form-check-label marathi-label" for="declaration">&nbsp;&nbsp;
                                मी खात्रीपूर्वक सांगतो/सांगते की, वरील सर्व माहिती खरी आहे व सर्व कागदपत्रे खरी आहेत. कोणतीही चुकीची माहिती दिल्यास, माझ्यावर योग्य कायदेशीर कारवाई केली जाऊ शकते याची मला पूर्ण कल्पना / जाणीव आहे.
                            </label>
                        </div>

                      <div class="d-flex flex-column align-items-end">
                        <p id="fullName" class="mb-0"></p>
                        <p id="mobilenumber" class="mb-0"></p>
                     </div>

                    </div>

                    

                    <!-- Submit Button -->
                    <div class="d-flex justify-content-between mt-4">
                         <button type="button"
                                    id="saCategoryBackBtn"
                                    class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>
                                Back
                            </button>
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
<div id="startApplicationPublishedSlider" class="slide-panel" aria-hidden="true" style="border:3px solid #537895;">
     <!-- Header -->
    <div class="slide-header d-flex justify-content-between align-items-center">
        <div style="width:100%;">
            <h5 class="mb-0"><i class="fas fa-arrow-trend-up me-1"></i>  जाहिरात प्रसिद्ध केली आहे  </h5>
           
        </div>
        <button class="btn btn-sm btn-outline-danger startApplicationPublished-close-slider">X</button>
    </div>

    <!-- Body -->
    <div class="slide-body">
        <div class="form-container">
            <div id="plStep1">
                <form id="plFormStep1" enctype="multipart/form-data">
                    <input type="hidden" id="pl_basic_data">
                    <input type="hidden" id="plminority_sanstha" name="plminority_sanstha" value="<?= h($minority_sanstha) ?>">
                    <div class="alert alert-light border mb-3">
                        <div><strong>संस्थेचे नाव:</strong> <?= h($sanstha_name) ?></div>
                        <div>
                            <strong>अल्पसंख्याक स्थिती:</strong>
                            <?php if (in_array((string)$minority_sanstha, ['2', '3'], true)): ?>
                                अल्पसंख्याक संस्था<?= !empty($sanstha_minority_name) ? ' (' . h($sanstha_minority_name) . ')' : '' ?>
                            <?php else: ?>
                               <span class="badge rounded-pill bg-warning text-dark">Non-Minority Sanstha</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="background: #fff; padding:10px;">       
        

                    <table id="publishTable" class="table table-bordered table-striped table-hover align-middle">
                        <thead class="table-light">
                        <tr>
                            <th>निवडा</th>
                            <th>शाळेचे नाव</th> 
                            <th>UDISE Code</th> 
                            <th>पदाचे नाव</th>
                           
                        </tr>
                        </thead>
                        <tbody>                        
                            <?php
                            $idx = 1;
                            foreach ($allVacancies as $schoolLevel => $levelVacancies):
                            ?>
                            <tr class="table-secondary">
                                <th colspan="4"><?= h($schoolLevelLabels[$schoolLevel]) ?></th>
                            </tr>
                            <?php if (empty($levelVacancies)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">No record found.</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($levelVacancies as $vacant): ?>
                            <tr>
                                <td> <input type="checkbox"  name="pl_post_ids[]" class="row-select"
                                    value="<?= h($vacant->id) ?>"
                                    data-school-level="<?= h($schoolLevel) ?>"
                                    data-school-name="<?= h($vacant->school_name) ?>"
                                    data-udise-code="<?= h($vacant->udise_code) ?>"
                                    data-post-name="<?= h($vacant->post_name) ?>"
                                    data-highest-class="<?= h($vacant->highest_class) ?>"
                                    ></td>
                                <td><?= h($vacant->school_name) ?></td>
                                <td><?= h($vacant->udise_code) ?></td>                                    
                                <td><?= h($vacant->post_name) ?></td>                                   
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
                        <button type="submit" class="btn btn-submit" id="plSubmitBtn_step1">
                            <i class="bi bi-send-check"></i> Next
                        </button>
                                                

                    </div>
                </form>
            </div>  
            

             <div id="plStep2" class="d-none">
                <form id="plFormStep2" enctype="multipart/form-data">
                    <input type="hidden" id="pl_basic_data">

                        <div class="alert alert-light border mb-3">
                        <div><strong>संस्थेचे नाव:</strong> <?= h($sanstha_name) ?></div>
                        <div>
                            <strong>अल्पसंख्याक स्थिती:</strong>
                            <?php if (in_array((string)$minority_sanstha, ['2', '3'], true)): ?>
                                अल्पसंख्याक संस्था<?= !empty($sanstha_minority_name) ? ' (' . h($sanstha_minority_name) . ')' : '' ?>
                            <?php else: ?>
                               <span class="badge rounded-pill bg-warning text-dark">Non-Minority Sanstha</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div style="background: #fff; padding:10px;">  
                        <table id="publishTable2" class="table table-bordered table-striped table-hover align-middle">
                            <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>शाळेचे नाव</th> 
                                <th>UDISE Code</th> 
                                <th>पदाचे नाव</th>
                                <th class="<?= in_array((string)$minority_sanstha, ['2', '3'], true) ? 'd-none' : '' ?>">श्रेणी</th>
                            
                            </tr>
                            </thead>
                              <tbody id="plSelectedVacancyList">
                            </tbody>

                        </table>                
                     </div>


                      <div class="pdf-field mt-2">
                        <h3 class="section-title">जाहिरात मान्यता जोडा./ जाहिरात विनंती पत्र </h3>
                        <div class="row mt-1" >   
                               <div class="col-md-3 mt-2">
                                <label for="pladvApprovelFile" class="form-label marathi-label required-field">
                                     जाहिरात मंजूरी पत्र 
                                </label>                                
                            </div>    
                            <div class="col-md-3">
                               <input type="file" id="pladvApprovelFile" name="pladvApprovelFile" class="form-control file-upload-check" accept=".pdf" required>
                            </div>                      
                                     
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-3 mt-2">
                                <label for="pladvertisementFile" class="form-label marathi-label <?php if (!in_array((string)$minority_sanstha, ['2', '3'], false)) { ?>required-field<?php } ?>">
                                   जाहिरात
                                </label>                                    
                            </div>     
                            <div class="col-md-3">
                                <input type="file" id="pladvertisementFile" name="pladvertisementFile" class="form-control file-upload-check" accept=".pdf" <?php if (!in_array((string)$minority_sanstha, ['2', '3'], false)) { ?>required<?php } ?>>
                            </div>   
                        </div>
                        <hr/>                        
                    </div> 

                    <!-- Remark -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                शेरा / Remark
                            </label>

                            <textarea class="form-control"
                                      name="pl_remark"
                                      id="pl_remark"
                                      rows="5"
                                      placeholder="कृपया शेरा नमूद करा..."
                                      required></textarea>
                        </div>


                       <!-- Submit Button -->
                    <div class="form-section">
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="publish_declaration" required>
                            <label class="form-check-label marathi-label" for="publish_declaration">&nbsp;&nbsp;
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
                                    id="plCategoryBackBtn"
                                    class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>
                                Back
                            </button>
                         <button type="submit" class="btn btn-submit" id="plSubmitBtn_step6">
                            <i class="bi bi-send-check"></i> अर्ज सबमिट करा
                        </button>
                                                

                    </div>
                </form>
            </div>

        </div>
    </div>


    <!-- Footer -->
    <div class="slide-footer text-end">
         <div class="row" id="pl_footerBox">
            <div id="pl_footerMsgBox"></div>
            <div class="col-md-12" style="text-align: right;">
                <button class="btn btn-danger btn-sm startApplicationPublished-close-slider">Close</button>
            </div>
            
        </div>
    </div>

</div>


<div class="modal fade" id="approvedOrderPdfModal" tabindex="-1" aria-labelledby="approvedOrderPdfModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 92vw;">
        <div class="modal-content" style="height: 90vh;">
            <div class="modal-header">
                <h5 class="modal-title" id="approvedOrderPdfModalLabel">आदेश</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="approvedOrderPdfFrame" title="आदेश PDF" src="about:blank" style="width: 100%; height: 100%; border: 0;"></iframe>
            </div>
        </div>
    </div>
</div>

<!-- Slide Panel -->
<div id="startApplicationViewSlider" class="slide-panel" aria-hidden="true" style="border:3px solid #537895;">
     <!-- Header -->
    <div class="slide-header d-flex justify-content-between align-items-center">
        <div style="width:100%;">
            <h5 class="mb-0"><i class="fas fa-arrow-trend-up me-1"></i> जाहिरात मंजुरी अर्ज </h5>
            <!--<small class="text-muted">Case ID: <span id="caseId"></span></small>-->
            
           
        </div>
        <button class="btn btn-sm btn-outline-danger startApplicationView-close-slider">X</button>
    </div>

    <!-- Body -->
    <div class="slide-body">
        <div class="form-container">
            <div id="saStep12">
                <form id="saFormStep1" enctype="multipart/form-data">
                    <input type="hidden" id="sa_basic_data">
                    <div style="background: #fff; padding:10px;">       
        

                    <table id="staffTable" class="table table-bordered table-striped table-hover align-middle">
                        <thead class="table-light">
                        <tr>
                            <th>अनु. क्र.</th>
                            <th>शाळेचे नाव</th> 
                            <th>UDISE Code</th> 
                            <th>पदाचे नाव</th>
                            <th class="<?= in_array((string)$minority_sanstha, ['2', '3'], true) ? 'd-none' : '' ?>">प्रवर्ग</th>
                            <th>पद रिक्त<br>होण्याची कारणे</th>
                            <th>अनुदानाचे प्रकार</th>
                           
                        </tr>
                        </thead>
                        <tbody id="adv_post_list">                        
                       
                        </tbody>
                    </table>
                
                     </div>

                    <div class="pdf-field">
                        <div id="binduNamavaliDivShow"></div>
                    </div>

                     <div class="pdf-field">
                          <div id="periodDivShow"></div>           
                    </div>
                   

                     <div id="resolutionDivShow"></div>


                       <div class="pdf-field">
                        <h3 class="section-title">संस्थेचा ठराव</h3>
                        <div class="row mt-1">
                            <div class="col-md-3 mt-2">
                                <label for="resolutionFile" class="form-label marathi-label">
                                     संस्थेचा ठराव
                                </label>                                
                            </div>    
                            <div class="col-md-3" id="adv_resolution_file">
                                <a>View Document</a>
                            </div>      
                        </div> 
                        
                        
                        
                         <div id="cadetailsDivShow"></div>
                        <hr/>                        
                    </div> 

                    <div class="pdf-field">
                        <h3 class="section-title">संच मान्यता दस्तऐवज</h3>
                        <div class="row mt-2">
                            <div class="col-md-2 mt-2">
                                <label for="signatureFile" class="form-label marathi-label">
                                     संच मान्यता दस्तऐवज
                                </label>                                
                            </div>    
                            <div class="col-md-3" id="adv_post_sanch_file">
                                <a>View Document</a>
                            </div>      
                        </div>    
                        <hr/>                        
                    </div>            

                    <div id="courtOrderDivShow"></div>
                    </div>    
                                    
                
                    
                </form>
            </div>  
                  
        </div>


   


    <!-- Footer -->
    <div class="slide-footer text-end">
         <div class="row" id="sa_footerBox">
            <div id="sa_footerMsgBox"></div>
            <!--div class="col-md-12" style="text-align: right;">
                <button class="btn btn-danger btn-sm startApplication-close-slider">Close</button>
            </div-->
            
        </div>
    </div>

</div>

<?php echo $this->element('recruit/sanstha/singlepublish', ['vacanciesBySchoolLevel' => $allVacancies,'schoolLevelLabels' => $schoolLevelLabels]) ?>

<script>

$(document).on('click', '.approved-order-pdf', function (event) {
    event.preventDefault();
    const pdfTitle = this.dataset.pdfTitle || 'आदेश';
    $('#approvedOrderPdfModalLabel').text(pdfTitle);
    $('#approvedOrderPdfFrame').attr('title', pdfTitle + ' PDF');
    $('#approvedOrderPdfFrame').attr('src', this.href);
    $('#approvedOrderPdfModal').modal('show');
});

$('#approvedOrderPdfModal').on('hidden.bs.modal', function () {
    $('#approvedOrderPdfFrame').attr('src', 'about:blank');
});

      $(document).on('click', '.startApplication-open-view', function () {

             const caseId = $(this).data('id');
             let staffJson = $(this).attr('data-staffObject');   // raw JSON string
             let staffObject   = JSON.parse(staffJson)
             currentMode = $(this).attr('data-mode'); 
             currentAppId = staffObject.id; 
           
            $('#saStep12').show();
            $('#sa_footerBox').show();
            $('#sa_footerMsgBox').hide();    

           $(document).trigger('startApplicationView:openSlider', [caseId, staffObject]);
        

         });  

          // Close slider
        // Close slider
        $(document).on('click', '.startApplicationView-close-slider', function () {
            $(document).trigger('startApplicationView:closeSlider');
        });

        // Custom event handlers for Slider 2
        $(document).on('startApplicationView:openSlider', function (e, caseId, staffObject) {
            loadReturnViewDetails(caseId, staffObject);
            $('#startApplicationViewSlider').addClass('open').attr('aria-hidden', 'false');
        });

        $(document).on('startApplicationView:closeSlider', function () {
            $('#startApplicationViewSlider').removeClass('open').attr('aria-hidden', 'true');
        });


         loadReturnViewDetails = function(caseId){
                  
         var formData = new FormData();
         formData.append('post_id', caseId); 

            $.ajax({
                url: '<?= $this->Url->build(['prefix' => 'Recruit',"controller" => "Sanstha", "action" => "advertisementVacancyAjax"]); ?>',
                type: 'Post',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content') 
                },
                    success: function (response) {
                    if(response.success){
                            ng2g = response.data;
                            document.getElementById("adv_post_list").innerHTML = response.html;
                            const binduRows = response.data.binduNamavali || [];

                            const binduNamavaliHtml = binduRows.length
                                ? (() => {
                                    const totals = binduRows.reduce((sum, row) => {
                                        sum.sanctioned += Number(row.sanctioned) || 0;
                                        sum.working += Number(row.working) || 0;
                                        sum.vacant += Number(row.vacant) || 0;
                                        return sum;
                                    }, {
                                        sanctioned: 0,
                                        working: 0,
                                        vacant: 0
                                    });

                                    return `<h6>बिंदू नामावली</h6>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>प्रवर्ग</th>
                                                        <th>मंजूर</th>
                                                        <th>कार्यरत</th>
                                                        <th>रिक्त</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    ${binduRows.map(function(row) {
                                                        return `<tr>
                                                            <td>${escapeHtml(row.category)}</td>
                                                            <td>${escapeHtml(row.sanctioned)}</td>
                                                            <td>${escapeHtml(row.working)}</td>
                                                            <td>${escapeHtml(row.vacant)}</td>
                                                        </tr>`;
                                                    }).join('')}

                                                    <tr class="table-primary fw-bold">
                                                        <td>एकूण</td>
                                                        <td>${totals.sanctioned}</td>
                                                        <td>${totals.working}</td>
                                                        <td>${totals.vacant}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>`;
                                })()
                                : '<span class="text-muted">बिंदू नामावली उपलब्ध नाही.</span>';

                            document.getElementById('binduNamavaliDivShow').innerHTML = binduNamavaliHtml;
                            document.getElementById("periodDivShow").innerHTML = response.data.periodDivShow;
                            document.getElementById("cadetailsDivShow").innerHTML = response.data.cadetailsDivShow;
                            document.getElementById("courtOrderDivShow").innerHTML = response.data.courtOrderDiv;

                            if (response.data.approvalLetterUrl) {
                                $('#adv_post_approval_file').html(`
                                    <a href="${escapeHtml(response.data.approvalLetterUrl)}" target="_blank" rel="noopener">
                                        View Document
                                    </a>`);
                            } else {
                                $('#adv_post_approval_file').html('<span class="text-muted">Document not available</span>');
                            }

                             if (response.data.resolutionfile) {
                                $('#adv_resolution_file').html(`
                                    <a href="${escapeHtml(response.data.resolutionfile)}" target="_blank" rel="noopener">
                                        View Document
                                    </a>`);
                            } else {
                                $('#adv_resolution_file').html('<span class="text-muted">Document not available</span>');
                            }

                            document.getElementById('resolutionDivShow').innerHTML = response.data.resolutionDivShow || '';


                            let sanchManyataHtml = '';
                            const sanchManyataUrls = response.data.sanchManyataUrls || {};
                            const smDetails = response.data.smDetails || {};
                            const udiseCodes = new Set([
                                ...Object.keys(sanchManyataUrls),
                                ...Object.keys(smDetails)
                            ]);

                            udiseCodes.forEach(function (udiseCode) {
                                const sanchUrl = sanchManyataUrls[udiseCode];
                                const schoolDetails = smDetails[udiseCode] || {};
                                const staffAnswer = schoolDetails.smdetails === '1'
                                    ? 'होय'
                                    : schoolDetails.smdetails === '2'
                                        ? 'नाही'
                                        : 'माहिती उपलब्ध नाही';

                                sanchManyataHtml += `
                                    <div class="mb-2">
                                        <strong>UDISE ${escapeHtml(udiseCode)}:</strong>
                                        <div><strong>संच मान्यता:</strong> ${sanchUrl
                                            ? `<a href="${escapeHtml(sanchUrl)}" target="_blank" rel="noopener">View Document</a>`
                                            : 'कागदपत्र उपलब्ध नाही'}</div>
                                        <div><strong>संस्थेमध्ये शिक्षकेतर अतिरिक्त कर्मचारी आहे का?</strong> ${staffAnswer}</div>
                                        <div><strong>दस्तऐवज:</strong> ${schoolDetails.fileUrl
                                            ? `<a href="${escapeHtml(schoolDetails.fileUrl)}" target="_blank" rel="noopener">View Document</a>`
                                            : 'कागदपत्र उपलब्ध नाही'}</div>
                                    </div>`;
                            });

                            if (!sanchManyataHtml) {
                                sanchManyataHtml = '<span class="text-muted">Document not available</span>';
                            }

                            $('#adv_post_sanch_file').html(sanchManyataHtml);
                                                 
                    }
                    
                },
                error: function () {
                    $("#returnHtmlForm").html('<option>Error loading data</option>');
                }
            });
        }



    let saAdvertisementUploadCache = new Map();
    let saAdvertisementSubmissionKey = null;
    const saAdvertisementDraftStorageKey = 'sanstha-advertisement-upload-draft';
    function createAdvertisementUuid() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(character) {
            const randomByte = window.crypto && window.crypto.getRandomValues
                ? window.crypto.getRandomValues(new Uint8Array(1))[0]
                : Math.floor(Math.random() * 256);
            const value = character === 'x' ? randomByte & 0x0f : (randomByte & 0x03) | 0x08;
            return value.toString(16);
        });
    }

    function persistAdvertisementDraft() {
        sessionStorage.setItem(saAdvertisementDraftStorageKey, JSON.stringify({
            submissionKey: saAdvertisementSubmissionKey,
            uploads: Array.from(saAdvertisementUploadCache.entries())
        }));
    }

    function restoreAdvertisementDraft() {
        const savedDraft = sessionStorage.getItem(saAdvertisementDraftStorageKey);
        if (savedDraft) {
            try {
                const draft = JSON.parse(savedDraft);
                if (draft.submissionKey && Array.isArray(draft.uploads)) {
                    saAdvertisementSubmissionKey = draft.submissionKey;
                    saAdvertisementUploadCache = new Map(draft.uploads);
                    return;
                }
            } catch (error) {
                sessionStorage.removeItem(saAdvertisementDraftStorageKey);
            }
        }
        saAdvertisementSubmissionKey = createAdvertisementUuid();
        saAdvertisementUploadCache = new Map();
        persistAdvertisementDraft();
    }

    function activateStep(step) {

        console.log('Activating Step:', step);

        // Hide all steps
        $('#saStep1, #saStep2').addClass('d-none').hide();

        // Show selected step
        $('#saStep' + step).removeClass('d-none').show();

        // Scroll slider body to top
        $('#startApplicationSlider .slide-body').scrollTop(0);
    }

   $(document).on('click', '.startApplication-open-transfer', function () {       

            restoreAdvertisementDraft();
            $('#saUploadProgress').empty();
       
            const caseId = $(this).data('id');
            let staffJson = $(this).attr('data-staffObject');   // raw JSON string
            let staffObject   = JSON.parse(staffJson)
            currentMode = $(this).attr('data-mode'); 
            currentAppId = staffObject.id; 
            //console.log(staffObject);
            currentStep = $(this).attr('app-step'); 
            
            if (currentStep < 2 || currentStep > 6) {
                currentStep = 1;
                
            }
            ng2g_id = staffObject.ng2g_id;

            ng2g_id = Number(ng2g_id);

            // handle NaN / null / empty
            if (!Number.isFinite(ng2g_id)) {
                ng2g_id = 0;
            }                        
            activateStep(currentStep);     
                     
            $('#sa_footerBox').show();
            $('#sa_footerMsgBox').hide();    

           $(document).trigger('startApplication:openSlider', [caseId, staffObject]);
        });

        // Close slider
        $(document).on('click', '.startApplication-close-slider', function () {
            $(document).trigger('startApplication:closeSlider');
        });

        // Custom event handlers for Slider 2
        $(document).on('startApplication:openSlider', function (e, caseId, staffObject) {
            loadSaDetails(caseId, staffObject);
            $('#startApplicationSlider').addClass('open').attr('aria-hidden', 'false');
        });

        $(document).on('startApplication:closeSlider', function () {
            $('#startApplicationSlider').removeClass('open').attr('aria-hidden', 'true');
        });

        function loadSaDetails(caseId,staffObject) {
           // $('#saForm')[0].reset();
           // $('#saForm input[type="file"]').val('');
            //console.log(staffObject);
           
            $('#staffId').val(staffObject.id);
            //$('#caseId').text(caseId);
            
                
            //$('#empName').text(staffObject.teacher_name);
            $('#udiseNumber').text(staffObject.udise_code);
            $('#schoolName').text(staffObject.school_name);
            $('#appointmentDate').val(staffObject.date_of_joining);
            $('#fullName').text(staffObject.fullName || '');
            $('#mobilenumber').text(staffObject.mobileNumber || '');

          
             empNameDetails = staffObject.post_name ;
            $('#empNameDetails').html(empNameDetails);
          

            let basicData = {
                                "institution_code" : staffObject.sanstha_code,
                                "institution_name" : staffObject.sanstha_name,
                                "udise_code" : staffObject.udise_code,
                                "school_name" : staffObject.school_name,
                                "staff_name" : staffObject.teacher_name,
                                "staff_type" : staffObject.post_type,
                                "post_name" : staffObject.post_name,
                                "aid_name" : staffObject.aid_name,
                                "email" : staffObject.email,
                                "mobile" : staffObject.mobile,
                                "pay_scale" : staffObject.pay_scale,
                                "subject_taught" : staffObject.subject_taught,
                                "medium" : staffObject.medium
                            };
            $("#sa_basic_data").val(JSON.stringify(basicData));                       
           // $('#designation').text(designation);
            //$('#school').text(staffObject?.caste_category?.category_name);
            //$('#remarks').text('Case under scrutiny by Education Officer.');
        }

     

        function updateVacancyLevelAvailability(form) {
            const selectedVacancy = form.querySelector('.row-select:checked');
            const selectedLevel = selectedVacancy ? selectedVacancy.dataset.schoolLevel : null;

            form.querySelectorAll('.row-select').forEach(function (checkbox) {
                checkbox.disabled = Boolean(
                    selectedLevel
                    && checkbox.dataset.schoolLevel !== selectedLevel
                    && !checkbox.checked
                );
            });
        }

        $(document).on(
            'change',
            '#saFormStep1 .row-select, #plFormStep1 .row-select',
            function () {
                updateVacancyLevelAvailability(this.form);
            }
        );

        $('#saFormStep1').on('submit', function(e) {

                e.preventDefault();

                    let selectedVacancies = [];

                    $('#saFormStep1 .row-select:checked').each(function () {

                        selectedVacancies.push({
                            id: $(this).val(),
                            school_level: $(this).data('school-level'),
                            school_name: $(this).data('school-name'),
                            udise_code: $(this).data('udise-code'),
                            post_name: $(this).data('post-name')
                        });

                    });


                    // No selection
                    if (selectedVacancies.length === 0) {
                        alert('कृपया किमान एक पद निवडा (Please select at least one post)');
                        return;
                    }

                    calculateTotal();
                    let invalidBinduNamavali = false;
                    $('#categoryTable tbody tr').each(function () {
                        const sanctioned = Number($(this).find('.sanctioned').val());
                        const working = Number($(this).find('.working').val());
                        if (
                            !Number.isSafeInteger(sanctioned) ||
                            !Number.isSafeInteger(working) ||
                            sanctioned < 0 ||
                            working < 0 ||
                            working > sanctioned
                        ) {
                            invalidBinduNamavali = true;
                        }
                    });
                    if (!isMinoritySanstha && invalidBinduNamavali) {
                        alert('बिंदू नामावलीसाठी मंजूर व कार्यरत पदांची वैध संख्या नोंदवा.');
                        return;
                    }

                    const availableCategories = getAvailableVacancyCategories();
                    if (!isMinoritySanstha && availableCategories.length === 0) {
                        alert('कृपया किमान एका प्रवर्गासाठी रिक्त पदसंख्या नोंदवा (Please enter a vacancy count for at least one category)');
                        return;
                    }

                 console.log('Selected Vacancies:', selectedVacancies);


                // Build second slide
                renderCategorySlide(selectedVacancies, availableCategories);

                // Move Step 1 -> Step 2
                activateStep(2);

                return false;
            });


            const isMinoritySanstha = ['2', '3'].includes(String($('#minority_sanstha').val()));
            const saVacancyCategories = [
                { value: 'SC', label: 'SC' },
                { value: 'ST', label: 'ST' },
                { value: 'OBC', label: 'OBC' },
                { value: 'VJNT', label: 'VJNT' },
                { value: 'EWS', label: 'EWS' },
                { value: 'SEBC', label: 'SEBC' },
                { value: 'GENERAL', label: 'General' }
            ];
            const saVacancyCategoryAliases = {
                SC: ['SC'],
                ST: ['ST'],
                STPESA: ['STPESA'],
                OBC: ['OBC'],
                SBC: ['SBC'],
                VJNT: ['VJNT', 'VJA', 'NTB', 'NTC', 'NTD'],
                EWS: ['EWS'],
                SEBC: ['SEBC'],
                GENERAL: ['GENERAL']
            };

            function getVacancyCategoryCounts()
            {
                const vacancyCounts = {};
                saVacancyCategories.forEach(function (category) {
                    vacancyCounts[category.value] = 0;
                });

                $('#categoryTable .vacant').each(function () {
                    const count = Number(this.value);
                    if (!Number.isFinite(count) || count <= 0) {
                        return;
                    }

                    const categoryName = String(this.dataset.categoryName || '').trim().toUpperCase();
                    Object.keys(saVacancyCategoryAliases).forEach(function (category) {
                        if (saVacancyCategoryAliases[category].includes(categoryName)) {
                            vacancyCounts[category] += count;
                        }
                    });
                });

                return vacancyCounts;
            }

            function getAvailableVacancyCategories()
            {
                const vacancyCounts = getVacancyCategoryCounts();
                return saVacancyCategories.filter(function (category) {
                    return vacancyCounts[category.value] > 0;
                });
            }

            function updateVacancyCategoryOptions()
            {
                const vacancyCounts = getVacancyCategoryCounts();
                const selectedCounts = {};
                $('.vacancy-category').each(function () {
                    if (this.value) {
                        selectedCounts[this.value] = (selectedCounts[this.value] || 0) + 1;
                    }
                });

                $('.vacancy-category').each(function () {
                    const selectedCategory = this.value;
                    const availableCategories = saVacancyCategories.filter(function (category) {
                            return vacancyCounts[category.value] > 0;
                        });
                    const options = availableCategories
                        .map(function (category) {
                            const selectedElsewhere = (selectedCounts[category.value] || 0)
                                - (selectedCategory === category.value ? 1 : 0);
                            const disabled = selectedElsewhere >= vacancyCounts[category.value];
                            return `<option value="${category.value}" ${disabled ? 'disabled' : ''}>${category.label}</option>`;
                    }).join('');

                    this.innerHTML = `<option value="">प्रवर्ग निवडा </option>${options}`;
                    this.value = selectedCategory;
                });
            }

            $('#saSelectedVacancyList').on(
                'change',
                '.vacancy-category',
                updateVacancyCategoryOptions
            );

            function renderCategorySlide(vacancies, availableCategories)
            {
                let html = '';
                const categoryOptions = availableCategories.map(function (category) {
                    return `<option value="${category.value}">${category.label}</option>`;
                }).join('');

                $.each(vacancies, function (index, vacancy) {
                    const categoryCell = isMinoritySanstha ? '' : `
                        <td>
                            <select
                                class="form-select vacancy-category"
                                data-vacancy-id="${vacancy.id}"
                                required>
                                <option value="">प्रवर्ग निवडा </option>
                                ${categoryOptions}
                            </select>
                        </td>
                    `;

                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${vacancy.school_name}</td>
                            <td>${vacancy.udise_code}</td>
                            <td>${vacancy.post_name}</td>
                            ${categoryCell}
                            <td>
                                <select data-vacancy-id="${vacancy.id}"
                                 class="form-select vacant-reason" required>
                                    <option value="">-- निवडा --</option>
                                    <option value="1">सेवानिवृत्ती (Retirement)</option>
                                    <option value="2">बदली (Transfer)</option>
                                    <option value="3">सेवासमाप्ती / बडतर्फी</option>
                                    <option value="4">नवीन पदनिर्मिती</option>
                                    <option value="5">मृत्यू (Death)</option>
                                    <option value="6">पदोन्नती (Promotion)</option>
                                </select>
                            </td>
                            <td>
                                <select data-vacancy-id="${vacancy.id}"
                                 class="form-select vacant-grand" required>
                                    	<option value="">-- निवडा --</option>
                                        <option value="100">100% अनुदानित (Fully Aided)</option>
                                        <option value="80">80% अंशतः अनुदानित</option>
                                        <option value="60">60% अंशतः अनुदानित</option>
                                        <option value="40">40% अंशतः अनुदानित</option>
                                        <option value="20">20% अंशतः अनुदानित</option>
                                        <option value="0">विनाअनुदानित  (Unaided)</option>
                                </select>
                            </td>
                        </tr>
                    `;

                });

                $('#saSelectedVacancyList').html(html);
                updateVacancyCategoryOptions();

                // Create unique UDISE-wise document inputs
                renderSanchManyataDocuments(vacancies);

            }


            function renderSanchManyataDocuments(vacancies)
            {
                let uniqueUdise = {};

                // Get unique UDISE codes
                $.each(vacancies, function(index, vacancy) {

                    let udise = String(vacancy.udise_code).trim();

                    if (udise !== '') {
                        uniqueUdise[udise] = {
                            udise_code: udise,
                            school_name: vacancy.school_name
                        };
                    }

                });

                let html = '';

                let index = 1;

                $.each(uniqueUdise, function(udise, data) {

                    html += `
                        <div class="row mt-2 mb-3 sanch-document-row">

                            <div class="col-md-1 mt-2">
                                <strong>${index}</strong>
                            </div>

                            <div class="col-md-8 mt-2">

                                <label class="form-label english-label required-field">
                                    संच मान्यता दस्तऐवज   </label>
                                    
                                    <label class="form-check-label">(पद रिक्त झालेल्या वर्षापासून आजपर्यंतच्या सर्व मंजुरीचे दस्तऐवज एकाच PDF फाईलमध्ये एकत्रित करून अपलोड करणे आवश्यक आहे)
                                    <br>
                            (<span style="color:red">२०१८-१९ (पहिले) आणि २०२३-२४ पासून पुढील सर्व वर्षांसाठीच्या संच मान्यता</span>)
                              </label>

                                <div>
                                    <strong>शाळा:</strong>
                                    ${escapeHtml(data.school_name)}
                                </div>

                                <div>
                                    <strong>UDISE Code:</strong>
                                    <span class="text-primary">
                                        ${escapeHtml(data.udise_code)}
                                    </span>
                                </div>
                               <div>
                                   <lable>संस्थेमध्ये शिक्षकेतर अतिरिक्त कर्मचारी आहे का?</lable>
                                   <div class="col-md-12">

           
            <div class="d-flex gap-4 mt-2">

                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="radio"
                        id="smDetailsYes_${escapeHtml(data.udise_code)}"
                        name="smdetails[${escapeHtml(data.udise_code)}]"
                        value="1"
                        required
                        onchange="hideDiv('smDetailsDiv_${escapeHtml(data.udise_code)}'); document.getElementById('smDetailsFile_${escapeHtml(data.udise_code)}').required = false; updateSmdetailsSubmitButton();"
                    >
                    <label class="form-check-label ms-2" for="smDetailsYes_${escapeHtml(data.udise_code)}">
                        होय
                    </label>
                </div>

                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="radio"
                        id="smDetailsNo_${escapeHtml(data.udise_code)}"
                        name="smdetails[${escapeHtml(data.udise_code)}]"
                        value="2"
                        onchange="showDiv('smDetailsDiv_${escapeHtml(data.udise_code)}'); document.getElementById('smDetailsFile_${escapeHtml(data.udise_code)}').required = true; updateSmdetailsSubmitButton();"
                    >
                    <label class="form-check-label ms-2" for="smDetailsNo_${escapeHtml(data.udise_code)}">
                        नाही
                    </label>
                </div>

            </div>

            
            <div id="smDetailsDiv_${escapeHtml(data.udise_code)}" class="form-group mt-2 hidden">
                <input
                    type="file"
                    id="smDetailsFile_${escapeHtml(data.udise_code)}"
                    name="smDetailsFile[${escapeHtml(data.udise_code)}]"
                                    data-udise-code="${escapeHtml(data.udise_code)}"
                    class="form-control file-upload-check"
                    accept=".pdf"
                >
            </div>

        </div>
                                </div>     


                            </div>

                            <div class="col-md-3">

                                <input
                                    type="file"
                                    class="form-control sanch-manyata-file file-upload-check"
                                    name="sanch_manyata[${escapeHtml(data.udise_code)}]"
                                    data-udise-code="${escapeHtml(data.udise_code)}"
                                    accept=".pdf"
                                    required>

                            </div>

                        </div>

                        <hr>
                    `;

                    index++;
                });

                $('#sanchManyataDocuments').html(html);
            }


            function escapeHtml(value)
                {
                    return $('<div>')
                        .text(value ?? '')
                        .html();
                }



             $('#saFormStep2').submit(function(e) {
             e.preventDefault();

             let selectedData = [];
             let isValid = true;


            $('#saSelectedVacancyList tr').each(function () {

            const row = $(this);
            const categorySelect = row.find('.vacancy-category');
            const vacancyId = categorySelect.length
                ? categorySelect.data('vacancy-id')
                : row.find('.vacant-reason').data('vacancy-id');
            const category = isMinoritySanstha ? '' : categorySelect.val();
            const vacantReasonSelect = row.find('.vacant-reason');
            const grandSelect = row.find('.vacant-grand');
            const vacantReason = vacantReasonSelect.val();
            const grand = grandSelect.val();

            const categoryMissing = !isMinoritySanstha && !category;
            const reasonMissing = !vacantReason;
            const grandMissing = grand === '';
            isValid = isValid && !categoryMissing && !reasonMissing && !grandMissing;

            categorySelect.toggleClass('is-invalid', categoryMissing);

            vacantReasonSelect.toggleClass('is-invalid', reasonMissing);
            grandSelect.toggleClass('is-invalid', grandMissing);

                selectedData.push({
                    vacancy_id: vacancyId,
                    category: category,
                    grand: grand,
                    vacant_reason: vacantReason
                });

            });


            if (!isValid) {

                alert(isMinoritySanstha
                    ? 'Please select grant and vacancy reason for every vacancy.'
                    : 'Please select category, grant, and vacancy reason for every vacancy.');

                return false;
            }


            
            console.log('Final Data:', selectedData);

                                 
            submitVacancyCategories(selectedData);

              });


             async function submitVacancyCategories(selectedData, retryingStaleUploads = false)
             {
                const button = $('#saSubmitBtn_step6');
                const baseButtonHtml = '<i class="bi bi-send-check"></i> अर्ज सबमिट करा';
                const progress = $('#saUploadProgress').empty();
                const period = $('#saFormStep2 input[name="period"]:checked').val();
                const period2324 = $('#saFormStep2 input[name="period2324"]:checked').val() || '';
                const caDetails = $('#saFormStep2 input[name="cadetails"]:checked').val();
                const schoolLevel = $('#saFormStep1 .row-select:checked').first().data('school-level');
                const sanctionsDate = $('#sanctions_date').val();
                const outwardNumber = String($('#outward_number').val() || '').trim();
                const courtOrder = $('input[name="courtOrder"]:checked').val() || '0';
                const schoolDetails = {};
                const descriptors = [];
                const binduNamavali = [];

                if (!isMinoritySanstha) {
                    $('#categoryTable tbody tr').each(function() {
                        const sanctionedInput = $(this).find('.sanctioned');
                        const workingInput = $(this).find('.working');
                        const vacantInput = $(this).find('.vacant');
                        const categoryMatch = String(sanctionedInput.attr('name') || '').match(/^sanctioned\[(\d+)\]$/);
                        if (categoryMatch) {
                            binduNamavali.push({
                                category_code: Number(categoryMatch[1]),
                                sanctioned: Number(sanctionedInput.val()),
                                working: Number(workingInput.val()),
                                vacant: Number(vacantInput.val())
                            });
                        }
                    });
                }

                if (!isMinoritySanstha && (!sanctionsDate || !outwardNumber)) {
                    alert('Enter the sanctions date and outward number.');
                    return;
                }

                $('#saFormStep2 input[name^="smdetails["]:checked').each(function() {
                    const udiseCode = this.name.match(/^smdetails\[([^\]]+)\]$/)?.[1];
                    if (udiseCode) {
                        schoolDetails[udiseCode] = this.value;
                    }
                });

                function addDescriptor(input, documentType, udiseCode = '') {
                    const file = input && input.files ? input.files[0] : null;
                    if (!file) {
                        throw new Error('Please choose the required PDF for ' + documentType + (udiseCode ? ' (' + udiseCode + ')' : '') + '.');
                    }
                    if (file.size < 1 || file.size > 2 * 1024 * 1024) {
                        throw new Error(file.name + ' must be between 1 byte and 2 MB.');
                    }
                    if (file.type && file.type !== 'application/pdf') {
                        throw new Error(file.name + ' is not a PDF.');
                    }
                    const key = documentType + ':' + udiseCode;
                    const fileSignature = [file.name, file.size, file.lastModified].join('|');
                    let state = saAdvertisementUploadCache.get(key);
                    if (!state || state.fileSignature !== fileSignature) {
                        state = {clientUploadId: createAdvertisementUuid(), fileSignature, token: null};
                        saAdvertisementUploadCache.set(key, state);
                        persistAdvertisementDraft();
                    }
                    const descriptor = {key, documentType, udiseCode, file, state};
                    descriptors.push(descriptor);
                }

                try {
                    if (!schoolLevel) {
                        throw new Error('Select a school level.');
                    }
                    if (!['1', '2'].includes(String(caDetails))) {
                        throw new Error('Select the compassionate appointment answer.');
                    }
                    if (period === '1') {
                        addDescriptor($('#saFormStep2 input[name="periodFile"]')[0], 'periodFile');
                    } else if (period === '2') {
                        if (!['1', '2'].includes(String(period2324))) {
                            throw new Error('Select the 2023-24 approval answer.');
                        }
                        if (period2324 === '1') {
                            addDescriptor($('#saFormStep2 input[name="period2324File"]')[0], 'period2324File');
                        }
                    } else {
                        throw new Error('Please select a valid period.');
                    }

                    if (!isMinoritySanstha) {
                        addDescriptor($('#saFormStep2 input[name="advApprovelFile"]')[0], 'advApprovelFile');
                    }
                    addDescriptor($('#saFormStep2 input[name="resolutionFile"]')[0], 'resolutionFile');
                    addDescriptor($('#saFormStep2 input[name="CADetailsFile"]')[0], 'CADetailsFile');
                    if (courtOrder === '1') {
                        addDescriptor($('#saFormStep2 input[name="courtOrderFile"]')[0], 'courtOrderFile');
                    }

                    const schoolCodes = [...new Set($('#saFormStep2 .sanch-manyata-file').map(function() {
                        return String($(this).data('udise-code') || '').trim();
                    }).get().filter(Boolean))];
                    for (const udiseCode of schoolCodes) {
                        if (!schoolDetails[udiseCode]) {
                            throw new Error('Select an answer for school ' + udiseCode + '.');
                        }
                        const sanchInput = $('#saFormStep2 .sanch-manyata-file').filter(function() {
                            return String($(this).data('udise-code')) === udiseCode;
                        })[0];
                        addDescriptor(sanchInput, 'sanch_manyata', udiseCode);
                        if (schoolDetails[udiseCode] === '2') {
                            const smInput = $('#saFormStep2 input[name^="smDetailsFile["]').filter(function() {
                                return String($(this).data('udise-code')) === udiseCode;
                            })[0];
                            addDescriptor(smInput, 'smDetailsFile', udiseCode);
                        }
                    }
                } catch (error) {
                    alert(error.message);
                    return;
                }

                const csrfToken = $('meta[name="csrfToken"]').attr('content');
                if (!csrfToken) {
                    alert('The security token is missing. Refresh the page and try again.');
                    return;
                }
                if (!saAdvertisementSubmissionKey) {
                    saAdvertisementSubmissionKey = createAdvertisementUuid();
                    persistAdvertisementDraft();
                }

                const progressRows = descriptors.map(function(descriptor, index) {
                    const label = descriptor.documentType + (descriptor.udiseCode ? ' - ' + descriptor.udiseCode : '');
                    const row = $('<div class="small mb-1"></div>').attr('id', 'sa-upload-progress-' + index);
                    row.text(label + ': Waiting');
                    progress.append(row);
                    return row;
                });
                const buttonText = button.html();
                button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Uploading...');
                $('#saFormStep2 .file-upload-check').prop('disabled', true);

                function uploadOne(descriptor, row) {
                    if (descriptor.state.token) {
                        row.text(descriptor.file.name + ': Uploaded');
                        return Promise.resolve();
                    }
                    row.text(descriptor.file.name + ': 0%');
                    const formData = new FormData();
                    formData.append('file', descriptor.file, descriptor.file.name);
                    formData.append('document_type', descriptor.documentType);
                    formData.append('udise_code', descriptor.udiseCode);
                    formData.append('client_upload_id', descriptor.state.clientUploadId);

                    return new Promise(function(resolve, reject) {
                        $.ajax({
                            url: '<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'uploadAdvertisementDocument']); ?>',
                            type: 'POST',
                            data: formData,
                            processData: false,
                            contentType: false,
                            dataType: 'json',
                            headers: {'X-CSRF-Token': csrfToken},
                            xhr: function() {
                                const xhr = $.ajaxSettings.xhr();
                                if (xhr.upload) {
                                    xhr.upload.addEventListener('progress', function(event) {
                                        if (event.lengthComputable) {
                                            row.text(descriptor.file.name + ': ' + Math.round(event.loaded / event.total * 100) + '%');
                                        }
                                    });
                                }
                                return xhr;
                            },
                            success: function(response) {
                                if (!response.success || !response.upload_token) {
                                    reject(new Error(response.message || 'Upload failed.'));
                                    return;
                                }
                                descriptor.state.token = response.upload_token;
                                persistAdvertisementDraft();
                                row.text(descriptor.file.name + ': Uploaded');
                                resolve();
                            },
                            error: function(xhr) {
                                const message = xhr.responseJSON && xhr.responseJSON.message
                                    ? xhr.responseJSON.message
                                    : 'Upload failed. Retry this form submission.';
                                if (xhr.status === 409) {
                                    descriptor.state.clientUploadId = createAdvertisementUuid();
                                    descriptor.state.token = null;
                                    persistAdvertisementDraft();
                                }
                                row.text(descriptor.file.name + ': Failed - ' + message);
                                reject(new Error(message));
                            }
                        });
                    });
                }

                let nextDescriptor = 0;
                let uploadFailed = false;
                async function uploadWorker() {
                    while (nextDescriptor < descriptors.length) {
                        const index = nextDescriptor++;
                        try {
                            await uploadOne(descriptors[index], progressRows[index]);
                        } catch (error) {
                            uploadFailed = true;
                        }
                    }
                }

                await Promise.all([uploadWorker(), uploadWorker(), uploadWorker()]);
                if (uploadFailed) {
                    progress.append($('<div class="text-danger small"></div>').text('Some uploads failed. Submit again to retry only failed documents.'));
                    button.prop('disabled', false).html(buttonText || baseButtonHtml);
                    $('#saFormStep2 .file-upload-check').prop('disabled', false);
                    return;
                }

                const tokenReferences = {};
                descriptors.forEach(function(descriptor) {
                    if (descriptor.udiseCode) {
                        tokenReferences[descriptor.documentType] = tokenReferences[descriptor.documentType] || {};
                        tokenReferences[descriptor.documentType][descriptor.udiseCode] = descriptor.state.token;
                    } else {
                        tokenReferences[descriptor.documentType] = descriptor.state.token;
                    }
                });

                const payload = {
                    post_advertisement_id: $('#sa_basic_data').val(),
                    bindu_namavali: binduNamavali,
                    school_level: schoolLevel,
                    vacancies: selectedData.map(function(item) {
                        return {
                            vacancy_id: item.vacancy_id,
                            category: item.category,
                            grand: item.grand,
                            vacant_reason: item.vacant_reason
                        };
                    }),
                    period: period,
                    cadetails: caDetails,
                    period2324: period2324,
                    sanctions_date: sanctionsDate,
                    outward_number: outwardNumber,
                    minority_sanstha: $('#minority_sanstha').val(),
                    smdetails: schoolDetails,
                    upload_tokens: tokenReferences,
                    submission_key: saAdvertisementSubmissionKey,
                    courtOrder: courtOrder,
                    courtOrderPetitionNumber : $('#courtOrderPetitionNumber').val(),
                    courtOrderDate : $('#courtOrderDate').val()
                };

                progress.append($('<div class="small"></div>').text('Saving application...'));
                button.html('<i class="fas fa-spinner fa-spin"></i> Saving...');
                $.ajax({
                    url: '<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'processVacacyRequest']); ?>',
                    type: 'POST',
                    data: JSON.stringify(payload),
                    processData: false,
                    contentType: 'application/json; charset=utf-8',
                    dataType: 'json',
                    headers: {'X-CSRF-Token': csrfToken},
                    success: function(response) {
                        if (response.success) {
                            saAdvertisementUploadCache.clear();
                            saAdvertisementSubmissionKey = null;
                            sessionStorage.removeItem(saAdvertisementDraftStorageKey);
                            alert(response.message);
                            location.reload();
                            return;
                        }
                        progress.append($('<div class="text-danger small"></div>').text(response.message || 'Unable to submit application.'));
                        button.prop('disabled', false).html(baseButtonHtml);
                        $('#saFormStep2 .file-upload-check').prop('disabled', false);
                    },
                    error: function(xhr) {
                        const message = xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : 'Unable to submit application. Retry without re-uploading successful PDFs.';
                        if (xhr.responseJSON && xhr.responseJSON.code === 'UPLOAD_TOKENS_STALE') {
                            saAdvertisementUploadCache.forEach(function(state) {
                                state.clientUploadId = createAdvertisementUuid();
                                state.token = null;
                            });
                            persistAdvertisementDraft();
                            if (!retryingStaleUploads) {
                                button.prop('disabled', false).html(baseButtonHtml);
                                $('#saFormStep2 .file-upload-check').prop('disabled', false);
                                progress.append($('<div class="text-warning small"></div>').text('PDF uploads expired. Re-uploading selected PDFs and retrying once...'));
                                submitVacancyCategories(selectedData, true);
                                return;
                            }
                            progress.append($('<div class="text-warning small"></div>').text('Some PDF upload tokens are no longer valid. Submit again to upload the selected PDFs again.'));
                        }
                        progress.append($('<div class="text-danger small"></div>').text(message));
                        button.prop('disabled', false).html(baseButtonHtml);
                        $('#saFormStep2 .file-upload-check').prop('disabled', false);
                    }
                });
             }
            


    $(document).on('click', '#saCategoryBackBtn', function () {
            activateStep(1);
        });


        $(document).on('click', '.startApplication-open-already-published', function () {       
            const caseId = $(this).data('id');
            let staffJson = $(this).attr('data-staffObject');   // raw JSON string
            let staffObject   = JSON.parse(staffJson)
            currentMode = $(this).attr('data-mode'); 
            currentAppId = staffObject.id; 
            //console.log(staffObject);
            currentStep = $(this).attr('app-step'); 
            
            if (currentStep < 2 || currentStep > 6) {
                currentStep = 1;
                
            }
            ng2g_id = staffObject.ng2g_id;

            ng2g_id = Number(ng2g_id);

            // handle NaN / null / empty
            if (!Number.isFinite(ng2g_id)) {
                ng2g_id = 0;
            }                        
            activatePLStep(currentStep);     
                     
            $('#pl_footerBox').show();
            $('#pl_footerMsgBox').hide();    

           $(document).trigger('startApplicationPublished:openSlider', [caseId, staffObject]);
        });

        // Close slider
        $(document).on('click', '.startApplicationPublished-close-slider', function () {
            $(document).trigger('startApplicationPublished:closeSlider');
        });

        // Custom event handlers for Slider 2
        $(document).on('startApplicationPublished:openSlider', function (e, caseId, staffObject) {
            loadPlDetails(caseId, staffObject);
            $('#startApplicationPublishedSlider').addClass('open').attr('aria-hidden', 'false');
        });

        $(document).on('startApplicationPublished:closeSlider', function () {
            $('#startApplicationPublishedSlider').removeClass('open').attr('aria-hidden', 'true');
        });

          function loadPlDetails(caseId,staffObject) {
           
            $('#staffId').val(staffObject.id);
            $('#udiseNumber').text(staffObject.udise_code);
            $('#schoolName').text(staffObject.school_name);
            $('#appointmentDate').val(staffObject.date_of_joining);
            empNameDetails = staffObject.post_name ;
            $('#empNameDetails').html(empNameDetails);
            $('#fullNamep').text(staffObject.fullName || '');
            $('#mobilenumberp').text(staffObject.mobileNumber || '');

          
            let basicData = {
                                "institution_code" : staffObject.sanstha_code,
                                "institution_name" : staffObject.sanstha_name,
                                "udise_code" : staffObject.udise_code,
                                "school_name" : staffObject.school_name,
                                "staff_name" : staffObject.teacher_name,
                                "staff_type" : staffObject.post_type,
                                "post_name" : staffObject.post_name,
                                "aid_name" : staffObject.aid_name,
                                "email" : staffObject.email,
                                "mobile" : staffObject.mobile,
                                "pay_scale" : staffObject.pay_scale,
                                "subject_taught" : staffObject.subject_taught,
                                "medium" : staffObject.medium,
                                "fullName" : staffObject.fullName,
                                "mobilenumber" : staffObject.mobileNumber,

                            };
            $("#pl_basic_data").val(JSON.stringify(basicData));          
        }

        function activatePLStep(step) {

        console.log('Activating Step:', step);

        // Hide all steps
        $('#plStep1, #plStep2').addClass('d-none').hide();

        // Show selected step
        $('#plStep' + step).removeClass('d-none').show();

        // Scroll slider body to top
        $('#startApplicationPublishedSlider .slide-body').scrollTop(0);
    }

      $(document).on('click', '#plCategoryBackBtn', function () {
            activatePLStep(1);
        });



     $('#plFormStep1').on('submit', function(e) {

                e.preventDefault();

                    let selectedVacancies = [];

                    $('#plFormStep1 .row-select:checked').each(function () {

                        selectedVacancies.push({
                            id: $(this).val(),
                            school_level: $(this).data('school-level'),
                            school_name: $(this).data('school-name'),
                            udise_code: $(this).data('udise-code'),
                            post_name: $(this).data('post-name')
                        });

                    });


                    // No selection
                    if (selectedVacancies.length === 0) {
                        alert('कृपया किमान एक पद निवडा (Please select at least one post)');
                        return;
                    }

                 console.log('Selected Vacancies:', selectedVacancies);


                // Build second slide
                renderCategoryPublishedSlide(selectedVacancies);

                // Move Step 1 -> Step 2
                activatePLStep(2);

                return false;
            });


 function renderCategoryPublishedSlide(vacancies)
            {
                let html = '';

                $.each(vacancies, function (index, vacancy) {
                    const categoryCell = isMinoritySanstha ? '' : `
                        <td>
                            <select
                                class="form-select vacancy-published"
                                data-vacancy-id="${vacancy.id}"
                                data-school-level="${vacancy.school_level}">
                                <option value="">श्रेणी निवडा </option>
                                <option value="SC">SC</option>
                                <option value="ST">ST</option>
                                <option value="OBC">OBC</option>
                                <option value="VJNT">VJNT</option>
                                <option value="EWS">EWS </option>
                                <option value="SEBC">SEBC </option>
                                <option value="GENERAL">General</option>
                            </select>
                        </td>
                    `;

                    html += `
                        <tr data-vacancy-id="${vacancy.id}" data-school-level="${vacancy.school_level}">
                            <td class="vacancy-published111"
                                    data-vacancy-id="${vacancy.id}">${index + 1}</td>
                            <td>${vacancy.school_name}</td>
                            <td>${vacancy.udise_code}</td>
                            <td>${vacancy.post_name}</td> 
                            ${categoryCell}
                        </tr>
                    `;

                });

                $('#plSelectedVacancyList').html(html);          

            }


        $('#plFormStep2').submit(function(e) {
                e.preventDefault();

                let selectedData = [];
                let isValid = true;
                                

                $('#plSelectedVacancyList tr').each(function () {
                    const row = $(this);
                    const categorySelect = row.find('.vacancy-published');
                    const category = categorySelect.length ? categorySelect.val() : '';

                    if (!isMinoritySanstha && !category) {
                        isValid = false;
                        categorySelect.addClass('is-invalid');
                    } else {
                        categorySelect.removeClass('is-invalid');
                    }

                    selectedData.push({
                        vacancy_id: row.data('vacancy-id'),
                        category: category,
                        school_level: row.data('school-level')
                    });

                });

                if (!isValid) {
                    alert('Please select category for every vacancy.');
                    return false;
                }

                console.log('Final Data:', selectedData);
                                    
                submitVacancypublish(selectedData);

        });

        function submitVacancypublish(selectedData)
                {
                  
                let pl_remark = $('#pl_remark').val();
                const approvalLetterFile = $('#pladvApprovelFile')[0].files[0];
                const advertisementFile = $('#pladvertisementFile')[0].files[0];
                if (!approvalLetterFile) {
                    alert('कृपया जाहिरात मंजूरी पत्र अपलोड करा.');
                    return;
                }
                let formData = new FormData();

                    formData.append('post_advertisement_id',$('#pl_basic_data').val());
                    formData.append('school_level', selectedData[0].school_level);
                    formData.append('pladvApprovelFile', approvalLetterFile);
                    if (advertisementFile) {
                        formData.append('pladvertisementFile', advertisementFile);
                    }

                    selectedData.forEach(function (item, index) {
                        formData.append(
                            `vacancies[${index}][vacancy_id]`,
                            item.vacancy_id
                        );

                          formData.append(
                            `vacancies[${index}][category]`,
                            item.category
                        );
                    });

                    formData.append('remark',pl_remark);                   
                    formData.append('action','publish');              

                        // Debug
                        for (let pair of formData.entries()) {
                            console.log(pair[0], pair[1]);
                        }


                   $.ajax({
                        url: '<?php echo $this->Url->build(['prefix' => 'Recruit',"controller" => "Sanstha", "action" => "processVacacyPublish"]); ?>',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content') 
                        },
                        beforeSend: function () {
                            $('#plSubmitBtn_step6')
                                .prop('disabled', true)
                                .html(
                                    '<i class="fas fa-spinner fa-spin"></i> Saving...'
                                );

                        },
                        success: function(response) {
                            console.log(response);
                            //alert(response.message);
                            if(response.success){
                                ng2g_id = response.id;
                                alert(response.message);
                                if(response.success){
                                    location.reload();
                                }
                            }
                            // Handle success
                        },
                        error: function(xhr, status, error) {
                            let message = 'Unable to submit application.';

                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }

                            alert(message);
                            $('#plSubmitBtn_step6')
                                .prop('disabled', false)
                                .html('<i class="bi bi-send-check"></i> अर्ज सबमिट करा');

                        }
                    });




                }
    function showDiv(div) {
        const areaDiv = document.getElementById(div);
        areaDiv.style.display =  "block";
    }
    function hideDiv(div) {
        const areaDiv = document.getElementById(div);
        areaDiv.style.display =  "none";
    }      
    
    function showBtn(btn) {
        const areaBtn = document.getElementById(btn);
        areaBtn.style.display =  "block";
    } 
    function hideBtn(btn) {
        const areaBtn = document.getElementById(btn);
        areaBtn.style.display =  "none";
    } 
    function updateSmdetailsSubmitButton() {
        const hasYesAnswer = document.querySelector('input[name^="smdetails["][value="1"]:checked');
        if (hasYesAnswer) {
            hideBtn('saSubmitBtn_step6');
        } else {
            showBtn('saSubmitBtn_step6');
        }
    }

function calculateTotal() {

    let totalSanctioned = 0;
    let totalWorking = 0;
    let totalVacant = 0;

    document.querySelectorAll('#categoryTable tr').forEach(row => {

        let sanctionedInput = row.querySelector('.sanctioned');
        let workingInput = row.querySelector('.working');
        let vacantInput = row.querySelector('.vacant');

        if (!sanctionedInput || !workingInput || !vacantInput) return;

        let sanctioned = Number(sanctionedInput.value) || 0;
        let working = Number(workingInput.value) || 0;

        // रिक्त = मंजूर - कार्यरत
        let vacant = sanctioned - working;

        vacantInput.value = vacant;

        totalSanctioned += sanctioned;
        totalWorking += working;
        totalVacant += vacant;
    });

    document.getElementById('totalSanctioned').innerText = totalSanctioned;
    document.getElementById('totalWorking').innerText = totalWorking;
    document.getElementById('totalVacant').innerText = totalVacant;
}

document.addEventListener('input', function(e) {

    if (e.target.matches('.sanctioned, .working')) {
        calculateTotal();
    }

});

calculateTotal();


 $(document).on('click', '.startApplication-open-single-published', function () {       
            const caseId = $(this).data('id');
            let staffJson = $(this).attr('data-staffObject');   // raw JSON string
            let staffObject   = JSON.parse(staffJson)
            currentMode = $(this).attr('data-mode'); 
            currentAppId = staffObject.id; 
            //console.log(staffObject);
            currentStep = $(this).attr('app-step'); 
            
            if (currentStep < 2 || currentStep > 6) {
                currentStep = 1;
                
            }
            ng2g_id = staffObject.ng2g_id;

            ng2g_id = Number(ng2g_id);

            // handle NaN / null / empty
            if (!Number.isFinite(ng2g_id)) {
                ng2g_id = 0;
            }                        
            activatePLStep(currentStep);     
                     
            $('#sp_footerBox').show();
            $('#sp_footerMsgBox').hide();    

           $(document).trigger('startApplicationSinglePublished:openSlider', [caseId, staffObject]);
        });

        // Close slider
        $(document).on('click', '.startApplicationSinglePublished-close-slider', function () {
            $(document).trigger('startApplicationSinglePublished:closeSlider');
        });

        // Custom event handlers for Slider 2
        $(document).on('startApplicationSinglePublished:openSlider', function (e, caseId, staffObject) {
            loadSlDetails(caseId, staffObject);
            $('#startApplicationSinglePublishedSlider').addClass('open').attr('aria-hidden', 'false');
        });

        $(document).on('startApplicationSinglePublished:closeSlider', function () {
            activateSPStep(1);
            $('#startApplicationSinglePublishedSlider').removeClass('open').attr('aria-hidden', 'true');
        });

function loadSlDetails(caseId,staffObject) {
           
            $('#staffId').val(staffObject.id);
            $('#udiseNumber').text(staffObject.udise_code);
            $('#schoolName').text(staffObject.school_name);
            $('#appointmentDate').val(staffObject.date_of_joining);
            empNameDetails = staffObject.post_name ;
            $('#empNameDetails').html(empNameDetails);
            $('#fullNamep').text(staffObject.fullName || '');
            $('#mobilenumberp').text(staffObject.mobileNumber || '');

          
            let basicData = {
                                "institution_code" : staffObject.sanstha_code,
                                "institution_name" : staffObject.sanstha_name,
                                "udise_code" : staffObject.udise_code,
                                "school_name" : staffObject.school_name,
                                "staff_name" : staffObject.teacher_name,
                                "staff_type" : staffObject.post_type,
                                "post_name" : staffObject.post_name,
                                "aid_name" : staffObject.aid_name,
                                "email" : staffObject.email,
                                "mobile" : staffObject.mobile,
                                "pay_scale" : staffObject.pay_scale,
                                "subject_taught" : staffObject.subject_taught,
                                "medium" : staffObject.medium,
                                "fullName" : staffObject.fullName,
                                "mobilenumber" : staffObject.mobileNumber,

                            };
            $("#sp_basic_data").val(JSON.stringify(basicData));          
        }

         function activateSPStep(step) {

        console.log('Activating Step:', step);

        // Hide all steps
        $('#spStep1, #spStep2').addClass('d-none').hide();

        // Show selected step
        $('#spStep' + step).removeClass('d-none').show();

        // Scroll slider body to top
        $('#startApplicationSinglePublishedSlider .slide-body').scrollTop(0);
    }

      $(document).on('click', '#spCategoryBackBtn', function () {
            activateSPStep(1);
        });

      $(document).on('click', '.view-vacancy-details', function (event) {
            event.preventDefault();

            const vacancy = {
                id: $(this).data('vacancy-id'),
                school_level: $(this).data('school-level'),
                school_name: $(this).data('school-name'),
                udise_code: $(this).data('udise-code'),
                post_name: $(this).data('post-name')
            };

            renderCategorySPPublishedSlide([vacancy]);
            activateSPStep(2);
        });


     $('#spFormStep1').on('submit', function(e) {

                e.preventDefault();

                    let selectedVacancies = [];

                    $('#spFormStep1 .row-select:checked').each(function () {

                        selectedVacancies.push({
                            id: $(this).val(),
                            school_level: $(this).data('school-level'),
                            school_name: $(this).data('school-name'),
                            udise_code: $(this).data('udise-code'),
                            post_name: $(this).data('post-name')
                        });

                    });


                    // No selection
                    if (selectedVacancies.length === 0) {
                        alert('कृपया किमान एक पद निवडा (Please select at least one post)');
                        return;
                    }

                 console.log('Selected Vacancies:', selectedVacancies);


                // Build second slide
                renderCategorySPPublishedSlide(selectedVacancies);

                // Move Step 1 -> Step 2
                activateSPStep(2);

                return false;
            });


 function renderCategorySPPublishedSlide(vacancies)
            {
                let html = '';

                $.each(vacancies, function (index, vacancy) {

                    html += `
                        <tr>
                            <td class="vacancy-published111"
                                    data-vacancy-id="${vacancy.id}">${index + 1}</td>
                            <td>${vacancy.school_name}</td>
                            <td>${vacancy.udise_code}</td>
                            <td>${vacancy.post_name}</td> 
                             <td>
                                <select
                                    class="form-select vacancy-single-published"
                                    data-vacancy-id="${vacancy.id}"
                                    data-school-level="${vacancy.school_level}">

                                    <option value="">श्रेणी निवडा </option>
                                    <option value="SC">SC</option>
                                    <option value="ST">ST</option>
                                    <option value="OBC">OBC</option>
                                    <option value="VJNT">VJNT</option>
                                    <option value="EWS">EWS </option>
                                    <option value="GENERAL">General</option>
                                </select>
                            </td>                       
                        </tr>
                    `;

                });

                $('#spSelectedVacancyList').html(html);          

            }

    $('#spFormStep2').submit(function(e) {
                e.preventDefault();

                let selectedData = [];
                let isValid = true;
                                

                $('.vacancy-single-published').each(function () {

                    let vacancyId = $(this).data('vacancy-id');
                    let udiseCode = $(this).data('udise-code');   
                    let category = $(this).val();


                    if (!category) {

                        isValid = false;

                        $(this).addClass('is-invalid');

                    } else {

                        $(this).removeClass('is-invalid');

                    }


                        selectedData.push({
                            vacancy_id: vacancyId,
                            udise_code: udiseCode,
                            category: category,
                            school_level: $(this).data('school-level')
                            });           

                    

                });

                 if (!isValid) {

                    alert('Please select category for every vacancy.');

                    return false;
                }

                                  
                submitVacancySinglepublish(selectedData);

        });     
        
        
          function submitVacancySinglepublish(selectedData)
                {
                  
                let sp_remark = $('#sp_remark').val();
                let formData = new FormData();
                const approvalLetterFile = $('#spFormStep2 input[name="advApprovelFile"]')[0].files[0];
                const advertisementFile = $('#spFormStep2 input[name="advertisementFile"]')[0].files[0];

                if (!approvalLetterFile || !advertisementFile) {
                    alert('कृपया जाहिरात मंजूरी पत्र आणि जाहिरात PDF अपलोड करा.');
                    return;
                }

                    formData.append('post_advertisement_id',$('#sp_basic_data').val());
                    formData.append('school_level', selectedData[0].school_level);
                    formData.append('advApprovelFile', approvalLetterFile);
                    formData.append('advertisementFile', advertisementFile);

                    selectedData.forEach(function (item, index) {
                        formData.append(
                            `vacancies[${index}][vacancy_id]`,
                            item.vacancy_id
                        );

                          formData.append(
                            `vacancies[${index}][category]`,
                            item.category
                        );
                    });

                    formData.append('remarks',pl_remark);                   
                    formData.append('action','publish');              

                        // Debug
                        for (let pair of formData.entries()) {
                            console.log(pair[0], pair[1]);
                        }


                   $.ajax({
                        url: '<?php echo $this->Url->build(['prefix' => 'Recruit',"controller" => "Sanstha", "action" => "processVacacySinglePublish"]); ?>',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        headers: {
                            'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content') 
                        },
                        beforeSend: function () {
                            $('#spSubmitBtn_step6')
                                .prop('disabled', true)
                                .html(
                                    '<i class="fas fa-spinner fa-spin"></i> Saving...'
                                );

                        },
                        success: function(response) {
                            console.log(response);
                            //alert(response.message);
                            if(response.success){
                                ng2g_id = response.id;
                                alert(response.message);
                                if(response.success){
                                    location.reload();
                                }
                            }
                            // Handle success
                        },
                        error: function(xhr, status, error) {
                            let message = 'Unable to submit application.';

                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }

                            alert(message);
                            $('#spSubmitBtn_step6')
                                .prop('disabled', false)
                                .html('<i class="bi bi-send-check"></i> अर्ज सबमिट करा');

                        }
                    });




                }
</script>
