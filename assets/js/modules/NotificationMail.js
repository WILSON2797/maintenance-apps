function initPageScripts() {
  console.log("notification.js loaded");
  let isUpdating = false;

  // ========================================
  // HELPER: Update tooltip dengan benar & aman
  // ========================================
  function updateTooltip($label) {
    if (!$label || $label.length === 0) return;

    const $input = $label.find('.toggle-notificationmail-status');
    const isChecked = $input.is(':checked');
    const tooltipText = isChecked
      ? "Nonaktifkan"
      : "Aktifkan";

    // Hapus tooltip lama jika ada
    if ($label.data('bs.tooltip')) {
      $label.tooltip('dispose');
    }

    // Set title (Bootstrap 5 wajib pakai title, bukan hanya data-original-title)
    $label
      .attr('title', tooltipText)
      .tooltip({
        placement: 'top',
        trigger: 'hover focus',
        container: 'body',        // PALING PENTING! biar tidak ikut table cell
        delay: { show: 100, hide: 100 }
      });
  }

  // Reset form modal
  $("#notificationmailModal").on("shown.bs.modal hidden.bs.modal", function () {
    $("#notificationmailForm")[0].reset();
  });

  // Submit form tambah/edit
  $("#notificationmailForm").on("submit", function (e) {
    e.preventDefault();
    const $submitBtn = $(this).find('button[type="submit"]');
    $submitBtn.prop("disabled", true);
    showLoading();

    $.ajax({
      url: "modules/submit_notficationmail",
      type: "POST",
      data: $(this).serialize(),
      dataType: "json",
      success: function (response) {
        hideLoading();
        $submitBtn.prop("disabled", false);

        if (response.status === "success") {
          $("#notificationmailModal").modal("hide");
          $("#tabelnotificationmail").DataTable().ajax.reload(null, false);
          showSuccessToast(response.message || 'Notification Mail berhasil disimpan!', 'Success');
        } else {
          showErrorToast(response.message || 'Gagal menyimpan data.', 'Error');
        }
      },
      error: function () {
        hideLoading();
        $submitBtn.prop("disabled", false);
        showErrorToast('Terjadi kesalahan server saat menyimpan.', 'Error');
      }
    });
  });

  // ========================================
  // DATATABLE INIT
  // ========================================
  if (!$.fn.DataTable.isDataTable('#tabelnotificationmail')) {
    $("#tabelnotificationmail").DataTable({
      ajax: {
        url: "API/data_table_notificationmail",
        dataSrc: "data",
        error: function (xhr, error, thrown) {
          hideLoading();
          console.error('DataTable error:', error, thrown);
          showErrorToast('Gagal memuat data notification mail.', 'Error');
        }
      },
      columns: [
        {
          data: null,
          render: (d, t, r, meta) => meta.row + meta.settings._iDisplayStart + 1,
          orderable: false,
          searchable: false
        },
        { data: "nama" },
        { data: "created_at" },
        {
          data: "status",
          render: function (data) {
            const s = (data || '').toString().toLowerCase();
            return s === "active"
              ? '<span class="badge bg-success">Active</span>'
              : '<span class="badge bg-dark">Inactive</span>';
          }
        },
        {
          data: null,
          orderable: false,
          searchable: false,
          render: function (data, type, row) {
            if (type !== 'display') return '';

            const isActive = (row.status || '').toString().toLowerCase() === 'active';
            return `
              <label class="toggle-switch mb-0" title="">
                <input type="checkbox"
                       class="toggle-notificationmail-status"
                       data-id="${row.id || ''}"
                       ${isActive ? 'checked' : ''}>
                <span class="toggle-slider"></span>
              </label>`;
          }
        }
      ],
      order: [[0, "asc"]],
      language: {
        url: "https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
      },
      initComplete: function () {
        initDataTableSearch(this.api());
        console.log("DataTable notification mail initialized");
      },

      // ========================================
      // DRAW CALLBACK – INI YANG PALING KRUSIAL
      // ========================================
      drawCallback: function () {
        // 1. Bersihkan SEMUA tooltip yang mungkin masih "hidup" (ghost tooltip)
        $('body').find('.tooltip').remove(); // hapus DOM tooltip lama

        // Cara paling aman untuk Bootstrap 4/5
        $(document).find('[data-bs-tooltip], [title]').each(function () {
          if ($(this).data('bs.tooltip')) {
            $(this).tooltip('dispose');
          }
        });

        // 2. Inisialisasi ulang tooltip untuk setiap toggle yang baru dirender
        $('.toggle-switch').each(function () {
          updateTooltip($(this));
        });
      }
    });
  }

  // ========================================
  // TOGGLE STATUS (CHANGE EVENT)
  // ========================================
  $(document).off("change", ".toggle-notificationmail-status").on("change", ".toggle-notificationmail-status", function () {
    if (isUpdating) return;

    const $input = $(this);
    const $label   = $input.closest('.toggle-switch');
    const $row    = $input.closest('tr');
    const id      = $input.data("id");
    const newStatus = $input.is(":checked") ? "active" : "inactive";

    isUpdating = true;
    showLoading('Memperbarui status...');

    $.ajax({
      url: "modules/update_notificationmail_status",
      type: "POST",
      data: { id: id, status: newStatus },
      dataType: "json",
      success: function (response) {
        hideLoading();

        if (response.status !== "success") {
          // Rollback UI
          $input.prop("checked", !newStatus);
          updateTooltip($label);

          showErrorToast(response.message || 'Gagal update status.', 'Error');
        } else {
          // Update tooltip sesuai status baru
          updateTooltip($label);

          // Update badge status badge tanpa reload penuh
          const $badge = $row.find('td:eq(3) .badge');
          if (newStatus === "active") {
            $badge.removeClass('bg-dark').addClass('bg-success').text('Active');
          } else {
            $badge.removeClass('bg-success').addClass('bg-dark').text('Inactive');
          }

          showSuccessToast(response.message || 'Status berhasil diperbarui.', 'Success');

          // Reload table tapi tetap di halaman yang sama
          $("#tabelnotificationmail").DataTable().ajax.reload(null, false);
        }
      },
      error: function (xhr) {
        hideLoading();

        // Rollback
        $input.prop("checked", !newStatus);
        updateTooltip($label);

        let msg = "Terjadi kesalahan server.";
        try {
          const res = JSON.parse(xhr.responseText);
          msg = res.message || msg;
        } catch (e) {}

        showErrorToast(msg, 'Error');
      },
      complete: function () {
        isUpdating = false;
      }
    });
  });

  // Export Excel
  $("#exportExcelnotificationmail").on("click", function () {
    window.location.href = "../API/export_notificationmail";
  });

  // ========================================
  // CLEANUP KETIKA PAGE DITINGGALKAN (penting untuk SPA)
  // ========================================
  window.cleanupNotificationMailPage = function () {
    if ($.fn.DataTable.isDataTable('#tabelnotificationmail')) {
      $("#tabelnotificationmail").DataTable().destroy();
    }

    // Bersihkan semua tooltip yang mungkin masih ada
    $('body').find('.tooltip').remove();
    $('.toggle-switch').tooltip('dispose');

    // Hapus event handlers
    $("#notificationmailForm").off("submit");
    $("#notificationmailModal").off("shown.bs.modal hidden.bs.modal");
    $(document).off("change", ".toggle-notificationmail-status");
    $("#exportExcelnotificationmail").off("click");

    console.log("Notification mail page cleaned up");
  };
}