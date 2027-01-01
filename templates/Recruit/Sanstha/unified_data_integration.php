
<!-- Custom CSS for Colors and Gradients -->
<style>
  .bg-gradient-primary {
    background: linear-gradient(45deg, #007bff, #0056b3);
  }

  .bg-gradient-success {
    background: linear-gradient(45deg, #28a745, #1e7e34);
  }

  .bg-gradient-warning {
    background: linear-gradient(45deg, #ffc107, #e0a800);
  }

  .bg-gradient-info {
    background: linear-gradient(45deg, #17a2b8, #117a8b);
  }

  .bg-gradient-danger {
    background: linear-gradient(45deg, #dc3545, #bd2130);
  }

  .bg-gradient-secondary {
    background: linear-gradient(45deg, #6c757d, #343a40);
  }

  .bg-purple {
    background-color: #6f42c1;
  }

  .shadow-gradient {
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
    transition: all 0.3s ease-in-out;
  }

  .shadow-gradient:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
  }

  .card-header {
    font-weight: bold;
    font-size: 1rem;
    padding: 0.75rem 1rem;
    border-bottom: none;
    border-radius: 0.375rem 0.375rem 0 0;
  }
   .dashboard {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 20px;
    

    .card {
        background: #ffffff;
        border-radius: 10px;
        padding: 10px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .card .info {
        display: flex;
        flex-direction: column;
    }

    .card .title {
        font-size: 14px;
        color: #6c757d;
        margin-bottom: 8px;
        font-weight: 600;
    }

    .card .value {
        font-size: 30px;
        font-weight: 700;
        color: #212529;
    }

    .card .icon {
        font-size: 36px;
        padding: 5px;
        border-radius: 50%;
        color: #fff;
    }

    .schools { background: #0d6efd; }
    .staffs { background: #198754; }
    .ngtog { background: #fd7e14; }

    .staff-breakup {
        font-size: 13px;
        color: #555;
        margin-top: 5px;
    }
    }
    .school-card {
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
            padding: 10px;
       

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .card-header h2 {
            margin: 0;
            font-size: 20px;
            color: #2c3e50;
        }

        .search-box input {
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid #ccc;
            width: 220px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }

        thead {
            background: #2c7be5;
            color: #ffffff;
        }

        th, td {
            padding: 12px 10px;
            text-align: left;
            font-size: 14px;
        }

        th {
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }

        tbody tr {
            border-bottom: 1px solid #eaeaea;
        }

        tbody tr:hover {
            background: #f1f6ff;
        }

        .status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status.active {
            background: #e6f4ea;
            color: #137333;
        }

        .status.closed {
            background: #fdecea;
            color: #c5221f;
        }

        @media (max-width: 768px) {
            table {
                font-size: 12px;
            }

            .search-box input {
                width: 160px;
            }
        }
   }
   .data-sync-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #93989f, #4903ba);
    color: #ffffff;
    border: none;
    padding: 10px 18px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    }

    .data-sync-btn i {
        font-size: 12px;
    }

    .data-sync-btn:hover {
        background: linear-gradient(135deg, #0044cc, #002a80);
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    .data-sync-btn:active {
        transform: scale(0.98);
    }

    .data-sync-btn.hsc-api-btn {
        background: linear-gradient(135deg, #0f9b8e, #087f5b);
    }

    .data-sync-btn.hsc-api-btn:hover {
        background: linear-gradient(135deg, #087f5b, #055943);
    }
</style>

<div class="school-card" style="margin-bottom: 16px; display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">

    <div style="display: flex; gap: 8px;">
        <!--button type="button" class="data-sync-btn sync-nonteaching-working-post" data-prefix="P">
            <i class="fa-solid fa-arrows-rotate"></i>
            <span>Sync All Non-Teaching Working Posts (P)</span>
        </button-->
        <!--button type="button" class="data-sync-btn sync-nonteaching-working-post" data-prefix="S">
            <i class="fa-solid fa-arrows-rotate"></i>
            <span>Sync All Non-Teaching Working Posts (S)</span>
        </button-->
        <!--button type="button" class="data-sync-btn sync-nonteaching-working-post" data-prefix="HS">
            <i class="fa-solid fa-arrows-rotate"></i>
            <span>Sync All Non-Teaching Working Posts (HS)</span>
        </button-->
    </div>

    <span id="nonteaching-sync-message" role="status" aria-live="polite"></span>

</div>

<div class="school-card">
   

    <table>
        <thead>
            <tr>
                <th rowspan="2">S No.</th>
                <th rowspan="2">UDISE Code</th>
                <th rowspan="2">School Name</th>
                <th style="text-align:center;">Data Sync</th>
            </tr>
            
        </thead>
        <tbody>
            <?php  
            $idx =1;
           foreach ($schools as $s): ?>
                <tr>
                    <td><?= h($idx) ?>.</td>
                    <td><?= h($s->udise_code) ?></td>
                    <td><?= h($s->school_name) ?></td>
                    <td class="text-center">
                       <button type="button" class="data-sync-btn d-none"
                                data-udise="<?= h($s->udise_code) ?>"
                                data-mode="sanction"
                                data-id="sanction_<?= h($s->udise_code) ?>"
                                onclick="startSync(this)">
                            <i class="fa-solid fa-arrows-rotate"></i>
                            <span>SyncNow</span>
                        </button>
                        <!--button type="button" class="data-sync-btn"
                                data-udise="<?= h($s->udise_code) ?>"
                                data-mode="sanction"
                                data-id="sanction_<?= h($s->udise_code) ?>"
                                onclick="startSync(this)">
                            <i class="fa-solid fa-arrows-rotate"></i>
                            <span>SyncNow</span>
                        </button-->
                        <!--button type="button" class="data-sync-btn sync-sanctioned-posts mt-3"
                                data-school-code="<?= h($s->udise_code) ?>"
                                data-ac-year="2024-25"
                                data-prefix="S">
                            <i class="fa-solid fa-arrows-rotate"></i>
                            <span>Sync Sanctioned Posts (2024-25)(S)</span>
                        </button-->
                        <span class="sync-sanctioned-post-message d-block mt-1" role="status" aria-live="polite"></span>
                        <!--button type="button" class="data-sync-btn auto-sync-create-vacancies mt-3"
                                data-school-code="<?= h($s->udise_code) ?>"
                                data-ac-year="2025-26"
                                data-prefix="S">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                            <span>Auto Sync &amp; Create Vacant Posts (S)</span>
                        </button-->
                        <span class="auto-sync-create-vacancies-message d-block mt-1" role="status" aria-live="polite"></span>
                        <?php if ((int)($s->highest_class ?? 0) === 12): ?>
                            <!--button type="button" class="data-sync-btn auto-sync-create-vacancies hsc-api-btn mt-3"
                                    data-school-code="<?= h($s->udise_code) ?>"
                                    data-ac-year="2025-26"
                                    data-prefix="HS">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>Auto Sync &amp; Create Vacant Posts (HS)</span>
                            </button-->
                            <span class="auto-sync-create-vacancies-message d-block mt-1" role="status" aria-live="polite"></span>
                            <!--button type="button" class="data-sync-btn hsc-api-btn fetch-hsc-sanctioned-posts mt-3"
                                    data-school-code="<?= h($s->udise_code) ?>"
                                    data-ac-year="2025-26">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <span>Sync Sanctioned Posts (2025-26)(HS)</span>
                            </button-->
                            <span class="fetch-hsc-sanctioned-post-message d-block mt-1" role="status" aria-live="polite"></span>
                            <!--details class="fetch-hsc-sanctioned-post-response d-none mt-1 text-start">
                                <summary>View API response</summary>
                                <pre class="small text-wrap mb-0"></pre>
                            </details-->
                        <?php endif; ?>
                    </td>
                </tr>
            <?php $idx++; endforeach; ?>
        </tbody>
    </table>
</div>

  <script>
        $(document).ready(function() {

          $('.sync-nonteaching-working-post').on('click', function() {
            const button = this;
            const originalContent = button.innerHTML;
            const message = $('#nonteaching-sync-message');
            const prefix = button.getAttribute('data-prefix');

            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Syncing all data...';
            message.text('').removeClass('text-danger text-success');

            $.ajax({
              url: '<?= $this->Url->build(["prefix" => "Recruit", "controller" => "SansthaShalarth", "action" => "syncNonteachingWorkingPost"]); ?>',
              type: 'POST',
              contentType: 'application/json',
              dataType: 'json',
              headers: {
                'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content')
              },
              data: JSON.stringify({ prefix: prefix }),
              success: function(response) {
                const data = response.data || {};
                message.text(
                  response.message + ' (' +
                  (data.udise_count || 0) + ' UDISEs, ' +
                  (data.school_count || 0) + ' schools, ' +
                  (data.post_count || 0) + ' posts)'
                ).addClass('text-success');
              },
              error: function(xhr) {
                const response = xhr.responseJSON || {};
                const errorMessage = response.message || 'Unable to synchronize non-teaching working posts.';
                const errorDetail = response.error ? ' (' + response.error + ')' : '';
                message.text(errorMessage + errorDetail)
                  .addClass('text-danger');
              },
              complete: function() {
                button.disabled = false;
                button.innerHTML = originalContent;
              }
            });
          });

          $('.sync-sanctioned-posts').on('click', function() {
            const button = this;
            const originalContent = button.innerHTML;
            const message = $(button).siblings('.sync-sanctioned-post-message');
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Syncing...';
            message.text('').removeClass('text-danger text-success');

            $.ajax({
              url: '<?= $this->Url->build([
                "prefix" => "Recruit",
                "controller" => "SanchApi",
                "action" => "syncNonteachingSanctionedPosts"
              ]); ?>',
              type: 'POST',
              contentType: 'application/json',
              dataType: 'json',
              headers: {
                'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content')
              },
              data: JSON.stringify({
                school_code: button.getAttribute('data-school-code'),
                ac_year: button.getAttribute('data-ac-year')
              }),
              success: function(response) {
                const postCount = response.data ? response.data.post_count : 0;
                message.text(response.message + ' (' + postCount + ' posts)').addClass('text-success');
              },
              error: function(xhr) {
                const response = xhr.responseJSON || {};
                console.error('Error syncing sanctioned posts:', response);
                message.text(response.message || 'Unable to synchronize sanctioned posts.')
                  .addClass('text-danger');
              },
              complete: function() {
                button.disabled = false;
                button.innerHTML = originalContent;
              }
            });
          });

          $('.auto-sync-create-vacancies').on('click', async function() {
            const button = this;
            const originalContent = button.innerHTML;
            const schoolCode = button.getAttribute('data-school-code');
            const academicYear = button.getAttribute('data-ac-year');
            const prefix = button.getAttribute('data-prefix');
            const message = $(button).nextAll('.auto-sync-create-vacancies-message').first();
            const csrfToken = $('meta[name="csrfToken"]').attr('content');

            async function postJson(url, payload) {
              return $.ajax({
                url: url,
                type: 'POST',
                contentType: 'application/json',
                dataType: 'json',
                headers: { 'X-CSRF-Token': csrfToken },
                data: JSON.stringify(payload)
              });
            }

            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Syncing working posts (' + prefix + ')...';
            message.text('').removeClass('text-danger text-success');

            try {
              const workingResponse = await postJson(
                '<?= $this->Url->build([
                  "prefix" => "Recruit",
                  "controller" => "SansthaShalarth",
                  "action" => "syncNonteachingWorkingPost"
                ]); ?>',
                { prefix: prefix }
              );
              if (!workingResponse.success) {
                throw new Error(workingResponse.message || 'Working-post sync failed.');
              }

              button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Syncing sanctioned posts (' + prefix + ')...';
              const sanctionedResponse = await postJson(
                prefix === 'HS'
                  ? '<?= $this->Url->build([
                    "prefix" => "Recruit",
                    "controller" => "SanchApi",
                    "action" => "syncSanctionedPosts11To12"
                  ]); ?>'
                  : '<?= $this->Url->build([
                    "prefix" => "Recruit",
                    "controller" => "SanchApi",
                    "action" => "syncNonteachingSanctionedPosts"
                  ]); ?>',
                { school_code: schoolCode, ac_year: academicYear }
              );
              if (!sanctionedResponse.success) {
                throw new Error(sanctionedResponse.message || 'Sanctioned-post sync failed.');
              }

              button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Creating vacant posts (' + prefix + ')...';
              const createResponse = await postJson(
                '<?= $this->Url->build([
                  "prefix" => "Recruit",
                  "controller" => "Sanstha",
                  "action" => "createMissingNonteachingVacantPosts"
                ]); ?>',
                { school_code: schoolCode, ac_year: academicYear, prefix: prefix }
              );
              if (!createResponse.success) {
                throw new Error(createResponse.message || 'Vacant-post creation failed.');
              }

              const createdCount = createResponse.data
                ? createResponse.data.created_post_count
                : 0;
              message.text(
                'Sync completed. Created ' + createdCount + ' vacant post(s).'
              ).addClass('text-success');
            } catch (error) {
              const response = error.responseJSON || {};
              message.text(
                response.message || error.message || 'Automatic sync failed.'
              ).addClass('text-danger');
            } finally {
              button.disabled = false;
              button.innerHTML = originalContent;
            }
          });

          $('.fetch-hsc-sanctioned-posts').on('click', function() {
            const button = this;
            const originalContent = button.innerHTML;
            const cell = $(button).closest('td');
            const message = cell.find('.fetch-hsc-sanctioned-post-message');
            const responseDetails = cell.find('.fetch-hsc-sanctioned-post-response');

            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Loading...';
            message.text('').removeClass('text-danger text-success');
            responseDetails.addClass('d-none').find('pre').text('');

            $.ajax({
              url: '<?= $this->Url->build([
                "prefix" => "Recruit",
                "controller" => "SanchApi",
                "action" => "syncSanctionedPosts11To12"
              ]); ?>',
              type: 'POST',
              contentType: 'application/json',
              dataType: 'json',
              headers: {
                'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content')
              },
              data: JSON.stringify({
                school_code: button.getAttribute('data-school-code'),
                ac_year: button.getAttribute('data-ac-year')
              }),
              success: function(response) {
                message.text(response.message || 'Sanctioned-post response received.')
                  .addClass('text-success');
                responseDetails.find('pre').text(
                  JSON.stringify(response.api_response || {}, null, 2)
                );
                responseDetails.removeClass('d-none');
              },
              error: function(xhr) {
                const response = xhr.responseJSON || {};
                message.text(response.message || 'Unable to fetch higher-secondary sanctioned posts.')
                  .addClass('text-danger');
              },
              complete: function() {
                button.disabled = false;
                button.innerHTML = originalContent;
              }
            });
          });
          
          startSync = function (element) {            
            mode = element.getAttribute('data-mode');            
            
            if(mode=='sanction'){
              updateSanction(element.getAttribute('data-udise'),element)
              element.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Syncing...';
            }
          }

        
          updateSanction = function(udiseID, element) {


    let payload = {
        school_code: udiseID,
        ac_year: '2025-26',
        prefix: 'HS'
    };


    $.ajax({
        url: '<?= $this->Url->build(["controller" => "Sanstha", "action" => "createDummyData"]); ?>',
        type: 'POST',
        dataType: 'json',
        data: payload,


        headers: {
            'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content')
        },


        beforeSend: function() {
            $('#responseMessage').html(
                '<span class="text-info">' +
                '<div class="d-flex align-items-center">' +
                '<div class="spinner-border spinner-border-sm me-2"></div>' +
                '<span>Processing...</span>' +
                '</div></span>'
            );
        },


        success: function(response) {


            if (!response.success) {
                element.innerHTML =
                    '<i class="fa-solid fa-circle-xmark text-danger"></i>' +
                    '<span class="text-danger">' + response.message + '</span>';
                return;
            }


            const vacancyCount = Number(
                response.data?.created_post_count || 0
            );


            element.innerHTML =
                '<i class="fa-solid fa-check-circle text-success"></i>' +
                '<span class="text-success">Successful (' +
                vacancyCount + ' posts created).</span>';


            $('#responseMessage').html(
                '<span class="text-success">' +
                response.message +
                '</span>'
            );
        },


        error: function(xhr) {


            if (xhr.status === 401) {
                window.location.href = '/recruit/login';
                return;
            }


            let msg = 'Unexpected error';


            try {
                const json = JSON.parse(xhr.responseText);
                msg = json.message || json.title || xhr.statusText;
            } catch(e) {
                msg = xhr.statusText;
            }


            element.innerHTML =
                '<i class="fa-solid fa-circle-exclamation text-warning"></i>' +
                '<span class="text-warning">Error!</span>';


            $('#responseMessage').html(
                '<span class="text-danger">Error: ' + msg + '</span>'
            );
        }
    });
};

          updateSanction123 = function(udiseID,element){
              let payload = {};
              
              payload['school_id'] = udiseID;//'02111100002';
              payload['_Token'] = 'ZGVlcGFraHBhdGlsMzAwODE5ODA=';
              

              console.log(JSON.stringify(payload, null, 2));           
              $.ajax({
                  url: '<?= $this->Url->build(["controller" => "Sanstha", "action" => "updateSanchWorkingData"]); ?>',
                  type: 'POST',
                  contentType: 'application/json', 
                  dataType: 'json',                
                  headers: {
                      'X-CSRF-Token': $('meta[name="csrfToken"]').attr('content') 
                  },
                  data: JSON.stringify(payload),
                  beforeSend: function() {
                      $('#responseMessage').html('<span class="text-info"><div class="text-info d-flex align-items-center"><div class="spinner-border spinner-border-sm me-2" role="status"></div><span>Processing...</span></div></span>');
                  },
                  success: function(response) {
                    if(response.response.status=='error'){
                         element.innerHTML = '<i class="fa-solid fa-circle-xmark text-danger"></i><span class="text-danger">Sync Error</span>';
                     //alert("Data syn successfully!")
                        //alert(response.response.message);
                    }else{
                         const vacancyCount = Number(response.response.vacancyCount || 0);
                         if (vacancyCount > 0) {
                             const vacancyLabel = vacancyCount === 1 ? 'vacancy' : 'vacancies';
                             element.innerHTML = '<i class="fa-solid fa-check-circle text-info"></i> <span class="text-info">Successful (' + vacancyCount + ' ' + vacancyLabel + ').</span>';
                         } else {
                             element.innerHTML = '<i class="fa-solid fa-circle-info text-info"></i> <span class="text-info">No vacancies found.</span>';
                         }
                     //alert("Data syn successfully!")
                    }
                     
                    
                      
                  },           
                  error: function(xhr) {
                      if (xhr.status === 401) { window.location.href = "/recruit/login";}
                      $('#processingModal').hide();
                      let msg = "Unexpected error";
                      try {
                          const json = JSON.parse(xhr.responseText);
                          msg = json.message || xhr.statusText;
                      } catch(e) {
                          msg = xhr.statusText;
                      }
                      element.innerHTML = '<i class="fa-solid fa-circle-exclamation text-warning"></i> <span class="text-warning">Error!</span>';
                      $('#responseMessage').html('<span class="text-danger">Error: ' + msg + '</span>');
                      $('#submitBtn').show();
                  }
              }); 
            }

           
        }); 
  </script>
  



