 <div class="d-flex flex-wrap gap-2">
            <a
                class="btn btn-outline-secondary"
                href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'notAvailableVacantPosts']) ?>"
            >
                आधी नोंद केलेली पदे
            </a>
          
            <a
                class="btn btn-outline-warning"
                href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'unqualifiedAdvertisements']) ?>"
            >
                स्तर निवडलेली नसलेली जाहिरात
            </a>


            <a class="btn btn-outline-warning " href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'postAdvertisementAuditLogs']); ?>">
              Advertisement Audit Logs
            </a>
         

   
            <a class="btn btn-outline-info " href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'staffOnboardApplicationLogs']); ?>">
              Staff Onboarding Logs
            </a>
     
               <a class="btn btn-outline-success " href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'nonteachingDataCheck']); ?>">
              Non-teaching Data Check
            </a>
             <a class="btn btn-outline-success " href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'sansthaSchoolApplications']); ?>">
              sanstha-school-applications
            </a>
            <a class="btn btn-outline-primary" href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'DistrictClerk', 'action' => 'sansthaData']); ?>">
              सर्व संस्था माहिती
            </a>

         
         
        </div>