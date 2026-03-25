<div id="layoutSidenav">
  <div id="layoutSidenav_nav">
    <nav class="sidenav shadow-right sidenav-light">
      <div class="sidenav-menu">
        <div class="nav accordion" id="accordionSidenav">


          <!-- INVENTORY -->
          <div class="sidenav-menu-heading">Inspection</div>

          <!-- Dashboard -->
          <a class="nav-link active spa-link" href="#" data-page="dashboard">
            <div class="nav-link-icon"><i data-feather="activity"></i></div>
            Dashboard
          </a>
          
          <div class="sidenav-menu-heading">Main Menu</div>

          <a class="nav-link spa-link" href="#" data-page="inspection">
            <div class="nav-link-icon"><i data-feather="truck"></i></div>
            Inspections
          </a>
          <a class="nav-link spa-link" href="#" data-page="service_unit">
            <div class="nav-link-icon"><i data-feather="tool"></i></div>
            Service
          </a>

          <?php
          if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
          ?>
          <div class="sidenav-menu-heading">General Setting</div>
          <a class="nav-link collapsed" href="javascript:void(0);" data-bs-toggle="collapse"
            data-bs-target="#collapseFlows" aria-expanded="false" aria-controls="collapseFlows">
            <div class="nav-link-icon"><i data-feather="settings"></i></div>
           Settings
            <div class="sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
          </a>

          <div class="collapse" id="collapseFlows" data-bs-parent="#accordionSidenav">
            <nav class="sidenav-menu-nested nav">
              <a class="nav-link" href="#" data-page="asset_vehicle">
                <div class="nav-link-icon"><i data-feather="truck"></i></div>
                Assets Vehicle
              </a>
              <a class="nav-link spa-link" href="#" data-page="UserSetting">
                <div class="nav-link-icon"><i data-feather="users"></i></div>
                User Setting
              </a>
              <a class="nav-link spa-link" href="#" data-page="NotificationMail">
                <div class="nav-link-icon"><i data-feather="mail"></i></div>
                Email Recipients
              </a>
              <a class="nav-link spa-link" href="#" data-page="master_parts">
                <div class="nav-link-icon"><i data-feather="box"></i></div>
                Manage Master Spareparts
              </a>
            </nav>
          </div>
           <?php
          }
          ?>


          <!-- LOG -->
          <div class="sidenav-menu-heading">LOG</div>
          <a class="nav-link spa-link" href="#" data-page="UploadLogStatus">
            <div class="nav-link-icon"><i data-feather="upload"></i></div>
            Bulk Upload Log
          </a>

        </div>
      </div>
    </nav>
  </div>

  <div id="layoutSidenav_content">