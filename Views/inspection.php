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
$wh_name = isset($_SESSION['wh_name']) ? $_SESSION['wh_name'] : '';
$wh_id = isset($_SESSION['wh_id']) ? $_SESSION['wh_id'] : '';
$project_name = isset($_SESSION['project_name']) ? $_SESSION['project_name'] : '';

// Set timezone
date_default_timezone_set('Asia/Jakarta');
?>

<main>
    <header class="page-header page-header-compact page-header-light border-bottom bg-white mb-4">
        <div class="container-xl px-4">
            <div class="page-header-content">
                <div class="row align-items-center justify-content-between pt-3">
                    <div class="col-auto mb-3">
                        <!--<h1 class="page-header-title">-->
                        <!--    <div class="page-header-icon"><i data-feather="download"></i></div>-->
                        <!--    Manage Inbound-->
                        <!--</h1>-->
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
                
                <div class="card-header d-flex justify-content-between align-items-center">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#inspeksiModal">
                        <i data-feather="plus" style="width: 14px; height: 14px;"></i> Tambah Data
                    </button>
                    <button class="btn btn-success btn-sm" id="exportExcelInspection">
                        <i data-feather="file-text" style="width:14px; height:14px;"></i> Download Data
                    </button>
                </div>
            </div>
            <div class="card-body" style="overflow-x: auto;">
                <div class="card-body" style="overflow-x: auto;">
                    <div class="table-responsive" style="overflow-x: auto;">
                        <table class="table table-striped table-hover table-bordered compact-action" id="tabelInspeksi"
                            style="min-width: 100%; white-space: nowrap;">
                            <thead class="table-light">
                                 <tr class="table-header">
                                    <th style="width: 50px;"><strong>No</th>
                                    <th style="width: 150px;"><strong>Tanggal</strong></th>
                                    <th style="width: 150px;"><strong>Nama Driver</strong></th>
                                    <th style="width: 150px;"><strong>Region</strong></th>
                                    <th style="width: 250px;"><strong>No Polisi</strong></th>
                                    <th style="width: 250px;"><strong>Merk</th>
                                    <th style="width: 80px;"><strong>Type</th>
                                    <th style="width: 80px;"><strong>Model</strong></th>
                                    <th style="width: 120px;"><strong>Tahun Pembuatan</th>
                                    <th style="width: 120px;"><strong>Ban Stip</th>
                                    <th style="width: 120px;"><strong>Status Service</th>
                                    <th style="width: 120px;"><strong>Ban Depan Kiri</th>
                                    <th style="width: 120px;"><strong>Rekomendasi</th>
                                    <th style="width: 80px;"><strong>Action</th>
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
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
</main>

<!-- Modal Tambah Inspection -->
<div class="modal fade" id="inspeksiModal" tabindex="-1" aria-labelledby="inspeksiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="inspeksiModalLabel"><i class="fas fa-clipboard-check me-2"></i>
                    Form Inspeksi Kendaraan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="inspectionForm" action="modules/proses_input.php" method="POST">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Tekanan Ban</label>
                            <select name="tekanan_ban" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ban Depan (Kiri)</label>
                            <select name="ban_depan_kiri" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ban Depan (Kanan)</label>
                            <select name="ban_depan_kanan" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ban Belakang (Kiri)</label>
                            <select name="ban_belakang_kiri" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ban Belakang (Kanan)</label>
                            <select name="ban_belakang_kanan" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gantungan & Rantai Ban Stip</label>
                            <select name="gantungan_rantai_ban_stip" class="form-select" required>
                            
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ban Stip</label>
                            <select name="ban_stip" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Service Berkala</label>
                            <select name="service_berkala" class="form-select" required>                      
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Oli Power Steering</label>
                            <select name="oli_power_steering" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Oli Gardan</label>
                            <select name="oli_gardan" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Minyak Rem</label>
                            <select name="minyak_rem" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kondisi Battery & Air Accu</label>
                            <select name="kondisi_battery_air_accu" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tempratur & Air Radiator</label>
                            <select name="tempratur_air_radiator" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kanvas Kopling</label>
                            <select name="kanvas_kopling" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kanvas Rem</label>
                            <select name="kanvas_rem" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Dinamo Start</label>
                            <select name="dinamo_start" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Body Samping Kanan (Hidrolik)</label>
                            <select name="body_samping_kanan" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Body Samping Kiri (Hidrolik)</label>
                            <select name="body_samping_kiri" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Body Depan & Atas (Cabin, Kebocoran)</label>
                            <select name="body_depan" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Body Belakang (Engsel, Gembok)</label>
                            <select name="body_belakang" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kebersihan</label>
                            <select name="kebersihan" class="form-select" required>
                               
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lampu (Sein, Jauh,Dekat, Rem,Box,Cabin,Hazard)</label>
                            <select name="lampu" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Motor Wiper, Karet Wiper & Air Wiper</label>
                            <select name="wiper" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Dongkrak</label>
                            <select name="dongkrak" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kunci Roda</label>
                            <select name="kunci_roda" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Aspak</label>
                            <select name="aspak" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Safety Belt</label>
                            <select name="safety_belt" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Apar</label>
                            <select name="apar" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">P3K</label>
                            <select name="p3k" class="form-select" required>
                            
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Helm</label>
                            <select name="helm" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Rompi</label>
                            <select name="rompi" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Sepatu Safety</label>
                            <select name="sepatu" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Segitiga Pengaman</label>
                            <select name="segitiga" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SIM</label>
                            <select name="sim" class="form-select" required>
                               
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">STNK</label>
                            <select name="stnk" class="form-select" required>
                                
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">KIR</label>
                            <select name="kir" class="form-select" required>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">IBM</label>
                            <select name="ibm" class="form-select" required>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rekomendasi Isian</label>
                            <textarea name="rekomendasi" class="form-control" rows="3"
                                placeholder="Masukkan Catatan Anda..." style="border: 2px solid #000080;"
                                required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- Modal Detail Inspection -->
<div class="modal fade" id="detailInspeksiModal" tabindex="-1" aria-labelledby="detailInspeksiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="detailInspeksiModalLabel">
                    <i class="fas fa-clipboard-list me-2"></i> Detail Hasil Inspeksi Kendaraan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="detailInspectionContent">
                <!-- Data akan diisi via JavaScript -->
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Tutup
                </button>
            </div>
        </div>
    </div>
</div>