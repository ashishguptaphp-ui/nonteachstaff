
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
       grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 20px;
    

    .card {
        background: #ffffff;
        border-radius: 10px;
        padding: 10px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 10px;
        margin-left: 10px;
        margin-right: 10px;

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

    @media (max-width: 992px) {
      .dashboard {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 576px) {
      .dashboard {
        grid-template-columns: 1fr;
      }
    }
    }
    .school-card {
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
            padding: 20px;
       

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
</style>




      <div class="dashboard">

          <div class="card">
            <div class="info">
              <div class="title"><span class="icon schools">📄</span> एकूण जाहिराती</div>
              <div class="value"><?= h($advertisementStatusCounts['total'] ?? 0) ?></div>
            </div>
          </div>

          <div class="card">
            <div class="info">
              <div class="title"><span class="icon ngtog">⏳</span> प्रलंबित जाहिराती</div>
              <div class="value"><?= h($advertisementStatusCounts['pending'] ?? 0) ?></div>
            </div>
          </div>

          <div class="card">
            <div class="info">
              <div class="title"><span class="icon staffs">✅</span> मंजूर जाहिराती</div>
              <div class="value"><?= h($advertisementStatusCounts['approved'] ?? 0) ?></div>
            </div>
          </div>

          <div class="card">
            <div class="info">
              <div class="title"><span class="icon ngtog">❌</span> नामंजूर जाहिराती</div>
              <div class="value"><?= h($advertisementStatusCounts['rejected'] ?? 0) ?></div>
            </div>
          </div>

          <div class="card">
            <div class="info">
              <div class="title"><span class="icon staffs">🔄</span> पुनर्सादरीकरणासाठी आवश्यक जाहिराती</div>
              <div class="value"><?= h($advertisementStatusCounts['resubmission'] ?? 0) ?></div>
            </div>
          </div>

          <!--div class="card">
              <div class="info">
                  <div class="title"><span class="icon schools">🏫</span> Total Schools</div>                  
                  <div class="value"><?= $totalSchools ?></div>
                  <div class="staff-breakup">
                      Open/Active: <?= $openSchools ?> | Closed/In-active: <?= $closeSchools ?>
                  </div>
              </div>
          </div-->

          <!--<div class="card">
              <div class="info">
                  <div class="title">
                    <span class="icon staffs" style="background: #fff3cd;olor: #D4AF37; border: 2px solid #D4AF37;">👥</span> Total Staffs</div>
                  <div class="value"><?= $t_t ?></div>
                  <div class="staff-breakup">
                      Teaching: <?= $t_1 ?> | Non-Teaching: <?= $t_2 ?>
                  </div>
              </div>
              
          </div>-->
          <!--a href='<?php // $this->Url->build(["controller" => "District", "action" => "pendingIndividualApproval"]); ?>' style="text-decoration: none;">

            <div class="card">
                <div class="info">
                    <div class="title">
                      <span class="icon staffs" style="background: #fff3cd;olor: #D4AF37; border: 2px solid #D4AF37;">📊</span> 
                      Applications for Ng2G Individual Approval</div>
                    <div class="value"><?= $im_ng2gCount ?></div>
                  
                </div>
                
            </div>   
          </a-->       
          
          <!--a href='<?php // $this->Url->build(["controller" => "District", "action" => "ng2gTransfer"]); ?>' style="text-decoration: none;">


            <div class="card">
                <div class="info">
                    <div class="title"><span class="icon ngtog">🔁</span> Applications for Ng2G Transfer Applications</div>
                    <div class="value"> <?= $ng2gCount ?></div>
                </div>
                
            </div>
          </a-->

      </div>
      <!--
      <div class="container py-4">
        
        <div class="row g-4">

          <div class="col-md-6">
            <div class="card border-0 shadow-lg rounded-4 h-100">
              <div class="card-header text-white rounded-top-4" 
                  style="background: linear-gradient(135deg, #0056b3, #007bff);">
                <h6 class="mb-0">
                  <i class="bi bi-people-fill me-2"></i>Staff Distribution
                </h6>
              </div>

              <div class="card-body p-3">

                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Category</th>
                      <th class="text-center">Teaching</th>
                      <th class="text-center">Non-Teaching</th>
                      <th class="text-center">Total</th>
                    </tr>
                  </thead>
                  <tbody>

                    <tr>
                      <td>
                        <span class="badge bg-primary">Fully-Aided</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $full_1 ?></td>
                      <td class="text-center fw-semibold"><?= $full_2 ?></td>
                      <td class="text-center fw-bold text-primary"><?= $full_t ?></td>
                    </tr>

                    <tr>
                      <td>
                        <span class="badge bg-warning text-dark">Partially-Aided</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $part_1 ?></td>
                      <td class="text-center fw-semibold"><?= $part_2 ?></td>
                      <td class="text-center fw-bold text-warning"><?= $part_t ?></td>
                    </tr>

                    <tr>
                      <td>
                        <span class="badge bg-success">Self-Financed</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $self_1 ?></td>
                      <td class="text-center fw-semibold"><?= $self_2 ?></td>
                      <td class="text-center fw-bold text-success"><?= $self_t ?></td>
                    </tr>
                    <tr class="table-secondary">
                      <th>Total</th>
                      <th class="text-center"><?= $t_1 ?></th>
                      <th class="text-center"><?= $t_2 ?></th>
                      <th class="text-center"><?= $t_t ?></th>
                    </tr>

                  </tbody>
                </table>

              </div>
            </div>
          </div>

          <div class="col-md-6">
            <div class="card border-0 shadow-lg rounded-4 h-100">
              <div class="card-header text-white rounded-top-4"
                  style="background: linear-gradient(135deg, #6a11cb, #2575fc);">
                <h6 class="mb-0">
                  <i class="bi bi-check2-circle me-2"></i>Staff Information Update Progress
                </h6>
              </div>

              <div class="card-body p-3">

                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Status</th>
                      <th class="text-center">Teaching</th>
                      <th class="text-center">Non-Teaching</th>
                      <th class="text-center">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    
                    <tr>
                      <td>
                        <span class="badge bg-danger">Pending</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $us_p_1 ?></td>
                      <td class="text-center fw-semibold"><?= $us_p_2 ?></td>
                      <td class="text-center fw-bold text-danger"><?= $us_p_t ?></td>
                    </tr>
                    
                    <tr>
                      <td>
                        <span class="badge bg-warning text-dark">In Progress</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $us_in_1 ?></td>
                      <td class="text-center fw-semibold"><?= $us_in_2 ?></td>
                      <td class="text-center fw-bold text-warning"><?= $us_in_t ?></td>
                    </tr>

                    <tr>
                      <td>
                        <span class="badge bg-warning">Pending at Cluster Level</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $us_rfc_1 ?></td>
                      <td class="text-center fw-semibold"><?= $us_rfc_2 ?></td>
                      <td class="text-center fw-bold text-warning"><?= $us_rfc_t ?></td>
                    </tr>

                   


                    <tr>
                      <td>
                        <span class="badge bg-danger">Returned by Cluster</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $us_rc_1 ?></td>
                      <td class="text-center fw-semibold"><?= $us_rc_2 ?></td>
                      <td class="text-center fw-bold text-danger"><?= $us_rc_t ?></td>
                    </tr>

                    <tr>
                      <td>
                        <span class="badge bg-warning">Pending at Block Level</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $us_ac_1 ?></td>
                      <td class="text-center fw-semibold"><?= $us_ac_2 ?></td>
                      <td class="text-center fw-bold text-warning"><?= $us_ac_t ?></td>
                    </tr>

                    <tr>
                      <td>
                        <span class="badge bg-danger">Returned by Block</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $us_rb_1 ?></td>
                      <td class="text-center fw-semibold"><?= $us_rb_2 ?></td>
                      <td class="text-center fw-bold text-danger"><?= $us_rb_t ?></td>
                    </tr>

                    <tr>
                      <td>
                        <span class="badge bg-success">Verified</span>
                      </td>
                      <td class="text-center fw-semibold"><?= $us_ac_1 ?></td>
                      <td class="text-center fw-semibold"><?= $us_ac_2 ?></td>
                      <td class="text-center fw-bold text-success"><?= $us_ac_t ?></td>
                    </tr>

                    <tr class="table-secondary">
                      <th>Total</th>
                      <th class="text-center"><?= $us_1_t ?></th>
                      <th class="text-center"><?= $us_2_t ?></th>
                      <th class="text-center"><?= $us_t_t ?></th>
                    </tr>

                  </tbody>
                </table>

              </div>
            </div>
          </div>

         

        </div>
      </div>-->
     
<!--
<div class="school-card">
    <div class="card-header">
        <h2>Schools</h2>
        
    </div>

    <table>
        <thead>
            <tr>
                <th>UDISE Code</th>
                <th>School Name</th>
                <th>Contact No</th>
                <th>Email ID</th>
                <th>Classes Offered</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
           
            <?php 
                foreach ($schools as $s){
                  if($s->school_close=='NO'){
                    $csscls = 'active';
                    $status = 'Active';
                  }else{
                    $csscls = 'closed';
                    $status = 'Closed';
                  }
                  echo '<tr>
                                <td>'.$s->udise_code.'</td>
                                <td>'.$s->school_name.'</td>
                                <td>'.$s->mobile_number.'</td>
                                <td>'.$s->email_address.'</td>
                                <td>'.$s->lowest_class.' - '.$s->highest_class.'</td>
                                <td><span class="status '.$csscls.'">'.$status.'</span></td>
                            </tr>';
                }
            ?>

           
        </tbody>
    </table>
</div>-->
   

 
  <script>
    const filterTabs = document.querySelectorAll('#filterTabs .nav-link');
    const allCards = document.querySelectorAll('.teacher-card');

    filterTabs.forEach(tab => {
      tab.addEventListener('click', () => {
        const target = tab.dataset.bsTarget.replace('#', '');
        const targetPane = document.getElementById(target);

        // Clear previous content
        if (target !== 'all') {
          targetPane.innerHTML = '';
          allCards.forEach(card => {
            if (card.dataset.category.includes(target)) {
              const clone = card.cloneNode(true);
              targetPane.appendChild(clone);
            }
          });
        }
      });
    });
  </script>

  <script>
      function toggleLanguage() {
      const isEnglish = document.getElementById('title-en').style.display !== 'none';
      document.getElementById('title-en').style.display = isEnglish ? 'none' : 'block';
      document.getElementById('title-mr').style.display = isEnglish ? 'block' : 'none';
      document.getElementById('subtitle-en').style.display = isEnglish ? 'none' : 'block';
      document.getElementById('subtitle-mr').style.display = isEnglish ? 'block' : 'none';
    }
    function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
  }
  </script>
  



