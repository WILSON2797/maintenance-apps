function initPageScripts() {
    console.log("✅ Masterunit.js loaded");
 
    // Variabel untuk tracking state toggle
    let isUpdating = false;
    let currentInactiveVehicleId = null;

    // ========================================
    // FUNGSI HELPER UNTUK UPDATE TOOLTIP
    // ========================================
    function updateTooltip($label) {
        const $input = $label.find('.toggle-vehicle-status');
        const isChecked = $input.is(':checked');
        const tooltipText = isChecked ? "Set Inactive" : "Set Active";
        
        // Dispose tooltip lama dan buat yang baru
        $label.tooltip('dispose');
        $label.attr('data-original-title', tooltipText)
              .attr('title', tooltipText)
              .tooltip({
                placement: 'top',
                trigger: 'hover'
              });
    }

    // Modal TAMBAH unit
    $("#unitModal").on("shown.bs.modal", function () {
        $("#unitForm")[0].reset();
    });

    $("#unitModal").on("hidden.bs.modal", function () {
        $("#unitForm")[0].reset();
    });

    $("#unitForm").on("submit", function (e) {
        e.preventDefault();
        const $submitBtn = $(this).find('button[type="submit"]');
        $submitBtn.prop("disabled", true);
        showLoading();
        $.ajax({
            url: "modules/proses_unit",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function (response) {
                hideLoading();
                $submitBtn.prop("disabled", false);
                if (response.status === "success") {
                    $("#unitModal").modal("hide");
                    $("#tabelunit").DataTable().ajax.reload();
                    showSuccessToast(
                        response.message || "unit has been successfully saved",
                        "Success"
                    );
                } else {
                    showErrorToast(
                        "Error",
                        response.message || "Unable to save the unit. Please try again."
                    );
                }
            },
            error: function (xhr) {
                hideLoading();
                $submitBtn.prop("disabled", false);
                const response = JSON.parse(xhr.responseText) || { status: "error", message: "Terjadi kesalahan tidak terduga!" };
                showErrorToast(
                    "Error",
                    response.message || "Unable to save the unit. Please try again."
                );
            },
        });
    });

    if (!$.fn.DataTable.isDataTable('#tabelunit')) {
        $("#tabelunit").DataTable({
            ajax: {
                url: "API/data_table_unit",
                dataSrc: "data",
                beforeSend: showLoading,
                complete: hideLoading,
            },
            columns: [
                { data: null, render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1 },
                { data: "nopol" },
                { data: "merk" },
                { data: "type" },
                { data: "model" },
                { data: "tahun_pembuatan" },
                {
                    data: "service_interval_km",
                    render: function(data) {
                        if (!data) return '-';
                        return data.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
                    }
                },
                { data: "region" },
                // Kolom Date KIR (tanggal)
                { 
                    data: "date_kir",
                    render: function(data, type, row) {
                        if (!data) return '-';
                        const date = new Date(data);
                        const day = String(date.getDate()).padStart(2, '0');
                        const month = String(date.getMonth() + 1).padStart(2, '0');
                        const year = date.getFullYear();
                        return `${day}/${month}/${year}`;
                    }
                },
                // Kolom Status KIR (badge)
                { 
                    data: "date_kir",
                    render: function(data, type, row) {
                        if (!data) return '<span class="badge bg-secondary">No Data</span>';
                        
                        const today = new Date();
                        today.setHours(0, 0, 0, 0);
                        const expDate = new Date(data);
                        expDate.setHours(0, 0, 0, 0);
                        
                        const diffTime = expDate - today;
                        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                        
                        if (diffDays < 1) {
                            return '<span class="badge bg-danger">Expired</span>';
                        } else if (diffDays <= 14) {
                            return '<span class="badge bg-warning text-dark">Warning</span>';
                        } else {
                            return '<span class="badge bg-success">Active</span>';
                        }
                    }
                },
                // Kolom Date STNK (tanggal)
                { 
                    data: "date_stnk",
                    render: function(data, type, row) {
                        if (!data) return '-';
                        const date = new Date(data);
                        const day = String(date.getDate()).padStart(2, '0');
                        const month = String(date.getMonth() + 1).padStart(2, '0');
                        const year = date.getFullYear();
                        return `${day}/${month}/${year}`;
                    }
                },
                // Kolom Status STNK (badge)
                { 
                    data: "date_stnk",
                    render: function(data, type, row) {
                        if (!data) return '<span class="badge bg-secondary">No Data</span>';
                        
                        const today = new Date();
                        today.setHours(0, 0, 0, 0);
                        const expDate = new Date(data);
                        expDate.setHours(0, 0, 0, 0);
                        
                        const diffTime = expDate - today;
                        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                        
                        if (diffDays < 1) {
                            return '<span class="badge bg-danger">Expired</span>';
                        } else if (diffDays <= 14) {
                            return '<span class="badge bg-warning text-dark">Warning</span>';
                        } else {
                            return '<span class="badge bg-success">Active</span>';
                        }
                    }
                },
                // Kolom Date Tax (tanggal)
                { 
                    data: "date_tax",
                    render: function(data, type, row) {
                        if (!data) return '-';
                        const date = new Date(data);
                        const day = String(date.getDate()).padStart(2, '0');
                        const month = String(date.getMonth() + 1).padStart(2, '0');
                        const year = date.getFullYear();
                        return `${day}/${month}/${year}`;
                    }
                },
                // Kolom Status Tax (badge)
                { 
                    data: "date_tax",
                    render: function(data, type, row) {
                        if (!data) return '<span class="badge bg-secondary">No Data</span>';
                        
                        const today = new Date();
                        today.setHours(0, 0, 0, 0);
                        const expDate = new Date(data);
                        expDate.setHours(0, 0, 0, 0);
                        
                        const diffTime = expDate - today;
                        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                        
                        if (diffDays < 1) {
                            return '<span class="badge bg-danger">Expired</span>';
                        } else if (diffDays <= 14) {
                            return '<span class="badge bg-warning text-dark">Warning</span>';
                        } else {
                            return '<span class="badge bg-success">Active</span>';
                        }
                    }
                },
                
                {
                    data: "status",
                    render: function (data) {
                        return data.toLowerCase() === "active"
                        ? '<span class="badge bg-success">Active</span>'
                        : '<span class="badge bg-dark">Inactive</span>';
                    }
                },
                { data: "remark" },
                
                {
                    data: null,
                    render: (data, type, row) => {
                        const status = row.status ? row.status.toString().toLowerCase() : "active";
                        const isActive = status === "active";
                        
                        return `
                        <div class="d-flex align-items-center gap-2">
                            <button class="btn btn-sm edit-unit" 
                                data-id="${row.id}" 
                                data-bs-toggle="tooltip" 
                                data-bs-placement="top" 
                                title="Edit unit">
                                <i class="fas fa-pen text-dark"></i>
                            </button>
                            <label class="toggle-switch mb-0">
                                <input type="checkbox" 
                                       class="toggle-vehicle-status"
                                       data-id="${row.id}" 
                                       data-nopol="${row.nopol}"
                                       data-status="${status}"
                                       ${isActive ? "checked" : ""}>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>`;
                    }
                },
            ],
            order: [[0, "asc"]],
            language: { url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" },
            initComplete: function () {
                initDataTableSearch(this.api());
            },
            drawCallback: function () {
                // HAPUS semua tooltip yang ada untuk prevent duplikasi
                $('.toggle-switch').tooltip('dispose');
                
                // Inisialisasi tooltip untuk setiap toggle menggunakan helper function
                $('.toggle-switch').each(function() {
                    updateTooltip($(this));
                });
            },
            scrollX: true,
            fixedColumns: {
                leftColumns: 0,
                rightColumns: 1
            },
            destroy: true
        });
    }

    // ========================================
    // EVENT HANDLER UNTUK TOGGLE STATUS
    // ========================================
    $(document).off("change", ".toggle-vehicle-status").on("change", ".toggle-vehicle-status", function () {
        // Prevent multiple operations
        if (isUpdating) {
            return false;
        }

        const $toggle = $(this);
        const $label = $toggle.closest('.toggle-switch');
        const vehicleId = $toggle.data("id");
        const nopol = $toggle.data("nopol");
        const currentStatus = $toggle.data("status");
        const isChecked = $toggle.is(":checked");
        
        // Determine new status
        const newStatus = isChecked ? "active" : "inactive";

        if (newStatus === "inactive") {
            // Set flag dan simpan ID
            isUpdating = true;
            currentInactiveVehicleId = vehicleId;
            
            // Set form
            $("#inactiveVehicleId").val(vehicleId);
            $("#inactiveVehicleNopol").text(nopol);
            $("#inactiveRemark").val("");
            
            // Show modal
            $("#inactiveRemarkModal").modal("show");
        } else {
            // Set Active langsung
            isUpdating = true;
            updateVehicleStatus(vehicleId, newStatus, "", $label);
        }
    });

    // Form Submit Remark untuk Inactive
    $("#inactiveRemarkForm").off("submit").on("submit", function (e) {
        e.preventDefault();
        
        const id = $("#inactiveVehicleId").val();
        const remark = $("#inactiveRemark").val().trim();

        if (remark === "") {
            showWarningToast("Remark harus diisi untuk set inactive.", "Perhatian");
            return;
        }

        // Get label untuk update tooltip
        const $toggle = $(`.toggle-vehicle-status[data-id="${id}"]`);
        const $label = $toggle.closest('.toggle-switch');

        // Close modal
        $("#inactiveRemarkModal").modal("hide");
        
        // Update status
        updateVehicleStatus(id, "inactive", remark, $label);
        
        // Clear ID
        currentInactiveVehicleId = null;
    });

    // Handle modal close tanpa submit
    $("#inactiveRemarkModal").off("hidden.bs.modal").on("hidden.bs.modal", function () {
        // Jika modal ditutup tapi masih ada pending inactive
        if (currentInactiveVehicleId !== null) {
            // Cari toggle dan kembalikan ke checked (Active)
            const $toggle = $(`.toggle-vehicle-status[data-id="${currentInactiveVehicleId}"]`);
            if ($toggle.length) {
                $toggle.prop("checked", true);
                
                // Update tooltip setelah rollback
                const $label = $toggle.closest('.toggle-switch');
                updateTooltip($label);
            }
            
            // Reset state
            currentInactiveVehicleId = null;
            isUpdating = false;
        }
    });

    // Function Update Status Vehicle
    function updateVehicleStatus(vehicleId, newStatus, remark, $label) {
        $.ajax({
            url: "modules/update_vehicle_status",
            type: "POST",
            data: { 
                id: vehicleId, 
                status: newStatus, 
                remark: remark 
            },
            dataType: "json",
            success: function (response) {
                if (response.status === "success") {
                    // Update tooltip SEBELUM reload
                    if ($label && $label.length) {
                        updateTooltip($label);
                    }
                    
                    showSuccessToast(`Vehicle berhasil diubah menjadi ${newStatus}`, "Success!");

                    // Reload table dan reset flag setelah selesai
                    $("#tabelunit").DataTable().ajax.reload(function() {
                        isUpdating = false;
                    }, false);
                    
                } else {
                    // Gagal - rollback toggle
                    showErrorToast(response.message || "Gagal mengupdate status vehicle", "Error");
                    rollbackToggle(vehicleId);
                }
            },
            error: function (xhr) {
                const response = xhr.responseJSON || { message: "Tidak dapat menghubungi server." };
                showErrorToast(response.message, "Error");
                rollbackToggle(vehicleId);
            },
        });
    }

    // Function untuk rollback toggle
    function rollbackToggle(vehicleId) {
        const $toggle = $(`.toggle-vehicle-status[data-id="${vehicleId}"]`);
        if ($toggle.length) {
            const currentStatus = $toggle.data("status");
            $toggle.prop("checked", currentStatus === "active");
            
            // Update tooltip setelah rollback
            const $label = $toggle.closest('.toggle-switch');
            updateTooltip($label);
        }
        isUpdating = false;
    }

    // ========================================
    // FUNGSI YANG SUDAH ADA (TIDAK DIUBAH)
    // ========================================

    $("#exportExcelunit").on("click", () => window.location.href = "../API/export_unit");

    $("#bulkUploadForm").on("submit", function (e) {
        e.preventDefault();
        const formData = new FormData(this);

        $.ajax({
            url: "modules/proses_bulk_unit",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            dataType: "json",
            success: function (response) {
                $("#bulkUploadModal").modal("hide");
                $("#tabelunit").DataTable().ajax.reload();
                let swalConfig = {
                    icon: response.status === "success" ? "success" : "error",
                    title: response.status === "success" ? "Sukses" : "Gagal",
                    text: response.message,
                };
                if (response.warnings && response.warnings.length > 0) {
                    swalConfig.html = `${response.message}<br><br><strong>Peringatan:</strong><ul style="text-align: left;">${response.warnings.map((w) => `<li>${w}</li>`).join("")}</ul>`;
                }
                Swal.fire(swalConfig);
            },
            error: function (xhr) {
                const response = JSON.parse(xhr.responseText) || { status: "error", message: "Terjadi kesalahan tidak terduga!" };
                Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: response.message || "Terjadi kesalahan saat mengunggah file!",
                });
            },
        });
    });

    // ========== KODE EDIT (TETAP ADA) ==========
    
    // Handle klik tombol edit
    $(document).on("click", ".edit-unit", function () {
        const unitId = $(this).data("id");
        
        showLoading();
        $.ajax({
            url: "modules/get_unit_detail",
            type: "GET",
            data: { id: unitId },
            dataType: "json",
            success: function (response) {
                hideLoading();
                if (response.status === "success") {
                    const data = response.data;
                    
                    $("#edit_id").val(data.id);
                    $("#edit_nopol").val(data.nopol);
                    $("#edit_merk").val(data.merk);
                    $("#edit_type").val(data.type);
                    $("#edit_model").val(data.model);
                    $("#edit_tahun_pembuatan").val(data.tahun_pembuatan);
                    $("#edit_region").val(data.region);
                    $("#edit_service_interval_km").val(data.service_interval_km);
                    $("#edit_date_kir").val(data.date_kir);
                    $("#edit_date_stnk").val(data.date_stnk);
                    $("#edit_date_tax").val(data.date_tax).trigger("change");
                    
                    $("#editunitModal").modal("show");
                } else {
                    showErrorToast("Error", response.message || "Gagal memuat data unit");
                }
            },
            error: function (xhr) {
                hideLoading();
                const response = xhr.responseJSON || { message: "Terjadi kesalahan saat memuat data!" };
                showErrorToast("Error", response.message);
            }
        });
    });

    // Handle submit form edit
    $("#editunitForm").on("submit", function (e) {
        e.preventDefault();
        const $submitBtn = $(this).find('button[type="submit"]');
        $submitBtn.prop("disabled", true);
        
        showLoading();
        $.ajax({
            url: "modules/update_unit",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function (response) {
                hideLoading();
                $submitBtn.prop("disabled", false);
                
                if (response.status === "success") {
                    $("#editunitModal").modal("hide");
                    $("#tabelunit").DataTable().ajax.reload();
                    showSuccessToast(
                        response.message || "unit berhasil diupdate",
                        "Success"
                    );
                } else {
                    showErrorToast(
                        "Error",
                        response.message || "Gagal mengupdate unit"
                    );
                }
            },
            error: function (xhr) {
                hideLoading();
                $submitBtn.prop("disabled", false);
                const response = xhr.responseJSON || { message: "Terjadi kesalahan tidak terduga!" };
                showErrorToast("Error", response.message);
            }
        });
    });

    // Reset form dan select2 saat modal ditutup
    $("#editunitModal").on("hidden.bs.modal", function () {
        $("#editunitForm")[0].reset();
    });
}