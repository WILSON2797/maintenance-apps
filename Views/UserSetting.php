<?php
// CRITICAL: Pastikan session_start() ada di awal
session_start();

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    exit('Unauthorized');
}

// Refresh last_activity
$_SESSION['last_activity'] = time();

//Periksa apakah pengguna sudah login dan memiliki role admin
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin')) {
    header('Location: ../login.php');
    exit;
}
?>  

<main>
    <header class="page-header page-header-compact page-header-light border-bottom bg-white mb-4">
        <div class="container-xl px-4">
            <div class="page-header-content">
                <div class="row align-items-center justify-content-between pt-3">
                    <div class="col-auto mb-3">
                        <!--<h1 class="page-header-title">-->
                        <!--    <div class="page-header-icon"><i data-feather="users"></i></div>-->
                        <!--    User Setting-->
                        <!--</h1>-->
                    </div>
                    <?php date_default_timezone_set('Asia/Jakarta'); ?>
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
                Table Users
                <div class="float-end">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#userModal">
                        <i data-feather="plus" style="width: 14px; height: 14px;"></i> Add New
                    </button>
                </div>
            </div>
            <div class="card-body" style="overflow-x: auto;">
                <div class="table-responsive" style="overflow-x: auto;">
                    <table class="table table-striped table-hover table-bordered compact-action" id="tabelusers"
                        style="min-width: 100%; white-space: nowrap;">
                        <thead class="table-light">
                           <tr>
                                <th style="width: 50px;"><strong>No</strong></th>
                                <th style="width: 150px;"><strong>Full Name</strong></th>
                                <th style="width: 150px;"><strong>Username</strong></th>
                                <th style="width: 150px;"><strong>Nopol</strong></th>
                                <th style="width: 150px;"><strong>Region</strong></th>
                                <th style="width: 100px;"><strong>Role</strong></th>
                                <th style="width: 100px;"><strong>Status</strong></th>
                                <th style="width: 150px;"><strong>Action</strong></th>
                            </tr>
                            <tr class="table-search">
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th><input type="text" class="form-control form-control-sm"></th>
                                <th></th>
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


<!-- Modal Reset Password -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="resetPasswordModalLabel">Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="resetPasswordForm">
                    <input type="hidden" name="user_id" id="user_id">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Add User -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalLabel">Tambah User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="userForm" action="modules/Proses_Register_User.php" method="POST">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Nama</label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Region</label>
                            <select name="region" class="form-select select2" required>
                                <option value="">Pilih Region</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Nopol</label>
                            <select name="nopol" class="form-select select2" required>
                                <option value="">Pilih Nopol</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select select2" required>
                                <option value="">Pilih Role</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editUserForm">
                <div class="modal-body">
                     <input type="hidden" name="user_id">
                    <input type="hidden" name="username">
                    
                    <div class="mb-3">
                        <label for="edit_username" class="form-label">Username <span class="text-danger">*</span></label>
                        
                        <input type="text" id="edit_username" class="form-control" readonly>
                        <input type="hidden" name="username" id="hidden_username">
                    </div>
                    <div class="mb-3">
                        <label for="edit_nama" class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_region" class="form-label">Region <span class="text-danger">*</span></label>
                        <select name="region" id="edit_region" class="form-select select2" required>
                            <option value="">Pilih Region</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_nopol" class="form-label">Nopol <span class="text-danger">*</span></label>
                        <select name="nopol" id="edit_nopol" class="form-select select2" required>
                            <option value="">Pilih Nopol</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>