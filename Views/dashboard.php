<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    header("Location: ../login?message=session_expired");
    exit();
}

// Ambil semua region dari database
$wh_options = '';
include '../php/config.php'; // Koneksi database
$query = "SELECT DISTINCT region FROM register_unit WHERE region IS NOT NULL ORDER BY region ASC";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $wh_options .= '<option value="' . htmlspecialchars($row['region']) . '">' . htmlspecialchars($row['region']) . '</option>';
}
$stmt->close();
$conn->close();
?>

<div class="container-fluid px-6">
    
    <div class="mb-4">
        <label for="whFilter" class="form-label fw-bold">Select Region:</label>
        <select id="whFilter" class="form-select" style="width: 300px;">
            <option value="">All Regions</option>
            <?php echo $wh_options; ?>
        </select>
    </div>
    
    <!-- Content Row - Summary Cards -->
    <div class="row">
        <!-- Total Unit -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Unit</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="totalUnit">0</div>
                        </div>
                        <div class="col-auto">
                            <i data-feather="truck" class="feather-2x text-primary-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Kir Active -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Kir Active</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="kirActive">0</div>
                        </div>
                        <div class="col-auto">
                            <i data-feather="check-circle" class="feather-2x text-success-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- STNK Active -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                STNK Active</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="stnkActive">0</div>
                        </div>
                        <div class="col-auto">
                            <i data-feather="file-text" class="feather-2x text-warning-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tax Active -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Tax Active</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="taxActive">0</div>
                        </div>
                        <div class="col-auto">
                            <i data-feather="dollar-sign" class="feather-2x text-info-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Kir In-Active -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Kir In-Active</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="kirInactive">0</div>
                        </div>
                        <div class="col-auto">
                            <i data-feather="x-circle" class="feather-2x text-danger-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- STNK In-Active -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                STNK In-Active</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="stnkInactive">0</div>
                        </div>
                        <div class="col-auto">
                            <i data-feather="alert-circle" class="feather-2x text-danger-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tax In-Active -->
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Tax In-Active</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="taxInactive">0</div>
                        </div>
                        <div class="col-auto">
                            <i data-feather="alert-triangle" class="feather-2x text-danger-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="row">
        <!-- Bar Chart -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Vehicle Overview by Region</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area" style="height: 400px;">
                        <canvas id="inventoryChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Pie Chart -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Inactive Documents</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-4 pb-2" style="height: 300px;">
                        <canvas id="stockPieChart"></canvas>
                    </div>
                    <div class="mt-4 text-center small">
                        <span class="mr-2">
                            <i class="fas fa-circle text-danger"></i> Kir In-Active
                        </span>
                        <span class="mr-2">
                            <i class="fas fa-circle text-warning"></i> STNK In-Active
                        </span>
                        <span class="mr-2">
                            <i class="fas fa-circle text-info"></i> Tax In-Active
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>