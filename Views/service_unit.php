<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    exit('Unauthorized');
}
$_SESSION['last_activity'] = time();
date_default_timezone_set('Asia/Jakarta');
?>

<main>
    <header class="page-header page-header-compact page-header-light border-bottom bg-white mb-4">
        <div class="container-xl px-4">
            <div class="row align-items-center justify-content-between pt-3">
                <div class="col-auto mb-3">
                    <h1 class="page-header-title">
                        <div class="page-header-icon"></div>
                        Service & Maintenance Kendaraan
                    </h1>
                </div>
                <div class="col-12 col-xl-auto mb-3 text-end">
                    <!-- TOMBOL MODAL DIKEMBALIKAN DI SINI! -->
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#serviceBerkalaModal">
                        <i data-feather="plus" style="width: 14px; height: 14px;"></i> Service Berkala
                    </button>
                    <button class="btn btn-info btn-sm text-white" data-bs-toggle="modal" data-bs-target="#pergantianPartModal">
                        <i data-feather="plus" style="width: 14px; height: 14px;"></i> Pergantian Part
                    </button>
                </div>
            </div>
        </div>
    </header>

    <div class="container-fluid px-4 mt-4">

        <!-- NAV TABS DI LUAR CARD — SAMA PERSIS STOCKDETAILS -->
        <ul class="nav nav-tabs mb-3" id="serviceTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="riwayat-tab" data-bs-toggle="tab" data-bs-target="#riwayat" type="button">
                    <i class="fas fa-history"></i> Riwayat Semua
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="service-berkala-tab" data-bs-toggle="tab" data-bs-target="#serviceBerkala" type="button">
                    <i class="fas fa-calendar-check"></i> Report Service Berkala
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pergantian-part-tab" data-bs-toggle="tab" data-bs-target="#pergantianPart" type="button">
                    <i class="fas fa-wrench"></i> Report Pergantian Part
                </button>
            </li>
        </ul>

        <div class="tab-content" id="serviceTabContent">

            <!-- TAB 1: RIWAYAT SEMUA -->
            <div class="tab-pane fade show active" id="riwayat" role="tabpanel">
                <div class="card mb-4">
                    <div class="card-header">
                        Riwayat Semua Service & Pergantian Part
                        <div class="float-end">
                            <button class="btn btn-success btn-sm" id="exportExcelService">
                                <i data-feather="file-text" style="width:14px; height:14px;"></i> Export Excel
                            </button>
                        </div>
                    </div>
                    <div class="card-body" style="overflow-x: auto;">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered compact-action" id="tabelService" style="min-width: 100%; white-space: nowrap;">
                                <thead class="table-light">
                                    <tr class="table-header">
                                        <th>No</th>
                                        <th>No TransAction</th>
                                        <th>Tanggal</th>
                                        <th>Nopol</th>
                                        <th>Jenis</th>
                                        <th>Odometer</th>
                                        <th>Part</th>
                                        <th>Qty</th>
                                        <th>UoM</th>
                                        <th>Catatan</th>
                                        <th>Action</th>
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
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: REPORT SERVICE BERKALA -->
            <div class="tab-pane fade" id="serviceBerkala" role="tabpanel">
                <div class="card mb-4">
                    <div class="card-header">
                        Report Service Berkala (Last Service per Unit)
                        <div class="float-end">
                            <button class="btn btn-success btn-sm" id="exportExcelServiceBerkala">
                                <i data-feather="file-text" style="width:14px; height:14px;"></i> Export Excel
                            </button>
                        </div>
                    </div>
                    <div class="card-body" style="overflow-x: auto;">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered compact-action" id="tabelServiceBerkala" style="min-width: 100%; white-space: nowrap;">
                                <thead class="table-light">
                                    <tr class="table-header">
                                        <th style="width: 50px;"><strong>No</strong></th>
                                        <th style="width: 120px;"><strong>Nopol</strong></th>
                                        <th style="width: 120px;"><strong>Merk</strong></th>
                                        <th style="width: 150px;"><strong>Type</strong></th>
                                        <th style="width: 180px;"><strong>Last Service Berkala</strong></th>
                                        <th style="width: 120px;"><strong>Odometer</strong></th>
                                        <th style="width: 130px;"><strong>Next Service KM</strong></th>
                                        <th style="width: 250px;"><strong>Part Diganti</strong></th>
                                        <th style="width: 120px;"><strong>Submit By</strong></th>
                                        <th style="width: 100px;"><strong>Action</strong></th>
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
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: REPORT PERGANTIAN PART -->
            <div class="tab-pane fade" id="pergantianPart" role="tabpanel">
                <div class="card mb-4">
                    <div class="card-header">
                        Report Pergantian Part (Last Pergantian per Unit)
                        <div class="float-end">
                            <button class="btn btn-success btn-sm" id="exportExcelPergantianPart">
                                <i data-feather="file-text" style="width:14px; height:14px;"></i> Export Excel
                            </button>
                        </div>
                    </div>
                    <div class="card-body" style="overflow-x: auto;">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered compact-action" id="tabelPergantianPart" style="min-width: 100%; white-space: nowrap;">
                                <thead class="table-light">
                                    <tr class="table-header">
                                        <th style="width: 50px;"><strong>No</strong></th>
                                        <th style="width: 120px;"><strong>Nopol</strong></th>
                                        <th style="width: 120px;"><strong>Merk</strong></th>
                                        <th style="width: 150px;"><strong>Type</strong></th>
                                        <th style="width: 180px;"><strong>Last Pergantian</strong></th>
                                        <th style="width: 120px;"><strong>Odometer</strong></th>
                                        <th style="width: 250px;"><strong>Part Terakhir</strong></th>
                                        <th style="width: 80px;"><strong>Qty</strong></th>
                                        <th style="width: 80px;"><strong>UoM</strong></th>
                                        <th style="width: 120px;"><strong>Submit By</strong></th>
                                        <th style="width: 100px;"><strong>Action</strong></th>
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
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

