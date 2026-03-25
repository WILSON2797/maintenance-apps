function initPageScripts() {
    console.log("✅ user_setting.js loaded");

    let isUpdating = false;
  
        // Fungsi helper untuk update tooltip
        function updateTooltip($label) {
        const $input = $label.find('.toggle-user-status');
        const isChecked = $input.is(':checked');
        const tooltipText = isChecked ? "Nonaktifkan User" : "Aktifkan User";
        
        // Dispose tooltip lama dan buat yang baru
        $label.tooltip('dispose');
        $label.attr('data-original-title', tooltipText)
              .attr('title', tooltipText)
              .tooltip({
                placement: 'top',
                trigger: 'hover'
              });
    }

    // ====================================
    // VARIABEL GLOBAL UNTUK PAGE INI
    // ====================================
    let usersTable = null;

    // ====================================
    // FORM SUBMIT - REGISTER USER
    // ====================================
    $("#userForm").off("submit").on("submit", function (e) {
    e.preventDefault();
    const $form = $(this);
    const $submitBtn = $form.find('button[type="submit"]');

    $submitBtn.prop('disabled', true);
    showLoading('Menyimpan data...');

    $.ajax({
        url: "modules/Proses_Register_User.php",
        type: "POST",
        data: $form.serialize(),
        dataType: "json",
        success: function (response) {
    hideLoading();
    $submitBtn.prop('disabled', false);

    if (response.status === "success") {
        // ✅ TUTUP MODAL TERLEBIH DAHULU
        $('#userModal').modal('hide');
        
        // ✅ TUNGGU MODAL BENAR-BENAR TERTUTUP, BARU RELOAD
        $('#userModal').one('hidden.bs.modal', function() {
            // Reset form
            $form[0].reset();
            $('select[name="region"]').val(null).trigger("change");
            $('select[name="nopol"]').val(null).trigger("change");
            $('select[name="role"]').val(null).trigger("change");
            
            // Show success toast
            showSuccessToast(
                response.message || 'Register User Berhasil.',
                'Success'
            );
            
            // ✅ RELOAD TABLE DENGAN FORCE REFRESH
            if (usersTable) {
                usersTable.ajax.reload(function() {
                    console.log('✅ DataTable reloaded after adding user');
                }, false); // false = stay on current page
            }
        });

    } else {
        // Tutup modal dulu untuk error juga
        $('#userModal').modal('hide');
        
        setTimeout(() => {
            showErrorToast(
                response.message || 'Terjadi kesalahan saat memperbarui status user.',
                'Gagal'
            );
        }, 200);
    }
},
        error: function (xhr) {
            hideLoading();
            $submitBtn.prop('disabled', false);

            let response;
            try {
                response = JSON.parse(xhr.responseText);
            } catch (e) {
                response = { status: "error", message: "Terjadi kesalahan tidak terduga!" };
            }

            // ❌ ERROR TOAST (server / ajax error)
            setTimeout(() => {
                showErrorToast(
                    response.message || 'Terjadi kesalahan pada server!',
                    'Gagal'
                );
            }, 200);
        },
    });
});


    // ====================================
    // MODAL EVENTS - LOAD DROPDOWN
    // ====================================
    $("#userModal").on("shown.bs.modal", function () {
        const $region = $('select[name="region"]');
        const $nopol = $('select[name="nopol"]');
        const $role = $('select[name="role"]');

        // Gunakan fungsi global dari script.js
        loadDropdownData($region, "region", "region", "region", "#userModal");
        loadDropdownData($nopol, "register_unit", "nopol", "nopol", "#userModal");
        loadDropdownData($role, "role", "role", "role", "#userModal");
    });

    $("#userModal").on("hidden.bs.modal", function () {
        $("#userForm")[0].reset();
        
        // Proper Select2 cleanup
        $('select[name="region"]').val(null).trigger("change");
        $('select[name="nopol"]').val(null).trigger("change");
    });

    // ====================================
    // DATATABLE INITIALIZATION
    // ====================================
    if (!$.fn.DataTable.isDataTable('#tabelusers')) {
        usersTable = $("#tabelusers").DataTable({
            ajax: {
                url: "API/data_table_user",
                dataSrc: "data",
                beforeSend: function() {
                    showLoading('Memuat data users...');
                },
                complete: hideLoading,
                error: function(xhr, error, thrown) {
                    hideLoading();
                    console.error('DataTable error:', error, thrown);
                    showErrorToast(
                        'Gagal memuat data users dari server.',
                        'Gagal'
                    );
                }
            },
            columns: [
                { 
                    data: null, 
                    render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1,
                    orderable: false,
                    searchable: false
                },
                { data: "nama" },
                { data: "username" },
                { data: "nopol" },
                { data: "region" },
                { data: "role" },
                {
                    data: "is_active",
                    render: function (data, type, row) {
                        if (type === 'display') {
                            const isActive = parseInt(data) === 1 || data === true || data === '1';
                            return isActive
                                ? '<span class="badge bg-success">Active</span>'
                                : '<span class="badge bg-dark">Inactive</span>';
                        }
                        return data;
                    },
                    defaultContent: '<span class="badge bg-dark">Inactive</span>'
                },
                {
                    data: null,
                    render: function (data, type, row) {
                        if (type === 'display') {
                            const isActive = parseInt(row.is_active) === 1 || row.is_active === true || row.is_active === '1';
                            return `
                                <div class="d-flex align-items-center gap-2">
                                    <label class="toggle-switch mb-0">
                                        <input type="checkbox"
                                              class="toggle-user-status"
                                              data-id="${row.id || ''}"
                                              ${isActive ? "checked" : ""}>
                                        <span class="toggle-slider"></span>
                                    </label>
                                    <button class="btn btn-sm edit-user-btn" 
                                        data-id="${row.id || ''}" 
                                        data-username="${row.username || ''}"
                                        data-nama="${row.nama || ''}"
                                        data-region="${row.region || ''}"
                                        data-nopol="${row.nopol || ''}"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        title="Edit user">
                                    <i class="fa fa-edit" style="color:#f39c12; font-size:20px;"></i>
                                </button>
                                    <button class="btn btn-sm reset-password-btn" 
                                            data-id="${row.id || ''}" 
                                            data-nama="${row.nama || ''}"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            title="Reset password user">
                                        <i class="fa fa-rotate-left" style="color:#3498db; font-size:20px;"></i>
                                    </button>
                                </div>
                            `;
                        }
                        return '';
                    },
                    orderable: false,
                    searchable: false
                },
            ],
            order: [[0, "asc"]], // Sort by nama
            language: { 
                url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" 
            },
            
            initComplete: function () {
                // Gunakan fungsi global dari script.js
                initDataTableSearch(this.api());
                console.log("DataTable users initialized");
            },
            
            drawCallback: function () {
                // Dispose semua tooltip sebelum re-init
                $('.toggle-switch').tooltip('dispose');
                
                // Inisialisasi tooltip untuk setiap toggle
                $('.toggle-switch').each(function () {
                    updateTooltip($(this));
                });
            },
            
            destroy: true
        });
    }

// TOGGLE STATUS USER - FIXED VERSION
// ====================================
$(document).off("change", ".toggle-user-status").on("change", ".toggle-user-status", function () {
    if (isUpdating) return;
    
    const input = $(this);
    const $label = input.closest('.toggle-switch');
    const $row = input.closest('tr');
    const id = input.data("id");
    const newStatus = input.is(":checked") ? 1 : 0;
    
    isUpdating = true;
    showLoading('Memperbarui status user...');
    
    $.ajax({
        url: "modules/update_user_status.php",
        type: "POST",
        data: { id: id, is_active: newStatus },
        dataType: "json",
        success: function (response) {
            hideLoading();
            if (response.status !== "success") {
                // Rollback toggle jika gagal
                input.prop("checked", !input.is(":checked"));
                updateTooltip($label);
                
                showErrorToast(
                    response.message || 'Terjadi kesalahan saat memperbarui status user.',
                    'Gagal'
                );
            } else {
                // Update tooltip setelah berhasil
                updateTooltip($label);
                
                // ✅ UPDATE STATUS BADGE SECARA MANUAL SEBELUM RELOAD
                const $statusBadge = $row.find('td:eq(6) .badge');
                if (newStatus === 1) {
                    $statusBadge.removeClass('bg-dark').addClass('bg-success').text('Active');
                } else {
                    $statusBadge.removeClass('bg-success').addClass('bg-dark').text('Inactive');
                }
                
                showSuccessToast(
                    response.message || 'Status user berhasil diperbarui.',
                    'Success'
                );
                
                // ✅ RELOAD DENGAN FORCE REFRESH
                if (usersTable) {
                    // Tambahkan timestamp untuk force refresh
                    usersTable.ajax.reload(function() {
                        console.log('✅ DataTable reloaded after status update');
                    }, false);
                }
            }
        },
        error: function (xhr) {
            hideLoading();
            // Rollback toggle jika error
            input.prop("checked", !input.is(":checked"));
            updateTooltip($label);
            
            let response;
            try {
                response = JSON.parse(xhr.responseText);
            } catch (e) {
                response = { message: "Terjadi kesalahan tidak terduga!" };
            }
            
            showErrorToast(
                response.message || 'Terjadi kesalahan saat memperbarui status user.',
                'Gagal'
            );
        },
        complete: function () {
            isUpdating = false;
        }
    });
});

    // ====================================
    // RESET PASSWORD - BUTTON CLICK
    // ====================================
    $(document).on("click", ".reset-password-btn", function () {
        const userId = $(this).data("id");
        const userNama = $(this).data("nama");
        
        $("#resetPasswordModalLabel").text(`Reset Password untuk ${userNama}`);
        $("#resetPasswordForm [name='user_id']").val(userId);
        $("#resetPasswordModal").modal("show");
    });

    // ====================================
    // RESET PASSWORD - FORM SUBMIT
    // ====================================
    $("#resetPasswordForm").on("submit", function (e) {
        e.preventDefault();
        const $submitBtn = $(this).find('button[type="submit"]');
        const originalText = $submitBtn.text();
        
        $submitBtn.prop("disabled", true).text("Mereset...");
        showLoading('Mereset password...');

        $.ajax({
            url: "API/api_reset_password",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function (response) {
                hideLoading();
                $submitBtn.prop("disabled", false).text(originalText);
                
                if (response.success) {
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: response.success || "Password berhasil direset!",
                        showConfirmButton: true,
                        timer: 3000,
                    }).then(() => {
                        $("#resetPasswordModal").modal("hide");
                        $("#resetPasswordForm")[0].reset();
                        
                        // Reload DataTable
                        if (usersTable) {
                            usersTable.ajax.reload(null, false);
                        }
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Gagal",
                        text: response.error || "Terjadi kesalahan saat mereset password!",
                    });
                }
            },
            error: function (xhr) {
                hideLoading();
                $submitBtn.prop("disabled", false).text(originalText);
                
                let response;
                try {
                    response = JSON.parse(xhr.responseText);
                } catch (e) {
                    response = { error: "Terjadi kesalahan tidak terduga!" };
                }
                
                Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: response.error || "Terjadi kesalahan pada server!",
                });
            }
        });
    });

    
