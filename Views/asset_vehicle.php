<?php
// CRITICAL: Pastikan session_start() ada di awal
session_start();

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    exit('Unauthorized');
}

// Refresh last_activity
$_SESSION['last_activity'] = time();

// Ambil data dari session
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'user';
$region = isset($_SESSION['region']) ? $_SESSION['region'] : '';

// Set timezone
date_default_timezone_set('Asia/Jakarta');
?>

<main>
    <header class="page-header page-header-compact page-header-light border-bottom bg-white mb-4">
        <div class="container-xl px-4">
            <div class="page-header-content">
                <div class="row align-items-center justify-content-between pt-3">
                    <div class="col-auto mb-3">

                    </div>
                    
                    <div class="col-12 col-xl-auto mb-3">
                    <button class="btn btn-sm btn-light text-primary active me-2" id="dayBtn"></button>
                    <button class="btn btn-sm btn-light text-primary me-2" id="monthBtn"></button>
                    <button class="btn btn-sm btn-light text-primary" id="yearBtn"></button>
                    <button class="btn btn-sm btn-light text-primary" id="timeBtn"></button>
                </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main page content-->
    <div class="container-fluid px-4 mt-4">
        <div class="card mb-4">
            <div class="card-header">
                Table Assets Vehicle
                <div class="float-end">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#unitModal">
                        <i data-feather="plus" style="width: 14px; height: 14px;"></i> Add New Vehicle
                    </button>
                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#bulkUploadModal">
                        <i data-feather="upload" style="width: 14px; height: 14px;"></i> Bulk Upload
                    </button>
                    <button class="btn btn-success btn-sm" id="exportExcelunit">
                        <i data-feather="file-text" style="width:14px; height:14px;"></i> Export Excel
                    </button>
                </div>
            </div>
            <div class="card-body" style="overflow-x: auto;">
                <div class="table-responsive" style="overflow-x: auto;">
                    <table class="table table-striped table-hover table-bordered compact-action" id="tabelunit"
                        style="min-width: 100%; white-space: nowrap;">
                        <thead class="table-light">
                            <tr class="table-header">
                                <th style="width: 50px;"><strong>No</th>
                                <th style="width: 250px;"><strong>Plate Number</strong></th>
                                <th style="width: 250px;"><strong>Merk</th>
                                <th style="width: 250px;"><strong>Vehicle Type</th>
                                <th style="width: 250px;"><strong>Model</strong></th>
                                <th style="width: 150px;"><strong>year of manufacture</th>
                                <th style="width: 120px;"><strong>Service Interval KM</th>
                                <th style="width: 250px;"><strong>region Vehicle</th>
                                <th style="width: 120px;"><strong>Date KIR</th>
                                <th style="width: 120px;"><strong>Status KIR</th>
                                <th style="width: 120px;"><strong>Date STNK</th>
                                <th style="width: 120px;"><strong>Status STNK</th>
                                <th style="width: 120px;"><strong>Date Tax</th>
                                <th style="width: 120px;"><strong>Status Tax</th>
                                <th style="width: 120px;"><strong>Vehicle Status</th>
                                <th style="width: 120px;"><strong>Vehicle Note</th>
                                <th style="width: 100px;"><strong>Action</th>
                            </tr>
                            <tr class="table-search">
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th class="action-column"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>


<!-- Modal Tambah Kendaraan -->
<div class="modal fade" id="unitModal" tabindex="-1" aria-labelledby="unitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="unitModalLabel">Tambah Kendaraan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="unitForm" action="php/proses_add_vehicle.php" method="POST">
                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Nopol</label>
                            <input type="text" name="nopol" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Merk</label>
                            <input type="text" name="merk" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Type</label>
                            <input type="text" name="type" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Model</label>
                            <input type="text" name="model" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tahun Pembuatan</label>
                            <input type="number" name="tahun_pembuatan" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">region Unit</label>
                            <input type="text" name="region" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Service Interval KM</label>
                            <input type="number" name="service_interval_km" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">KIR Exp Date</label>
                            <input type="date" name="date_kir" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">STNK Exp Date</label>
                            <input type="date" name="date_stnk" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Tax Exp Date</label>
                            <input type="date" name="date_tax" class="form-control" required>
                        </div>

                    </div>

                    <div class="modal-footer mt-3">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Data</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<!-- Modal Bulk Upload -->
<div class="modal fade" id="bulkUploadModal" tabindex="-1" aria-labelledby="bulkUploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bulkUploadModalLabel">Bulk Upload Master unit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="bulkUploadForm" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Unggah File Excel</label>
                        <input type="file" name="excel_file" class="form-control" accept=".xlsx,.xls" required>
                        <small class="form-text text-muted">
                            Format Excel: Kolom harus berisi Nopol, merk, type, model , tahun_pembuatan (urutan wajib).
                            <a href="modules/export_template.php" target="_blank">Unduh template Excel</a>.
                        </small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Unggah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Vehicle -->
<div class="modal fade" id="editunitModal" tabindex="-1" aria-labelledby="editunitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editunitModalLabel">Edit Master unit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editunitForm" method="POST">
                    <input type="hidden" name="id" id="edit_id">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Nopol</label>
                            <input type="text" name="nopol" id="edit_nopol" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Merk</label>
                            <input type="text" name="merk" id="edit_merk" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Type</label>
                            <input type="text" name="type" id="edit_type" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Model</label>
                            <input type="text" name="model" id="edit_model" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tahun Pembuatan</label>
                            <input type="number" name="tahun_pembuatan" id="edit_tahun_pembuatan" class="form-control"
                                required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">region</label>
                            <input type="text" name="region" id="edit_region" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Service Interval KM</label>
                            <input type="number" name="service_interval_km" id="edit_service_interval_km" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">KIR Exp Date</label>
                            <input type="date" name="date_kir" id="edit_date_kir" class="form-control">
                        </div>
    
                        <div class="col-md-4">
                            <label class="form-label">STNK Exp Date</label>
                            <input type="date" name="date_stnk" id="edit_date_stnk" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Tax (Pajak) Exp Date</label>
                            <input type="date" name="date_tax" id="edit_date_tax" class="form-control" required>
                        </div>
                        

                    </div>

                    <div class="modal-footer mt-3">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Update Data</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<!-- Modal untuk Input Remark saat Set Inactive -->
<div class="modal fade" id="inactiveRemarkModal" tabindex="-1" aria-labelledby="inactiveRemarkModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="inactiveRemarkModalLabel">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    Set Vehicle Inactive
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="inactiveRemarkForm">
                <div class="modal-body">
                    <input type="hidden" id="inactiveVehicleId" name="id">
                    
                    <div class="alert alert-warning" role="alert">
                        <i class="fas fa-info-circle me-2"></i>
                        Anda akan mengubah status vehicle <strong id="inactiveVehicleNopol"></strong> menjadi <strong>INACTIVE</strong>.
                    </div>
                    
                    <div class="mb-3">
                        <label for="inactiveRemark" class="form-label">
                            Remark / Alasan <span class="text-danger">*</span>
                        </label>
                        <textarea 
                            class="form-control" 
                            id="inactiveRemark" 
                            name="remark" 
                            rows="4" 
                            placeholder="Masukkan alasan mengapa vehicle ini di-set inactive..."
                            required></textarea>
                        <small class="text-muted">Contoh: Vehicle rusak berat, Vehicle dijual, Dalam perbaikan jangka panjang, dll.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-check me-1"></i> Set Inactive
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>