<!-- ==================== MODAL SERVICE BERKALA ==================== -->
<div class="modal fade" id="serviceBerkalaModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <form id="serviceBerkalaForm" class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Tambah Service Berkala</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label>Nopol</label>
                        <select name="nopol" id="nopolServiceBerkala" class="form-select select2" required></select>
                    </div>
                    <div class="col-md-4">
                        <label>Tanggal Service</label>
                        <input type="date" name="service_date" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Odometer (KM)</label>
                        <input type="number" name="odometer" class="form-control" required>
                    </div>
                </div>

                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <h6>Part Diganti</h6>
                    
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered" id="serviceBerkalaItemTable">
                        <thead class="table-secondary">
                            <tr>
                                <th style="width: 45%;">Part Name</th>
                                <th style="width: 20%;">Qty</th>
                                <th style="width: 20%;">UoM</th>
                                <th style="width: 15%;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="serviceBerkalaItemRows">
                            <tr>
                                <td>
                                    <select name="items[0][part_name]" class="form-select select2 part-name"
                                        data-index="0" required>
                                        <option value="">Pilih part</option>
                                    </select>
                                </td>
                                <td><input type="number" name="items[0][qty]" class="form-control" step="0.01" required>
                                </td>
                                <td><input type="text" name="items[0][uom]" class="form-control item-uom" readonly></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-danger removeServiceBerkalaRow">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" id="addServiceBerkalaRow" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-plus"></i> Tambah Baris
                    </button>

                <div class="mt-3">
                    <label>Catatan</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Service Berkala</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL PERGANTIAN PART ==================== -->
<div class="modal fade" id="pergantianPartModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <form id="pergantianPartForm" class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Pergantian Sparepart</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label>Nopol</label>
                        <select name="nopol" id="nopolPergantianPart" class="form-select select2" required></select>
                    </div>
                    <div class="col-md-4">
                        <label>Tanggal</label>
                        <input type="date" name="service_date" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Odometer (KM)</label>
                        <input type="number" name="odometer" class="form-control" required>
                    </div>
                </div>

                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <h6>Part Diganti</h6>
                    
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered" id="pergantianPartTable">
                        <thead class="table-secondary">
                            <tr>
                                <th style="width: 45%;">Part Name</th>
                                <th style="width: 20%;">Qty</th>
                                <th style="width: 20%;">UoM</th>
                                <th style="width: 15%;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="pergantianPartItemRows">
                            <tr>
                                <td>
                                    <select name="items[0][part_name]" class="form-select select2 part-name"
                                        data-index="0" required>
                                        <option value="">Pilih part</option>
                                    </select>
                                </td>
                                <td><input type="number" name="items[0][qty]" class="form-control" step="0.01" required>
                                </td>
                                <td><input type="text" name="items[0][uom]" class="form-control item-uom" readonly></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-danger removePergantianRow">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" id="addPergantianRow" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-plus"></i> Tambah Baris
                    </button>

                <div class="mt-3">
                    <label>Catatan</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info text-white">Simpan Pergantian</button>
            </div>
        </form>
    </div>
</div>
<!-- Modal Detail Parts -->
<div class="modal fade" id="detailPartsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content shadow-xl">
            <div class="modal-header text-white">
                <h5 class="modal-title">
                    <i class="fas fa-tools me-2"></i> Detail Part yang Diganti
                    <small class="d-block fs-6 opacity-75" id="modalTransActionInfo">-</small>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-bordered compact-action mb-0" 
                           id="tabelDetailParts" style="min-width: 100%; white-space: nowrap;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 60px;">No</th>
                                <th style="width: 230px;">Part Name</th>
                                <th style="width: 100px;">Qty</th>
                                <th style="width: 80px;">UoM</th>
                                <th>Catatan</th>
                            </tr>
                            <tr class="table-search">
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>