$(document).on("click", ".edit-user-btn", function () {
    const userId = $(this).data("id");
    const userUsername = $(this).data("username");
    const userNama = $(this).data("nama");
    const userNopol = $(this).data("nopol");
    const userRegion = $(this).data("region");
    console.log('📝 Edit user data:', {
        id: userId,
        username: userUsername,
        nama: userNama,
        nopol: userNopol,
        region: userRegion
    });
    
    // Set data ke form
    $("#editUserForm [name='user_id']").val(userId);
    $("#editUserModalLabel").text(`Edit User: ${userNama}`);
    $("#edit_username").val(userUsername);  // ✅ ISI USERNAME
    $("#edit_nama").val(userNama);          // ✅ ISI NAMA
    
    
    // Load dropdown dan set selected value
    const $editNopol = $('#editUserForm select[name="nopol"]');
    const $editRegion = $('#editUserForm select[name="region"]');
    
    // Load dropdown region dan set value setelah loaded
    loadDropdownData($editRegion, "region", "region", "region", "#editUserModal").done(function() {
        $editRegion.val(userRegion).trigger('change');
    });
    
    // Load dropdown nopol dan set value setelah loaded
    loadDropdownData($editNopol, "register_unit", "nopol", "nopol", "#editUserModal").done(function() {
        $editNopol.val(userNopol).trigger('change');
    });
    
    $("#editUserModal").modal("show");
});

