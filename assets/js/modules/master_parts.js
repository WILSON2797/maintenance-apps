
function initPageScripts() {
    console.log("✅ master_parts.js loaded");

// parts
    $("#partsForm").on("submit", function (e) {
        e.preventDefault();
        const $submitBtn = $(this).find('button[type="submit"]');
        $submitBtn.prop("disabled", true);
        showLoading();
        $.ajax({
            url: "modules/proses_parts",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function (response) {
                hideLoading();
                $submitBtn.prop("disabled", false);
                if (response.status === "success") {
                    $("#partsModal").modal("hide");
                    $("#tabelparts").DataTable().ajax.reload();
                    showSuccessToast(
                        response.message || "Data parts berhasil disimpan!",
                        "Berhasil"
                    );
                } else {
                    showErrorToast(
                        response.message || "Terjadi kesalahan saat menyimpan data!",
                        "Gagal"
                    );
                }
            },
            error: function (xhr) {
                hideLoading();
                $submitBtn.prop("disabled", false);
                const response = JSON.parse(xhr.responseText) || { status: "error", message: "Terjadi kesalahan tidak terduga!" };
                showErrorToast(
                    response.message || "Terjadi kesalahan Tak Terduga!",
                    "Gagal"
                );
            },
        });
    });

    $("#partsModal").on("hidden.bs.modal", function () {
        $("#partsForm")[0].reset();
    });

    if (!$.fn.DataTable.isDataTable('#tabelparts')) {
        $("#tabelparts").DataTable({
            ajax: {
                url: "modules/proses_parts",
                dataSrc: "data",
                beforeSend: showLoading,
                complete: hideLoading,
            },
            columns: [
                { data: null, render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1 },
                { data: "part_name" },
                { data: "uom" },
                {
                    data: null,
                    render: (data, type, row) => `<button class="btn btn-sm edit-parts" data-id="${row.id}"data-bs-toggle="tooltip" data-bs-placement="top" title="Edit parts">
                    <i class="fas fa-pen text-dark"></i>
                    </button> 
                    `
                },
            ],
            order: [[1, "asc"]],
            language: { url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" },
            initComplete: function () {
                initDataTableSearch(this.api());
            },
            destroy: true
        });
    }

    $("#exportExcelparts").on("click", () => window.location.href = "../modules/export_excel_parts");

}