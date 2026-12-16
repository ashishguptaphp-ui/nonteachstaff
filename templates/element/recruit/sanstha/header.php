<header class="bg-primary text-white shadow-sm fixed-top" style="border: 3px solid #537895;">
  <div class="container-fluid d-flex justify-content-between align-items-center py-2 px-3">
    <div class="d-flex align-items-center">
      <button class="btn btn-link text-white me-2 d-lg-none" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
      </button>
      <img src="https://edustaff.maharashtra.gov.in/images/logo.png" alt="Maha Logo" height="50" class="me-2">
      <img src="https://edustaff.maharashtra.gov.in/images/right_edu.png" alt="RTE Logo" height="50" class="me-2">
      <img src="https://edustaff.maharashtra.gov.in/images/emb.png" alt="Emblem" height="50" class="me-3">
      <div class="brand-title d-none d-md-block">
        <p>School Education and Sports Department</p>
        <p>Government of Maharashtra</p>
      </div>
    </div>

    <div>
      <span class="text-light me-2" style="font-size:13px;padding-bottom:5px;float:right;">
        <?php if (!empty($sanstha) && !empty($user)): ?>
          Welcome, <strong><?= h($sanstha['name']) ?></strong> [<strong><?= h($user['username']) ?></strong>]
        <?php endif; ?>
      </span>
    </div>
  </div>
</header>

<?php
$currentController = $this->getRequest()->getParam('controller');
$currentAction = $this->getRequest()->getParam('action');
$currentPrefix = $this->getRequest()->getParam('prefix');

function isActiveMenu($controller, $action, $currentController, $currentAction, $currentPrefix = null)
{
    return (
        $currentPrefix === 'Recruit' &&
        $currentController === $controller &&
        $currentAction === $action
    ) ? 'active' : '';
}
?>


<!-- ✅ NAVBAR -->
<style>
  .sanstha-navbar .navbar-nav {
    flex-wrap: wrap;
    gap: 0.15rem 0.25rem;
    width: 100%;
  }

  .sanstha-navbar .nav-link {
    white-space: nowrap;
    padding-left: 0.65rem;
    padding-right: 0.65rem;
  }

  .sanstha-navbar .logout-item {
    margin-left: auto;
  }

  @media (min-width: 1400px) {
    .sanstha-navbar .navbar-nav {
      align-items: center;
    }
  }
</style>

<nav class="navbar navbar-expand navbar-dark bg-dark sanstha-navbar">
  <div class="container-fluid">
    <div class="navbar-collapse">
      <ul class="navbar-nav w-100">

        <li class="nav-item">
          <a class="nav-link <?= isActiveMenu(
              'Sanstha',
              'dashboard',
              $currentController,
              $currentAction,
              $currentPrefix
          ) ?>" href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'dashboard']); ?>"><i class="fas fa-chart-line me-1"></i> डॅशबोर्ड</a>
        </li>

         

        <li class="nav-item">
         <a class="nav-link <?= isActiveMenu(
            'Sanstha',
            'unifiedDataIntegrationSync',
            $currentController,
            $currentAction,
            $currentPrefix
           ) ?>" href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'unifiedDataIntegrationSync']); ?>">🚀 डेटा एकत्रीकरण</a>
        </li>

        <li class="nav-item">
         <a class="nav-link <?= isActiveMenu(
            'Sanstha',
            'postSummary',
            $currentController,
            $currentAction,
            $currentPrefix
           ) ?>" href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'postSummary']); ?>">🚀 पोस्ट सारांश</a>
        </li>

        <!--li class="nav-item">
            <a class="nav-link <?= isActiveMenu(
                'Sanstha',
                'nonteachingWorkingPosts',
                $currentController,
                $currentAction,
                $currentPrefix
            ) ?>" href="<?= $this->Url->build([
                'prefix' => 'Recruit',
                'controller' => 'Sanstha',
                'action' => 'nonteachingWorkingPosts'
            ]); ?>">
            📚कार्यरत पोस्ट</a>
          </li-->

        <!--li class="nav-item">
          <a class="nav-link <?= isActiveMenu(
              'Sanstha',
              'nonteachingSanctionedPosts',
              $currentController,
              $currentAction,
              $currentPrefix
          ) ?>" href="<?= $this->Url->build([
              'prefix' => 'Recruit',
              'controller' => 'Sanstha',
              'action' => 'nonteachingSanctionedPosts'
          ]); ?>">📋 मंजूर पदे</a>
        </li-->

        <!--li class="nav-item">
          <a class="nav-link <?= isActiveMenu(
              'Sanstha',
              'schoolPostStrength',
              $currentController,
              $currentAction,
              $currentPrefix
          ) ?>" href="<?= $this->Url->build([
              'prefix' => 'Recruit',
              'controller' => 'Sanstha',
              'action' => 'schoolPostStrength'
          ]); ?>">📊 पद स्थिती</a>
        </li-->

        <li class="nav-item">
         <a class="nav-link <?= isActiveMenu(
            'Sanstha',
            'advertisementVacantPostList',
            $currentController,
            $currentAction,
            $currentPrefix
           ) ?>" href="<?= $this->Url->build(['prefix' => 'Recruit', 'controller' => 'Sanstha', 'action' => 'advertisementVacantPostList']); ?>"><i class="fas fa-users me-1"></i> रिक्त पद</a>
        </li>

         <li class="nav-item">
            <a class="nav-link <?= isActiveMenu(
              'Sanstha',
              'advertisementList',
              $currentController,
              $currentAction,
              $currentPrefix
               ) ?>" href="<?= $this->Url->build(['prefix' => 'Recruit',"controller" => "Sanstha", "action" => "advertisementList"]); ?>"><i class="fas fa-users me-1"></i> जाहिरात मान्यता</a>
         </li>

          
         <li class="nav-item">
            <a class="nav-link <?= isActiveMenu(
                  'Sanstha',
                  'staffSeniorityList',
                  $currentController,
                  $currentAction,
                  $currentPrefix
              ) ?>" href="<?= $this->Url->build(['prefix' => 'Recruit',"controller" => "Sanstha", "action" => "staffSeniorityList"]); ?>"><i class="fas fa-users me-1"></i> वैयक्तिक मान्यता</a>
          </li>

         <li class="nav-item">
          <a class="nav-link <?= isActiveMenu(
              'Sanstha',
              'shalarthRecognitionList',
              $currentController,
              $currentAction,
              $currentPrefix
          ) ?>" href="<?= $this->Url->build([
              'prefix' => 'Recruit',
              'controller' => 'Sanstha',
              'action' => 'shalarthRecognitionList'
          ]); ?>">📊 शालार्थ मान्यता</a>
        </li>

        <li class="nav-item logout-item">
          <a class="nav-link text-warning" href="<?= $this->Url->build(['controller' => 'Recruit', 'action' => 'logout']); ?>">
            <i class="fas fa-sign-out-alt me-1"></i> बाहेर पडा (Logout)
          </a>
        </li>

      </ul>
    </div>
  </div>
</nav>