// ====================================
// EDIT USER - FORM SUBMIT
// ====================================
$("#editUserForm").on("submit", function (e) {
    e.preventDefault();
    const $form = $(this);
    const $submitBtn = $form.find('button[type="submit"]');
    const originalText = $submitBtn.text();
    
    $submitBtn.prop("disabled", true).text("Menyimpan...");
    showLoading('Menyimpan perubahan...');

    $.ajax({
        url: "modules/update_user",
        type: "POST",
        data: $form.serialize(),
        dataType: "json",
        success: function (response) {
            hideLoading();
            $submitBtn.prop("disabled", false).text(originalText);
            
            if (response.status === "success") {
                $("#editUserModal").modal("hide");
                
                Swal.fire({
                    icon: "success",
                    title: "Berhasil",
                    text: response.message || "Data user berhasil diperbarui!",
                    timer: 2000,
                    showConfirmButton: false,
                }).then(() => {
                    $form[0].reset();
                    if (usersTable) usersTable.ajax.reload(null, false);
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: response.message || "Terjadi kesalahan saat memperbarui data!",
                });
            }
        },
        error: function (xhr) {
            hideLoading();
            $submitBtn.prop("disabled", false).text(originalText);
            
            let response;
            try {
                response = JSON.parse(xhr.responseText);
            } catch (e) {
                response = { message: "Terjadi kesalahan tidak terduga!" };
            }
            
            Swal.fire({
                icon: "error",
                title: "Gagal",
                text: response.message || "Terjadi kesalahan pada server!",
            });
        }
    });
});

// ====================================
// CLEANUP - TAMBAHKAN EDIT MODAL
// ====================================
window.cleanupUserSettingPage = function() {
    // Destroy DataTable
    if (usersTable) {
        usersTable.destroy();
        usersTable = null;
    }
    
    // Destroy Select2
    $('select[name="region"]').select2('destroy');
    $('select[name="nopol"]').select2('destroy');
    $('select[name="role"]').select2('destroy');
    $('#editUserForm select[name="region"]').select2('destroy');
    $('#editUserForm select[name="nopol"]').select2('destroy');
    
    // Remove event handlers
    $("#userForm").off("submit");
    $("#resetPasswordForm").off("submit");
    $("#editUserForm").off("submit");
    $("#userModal").off("shown.bs.modal hidden.bs.modal");
    $("#editUserModal").off("shown.bs.modal hidden.bs.modal");
    $(document).off("change", ".toggle-user-status");
    $(document).off("click", ".edit-user-btn");
    
    console.log("🧹 User setting page cleaned up");
};
}



