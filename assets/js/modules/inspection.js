function initPageScripts() {
    console.log("inspection.js loaded");

    let inspectionOptionsLoaded = false;

    $('#inspeksiModal').on('show.bs.modal', function (e) {
        if (!inspectionOptionsLoaded) {
            window.loadInspectionOptions('#inspeksiModal').always(function () {
                inspectionOptionsLoaded = true;
            });
        }
    });

    $('#inspeksiModal').on('hidden.bs.modal', function () {
        inspectionOptionsLoaded = false;
    });

    $("#inspectionForm").on("submit", function (e) {
        e.preventDefault();

        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');

        $submitBtn.prop("disabled", true);
        if (typeof showLoading === "function") showLoading();

        $.ajax({
            url: "modules/proses_input.php",
            type: "POST",
            data: $form.serialize(),
            dataType: "json",

            success: function (response) {
                if (typeof hideLoading === "function") hideLoading();
                $submitBtn.prop('disabled', false);

                if (response.status === "success") {

                    $("#inspeksiModal").one('hidden.bs.modal', function () {
                        // Reload tabel dulu
                        $("#tabelInspeksi").DataTable().ajax.reload(null, false);

                        setTimeout(function () {
                            showSuccessToast(
                                response.message || 'Data Berhasil Di Submit.',
                                'Success!'
                            );
                        }, 200);
                    });

                    // Tutup modal
                    $("#inspeksiModal").modal("hide");

                } else {
                    // tutup modal dulu, baru tampilkan toast
                    $("#inspeksiModal").one('hidden.bs.modal', function () {
                        setTimeout(() => {
                            showErrorToast(
                                response.message || "Terjadi kesalahan saat menyimpan data!",
                                "Gagal"
                            );
                        }, 200);
                    });
                    $("#inspeksiModal").modal("hide");
                }
            },

            error: function (xhr) {
                hideLoading();
                $submitBtn.prop("disabled", false);

                let response;
                try {
                    response = JSON.parse(xhr.responseText);
                } catch (e) {
                    response = { message: "Gagal memproses permintaan!" };
                }

                setTimeout(() => {
                    showErrorToast(
                        response.message || "Terjadi kesalahan pada server!",
                        "Gagal"
                    );
                }, 200);
            }
        });
    });

    $("#inspeksiModal").on("hidden.bs.modal", function () {
        $("#inspectionForm")[0].reset();
    });

    if (!$.fn.DataTable.isDataTable('#tabelInspeksi')) {
        $("#tabelInspeksi").DataTable({
            ajax: {
                url: "API/inspection_data",
                dataSrc: "data",
                beforeSend: showLoading,
                complete: hideLoading,
            },
            columns: [
                {
                    data: null,
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                { data: "date_time" },
                { data: "nama" },
                { data: "region" },
                { data: "nopol" },
                { data: "merk" },
                { data: "type" },
                { data: "model" },
                { data: "tahun_pembuatan" },
                { data: "ban_stip" },
                { data: "service_berkala" },
                { data: "ban_depan_kiri" },
                { data: "rekomendasi" },
                {
                    data: null,
                    render: function (data, type, row) {
                        return `
                            <button class="btn btn-sm view-btn btn-outline-primary"
                                data-id="${row.id}"
                                title="Lihat Detail Lengkap">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm delete-btn"
                                data-id="${row.id}">
                                <i class="fas fa-trash text-danger"></i>
                            </button>
                        `;
                    },
                    orderable: false
                }
            ],
            order: [[0, "asc"]],
            language: {
                url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
            },
            initComplete: function () {
                initDataTableSearch(this.api());
                feather.replace();
            },
            scrollX: true,
            fixedColumns: {
                leftColumns: 0,
                rightColumns: 1
            },
            destroy: true
        });
    }

    $("#exportExcelInspection").on("click", () => window.location.href = "modules/export_inspection");

    // ==================== DELETE FUNCTIONALITY ====================

    // Event handler untuk tombol delete
    $(document).on('click', '.delete-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();

        const id = $(this).data('id');
        const $btn = $(this);

        console.log("Delete button clicked, ID:", id);

        // Tutup semua popover lain
        closeAllDeletePopovers();

        // Cek jika instance sudah ada → hapus dulu
        let existing = bootstrap.Popover.getInstance($btn[0]);
        if (existing) existing.dispose();

        // Bikin konten popover
        const popContent = `
        <div class="delete-popover-content" style="min-width: 200px;">
            <p class="mb-2 small text-center">Hapus data ini?</p>
            <div class="d-flex gap-2 justify-content-center">
                <button type="button" class="btn btn-sm btn-secondary cancel-delete-btn px-3">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="button" class="btn btn-sm btn-danger confirm-delete-btn px-3" data-delete-id="${id}">
                    <i class="fas fa-check"></i> Hapus
                </button>
            </div>
        </div>
    `;

        // Buat popover baru
        const popover = new bootstrap.Popover($btn[0], {
            html: true,
            content: popContent,
            placement: "left",
            trigger: "manual",
            customClass: "delete-confirmation-popover",
            sanitize: false
        });

        // Simpan instance ke button
        $btn.data("popover-instance", popover);

        // Show
        popover.show();

        // Tambahkan animasi
        setTimeout(() => {
            $(".delete-confirmation-popover").addClass("show");
        }, 10);

        console.log("Popover shown");

        // Auto close setelah 10 detik
        setTimeout(() => {
            if ($btn.data("popover-instance")) hideDeletePopover($btn);
        }, 10000);
    });


    // =======================================================
    // BUTTON BATAL
    // =======================================================
    $(document).on("click", ".cancel-delete-btn", function (e) {
        e.preventDefault();
        e.stopPropagation();

        console.log("Cancel button clicked");

        const $btn = $(".delete-btn").filter(function () {
            return $(this).data("popover-instance");
        }).first();

        hideDeletePopover($btn);
    });


    // =======================================================
    // BUTTON HAPUS
    // =======================================================
    $(document).on("click", ".confirm-delete-btn", function (e) {
        e.preventDefault();
        e.stopPropagation();

        const id = $(this).data("delete-id");

        console.log("Confirm delete clicked, ID:", id);

        const $btn = $(".delete-btn").filter(function () {
            return $(this).data("popover-instance");
        }).first();

        hideDeletePopover($btn, () => deleteInspectionData(id));
    });


    // =======================================================
    // KLIK DI LUAR → TUTUP POPOVER
    // =======================================================
    $(document).on("click", function (e) {
        if (!$(e.target).closest(".popover, .delete-btn").length) {
            const $btn = $(".delete-btn").filter(function () {
                return $(this).data("popover-instance");
            }).first();

            if ($btn.length) hideDeletePopover($btn);
        }
    });


    // =======================================================
    // FUNCTION: Tutup popover dengan animasi
    // =======================================================
    function hideDeletePopover($btn, after = null) {
        if (!$btn || !$btn.length) return;

        const pop = $btn.data("popover-instance");
        if (!pop) return;

        $(".delete-confirmation-popover").removeClass("show").addClass("hiding");

        setTimeout(() => {
            pop.dispose();
            $btn.removeData("popover-instance");
            $(".popover").remove();

            console.log("Popover disposed");

            if (after) after();
        }, 200);
    }


    // =======================================================
    // FUNCTION: Tutup SEMUA popover
    // =======================================================
    function closeAllDeletePopovers() {
        $(".delete-btn").each(function () {
            const pop = $(this).data("popover-instance");
            if (pop) {
                pop.dispose();
                $(this).removeData("popover-instance");
            }
        });
        $(".popover").remove();
    }


    // =======================================================
    // DELETE FUNCTION
    // =======================================================
    function deleteInspectionData(id) {
        if (typeof showLoading === "function") showLoading();

        $.ajax({
            url: "modules/delete.php",
            type: "POST",
            data: { action: "delete", id: id },
            dataType: "json",
            success: function (res) {
                if (typeof hideLoading === "function") hideLoading();

                $("#tabelInspeksi").DataTable().ajax.reload(null, false);

                if (res.status === "success") {
                    showSuccessToast(res.message || "Data berhasil dihapus", "Success!");
                } else {
                    showErrorToast(res.message || "Gagal menghapus!", "Error");
                }
            },
            error: function () {
                if (typeof hideLoading === "function") hideLoading();
                showErrorToast("Server error!", "Error");
            }
        });
    }


    // =======================================================
    // CSS — Animasi masuk dari kanan
    // =======================================================
    if (!$("#deletePopoverStyle").length) {
        $('head').append(`
            <style id="deletePopoverStyle">
            .delete-confirmation-popover {
                box-shadow: 0 8px 24px rgba(0,0,0,0.2);
                border: 1px solid #ddd;
                opacity: 0;
                transform: scale(0.8) translateX(25px);
                transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            }
            .delete-confirmation-popover.show {
                opacity: 1;
                transform: scale(1) translateX(0);
            }
            .delete-popover-content {
                animation: slideInRight 0.25s ease-out;
            }
            @keyframes slideInRight {
                from {
                    opacity: 0;
                    transform: translateX(25px);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
            .delete-confirmation-popover.hiding {
                opacity: 0;
                transform: scale(0.8) translateX(20px);
                transition: all 0.2s ease-in;
            }
            </style>
    `);
    }

    // ==================== END DELETE FUNCTIONALITY ====================

    // Event untuk tombol Lihat Detail
    $(document).on('click', '.view-btn', function () {
        const id = $(this).data('id');

        // PAKSA BERSIHKAN TOOLTIP SEBELUM GANTI HALAMAN
        window.cleanupPage();

        $.get('Views/inspection_detail.php?id=' + id, function (data) {
            $('#main-content').html(data);
            $('html, body').animate({ scrollTop: 0 }, 300);

            history.pushState({ page: 'inspection_detail', id: id }, '', '?page=inspection_detail&id=' + id);
            $('.spa-link').removeClass('active');
            $('.spa-link[data-page="inspection"]').addClass('active');

            // Aktifkan tooltip baru
            $('[data-bs-toggle="tooltip"]').tooltip();
        });
    });
}

