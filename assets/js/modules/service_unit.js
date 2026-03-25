// ======================================================
// assets/js/service_unit.js (dengan Tab Report)
// ======================================================

function initPageScripts() {
    console.log("✅ service_unit.js with tabs loaded");

    let serviceBerkalaRowIndex = 1;
    let pergantianPartRowIndex = 1;

    // ======================================================
    // SET DEFAULT DATE FILTER (30 days ago - today)
    // ======================================================
    const today = new Date();
    const last30Days = new Date(today.getFullYear(), today.getMonth(), today.getDate() - 30);
    
    $('#filterTanggalAkhirBerkala, #filterTanggalAkhirPart').val(today.toISOString().split('T')[0]);
    $('#filterTanggalMulaiBerkala, #filterTanggalMulaiPart').val(last30Days.toISOString().split('T')[0]);

    // ======================================================
    // LOAD FILTER DROPDOWNS
    // ======================================================
    if (typeof window.loadDropdownData === 'function') {
        window.loadDropdownData($('#filterNopolBerkala'), 'register_unit', 'nopol', 'nopol', 'body');
        window.loadDropdownData($('#filterNopolPart'), 'register_unit', 'nopol', 'nopol', 'body');
    }

    // ======================================================
    // EVENT: PART NAME CHANGE (Auto-fill UoM)
    // ======================================================
    $(document).on('change', '.part-name', function() {
        const selectedText = $(this).find('option:selected').text();
        const $row = $(this).closest('tr');
        const $uomInput = $row.find('.item-uom');
        
        if (selectedText && selectedText !== 'Pilih part') {
            $.ajax({
                url: 'API/get_master_parts.php',
                type: 'GET',
                data: { part_name: selectedText },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success' && response.uom) {
                        $uomInput.val(response.uom);
                    } else {
                        $uomInput.val('');
                    }
                },
                error: function() {
                    console.error('Failed to get UoM');
                    $uomInput.val('');
                }
            });
        } else {
            $uomInput.val('');
        }
    });

    // ======================================================
    // DATATABLE 1: RIWAYAT SEMUA (TAB 1)
    // ======================================================
    if ($('#tabelService').length && !$.fn.DataTable.isDataTable('#tabelService')) {
        $('#tabelService').DataTable({
            ajax: {
                url: 'API/api_maintenance.php?action=riwayat',
                dataSrc: 'data',
                beforeSend: () => typeof window.showLoading === 'function' && window.showLoading(),
                complete: () => typeof window.hideLoading === 'function' && window.hideLoading(),
                error: function(xhr, error, thrown) {
                    console.error('Failed to load service data:', thrown);
                    showErrorToast('Gagal memuat data last service berkala.');
    
                }
            },
            columns: [
                { data: null, render: (d, t, r, m) => m.row + 1 },
                { data: 'no_transaksi' },
                { data: 'service_date' },
                { data: 'nopol' },
                { data: 'jenis' },
                { data: 'odometer' },
                { data: 'part_name' },
                { data: 'qty' },
                { data: 'uom' },
                { data: 'notes' },
                {
                    data: null,
                    render: row => `
                        <button class="btn btn-sm btn-warning edit-service" data-id="${row.id}" title="Edit">
                            <i class="fas fa-pen"></i>
                        </button>
                        <button class="btn btn-sm btn-danger delete-service" data-id="${row.id}" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </button>
                    `
                }
            ],
            order: [[2, 'desc']],
            language: { 
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json' 
            },
            scrollX: true,
            initComplete: function() {
                if (typeof window.initDataTableSearch === 'function') {
                    window.initDataTableSearch(this.api());
                }
            },
            destroy: true
        });
    }

    // ======================================================
    // DATATABLE 2: SERVICE BERKALA (TAB 2)
    // ======================================================
    let tableLastServiceBerkala;

function initTableLastServiceBerkala() {
    if ($.fn.DataTable.isDataTable('#tabelServiceBerkala')) {
        $('#tabelServiceBerkala').DataTable().destroy();
    }

    tableLastServiceBerkala = $('#tabelServiceBerkala').DataTable({
        ajax: {
            url: 'API/api_report_service.php',
            type: 'GET',
            data: { action: 'last_service_berkala' },
            dataSrc: 'data',
            beforeSend: () => typeof window.showLoading === 'function' && window.showLoading(),
            complete: () => typeof window.hideLoading === 'function' && window.hideLoading(),
            error: function(xhr) {
                console.error('Error loading last service berkala:', xhr.responseText);
                showErrorToast('Gagal memuat data last service.');
            }
        },
        columns: [
            { data: null, render: (d, t, r, m) => m.row + 1 },
            { data: 'nopol' },
            { data: 'merk' },
            { data: 'type' },
            {
                data: 'last_service_date',
                render: data => {
                    if (!data || data === null || data === '') {
                        return '<span class="badge bg-warning text-dark fw-bold px-3 py-2">Belum pernah service</span>';
                    }
                    const date = new Date(data);
                    return `<span class="text-success fw-bold"><i class="fas fa-check-circle"></i> ${date.toLocaleDateString('id-ID', { 
                        day: '2-digit', 
                        month: 'long', 
                        year: 'numeric' 
                    })}</span>`;
                }
            },
            {
                data: 'last_odometer',
                render: data => data ? parseInt(data).toLocaleString('id-ID') + ' KM' : '-'
            },
            {
                data: 'next_service_km',
                render: data => {
                    if (!data) return '<span class="text-muted">-</span>';
                    const km = parseInt(data).toLocaleString('id-ID');
                    return `<span class="badge bg-teal text-white fw-bold px-3 py-2 rounded-pill">${km} KM</span>`;
                }
            },
            { 
                data: 'parts_replaced', 
                render: data => data || '-'
            },
            { 
                data: 'created_by', 
                render: data => data || '-'
            },
            {
                data: null,
                render: function(data, type, row) {
                    if (!row.last_service_date) {
                        return '<span class="text-muted">-</span>';
                    }
                    return `<button class="btn btn-sm view-parts-btn" 
                                    data-transaksi="${row.no_transaksi}" 
                                    data-jenis="service_berkala"
                                    title="Lihat Part Diganti">
                                <i class="fas fa-eye"></i>
                            </button>`;
                }
        },
        ],
        order: [[4, 'asc']],
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json' },
        scrollX: true,
        // INI YANG PENTING: PAKAI initDataTableSearch DARI PROYEK LAMA KAMU!
        initComplete: function () {
            if (typeof window.initDataTableSearch === 'function') {
                window.initDataTableSearch(this.api());
            }
        }
    });
}

// Init saat tab dibuka
$('button[data-bs-target="#serviceBerkala"]').on('shown.bs.tab', function() {
    if (!tableLastServiceBerkala) {
        initTableLastServiceBerkala();
    } else {
        tableLastServiceBerkala.ajax.reload();
    }
});

// ======================================================
// TAB 3: LAST PERGANTIAN PART
// ======================================================
let tableLastPergantianPart;

function initTableLastPergantianPart() {
    if ($.fn.DataTable.isDataTable('#tabelPergantianPart')) {
        $('#tabelPergantianPart').DataTable().destroy();
    }

    tableLastPergantianPart = $('#tabelPergantianPart').DataTable({
        ajax: {
            url: 'API/api_report_service.php',
            type: 'GET',
            data: { action: 'last_pergantian_part' },
            dataSrc: 'data',
            beforeSend: () => typeof window.showLoading === 'function' && window.showLoading(),
            complete: () => typeof window.hideLoading === 'function' && window.hideLoading(),
            error: function(xhr) {
                console.error('Error loading last pergantian part:', xhr.responseText);
                showErrorToast('Gagal memuat data last pergantian part.');
            }
        },
        columns: [
            { data: null, render: (d, t, r, m) => m.row + 1 },
            { data: 'nopol' },
            { data: 'merk' },
            { data: 'type' },
            {
                data: 'last_service_date',
                render: data => {
                    if (!data || data === '' || data === null) {
                        return '<span class="badge bg-warning text-dark fw-bold px-3 py-2">Belum pernah service</span>';
                    }

                    const date = new Date(data);
                    const formattedDate = date.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'long',
                        year: 'numeric'
                    });

                    return `<span class="badge bg-success text-white fw-bold px-3 py-2">
                                <i class="fas fa-check-circle me-1"></i> ${formattedDate}
                            </span>`;
                }
            },
            {
                data: 'last_odometer',
                render: data => data ? parseInt(data).toLocaleString('id-ID') + ' KM' : '-'
            },
            { data: 'last_part_name', render: data => data || '-' },
            { 
                data: 'last_qty', 
                render: data => data ? parseFloat(data).toFixed(2) : '-'
            },
            { data: 'last_uom', render: data => data || '-' },
            { data: 'created_by', render: data => data || '-' },
            {
            data: null,
            render: function(data, type, row) {
                if (!row.last_service_date) {
                    return '<span class="text-muted">-</span>';
                }
                return `<button class="btn btn-sm view-parts-btn" 
                                data-transaksi="${row.no_transaksi}" 
                                data-jenis="pergantian_part"
                                title="Lihat Part Diganti">
                            <i class="fas fa-eye"></i>
                        </button>`;
            }
        }
        ],
        order: [[0, 'asc']],
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json' },
        scrollX: true,
        initComplete: function () {
            if (typeof window.initDataTableSearch === 'function') {
                window.initDataTableSearch(this.api());
            }
        }
    });
}

// Init saat tab dibuka
$('button[data-bs-target="#pergantianPart"]').on('shown.bs.tab', function() {
    if (!tableLastPergantianPart) {
        initTableLastPergantianPart();
    } else {
        tableLastPergantianPart.ajax.reload();
    }
});
    // ======================================================
    // MODAL SERVICE BERKALA
    // ======================================================
    
    $('#serviceBerkalaModal').on('shown.bs.modal', function() {
        if (typeof window.loadDropdownData === 'function') {
            window.loadDropdownData(
                $('#nopolServiceBerkala'),
                'register_unit',
                'nopol',
                'nopol',
                '#serviceBerkalaModal'
            );
        }
        
        if (typeof window.loadmasterpartsDropdown === 'function') {
            window.loadmasterpartsDropdown(
                $('#serviceBerkalaItemRows select[name="items[0][part_name]"]'),
                '#serviceBerkalaModal'
            );
        }
    });

    $('#addServiceBerkalaRow').on('click', function() {
        const newRow = `
            <tr>
                <td>
                    <select name="items[${serviceBerkalaRowIndex}][part_name]" 
                            class="form-select select2 part-name" 
                            data-index="${serviceBerkalaRowIndex}" required>
                        <option value="">Pilih part</option>
                    </select>
                </td>
                <td><input type="number" name="items[${serviceBerkalaRowIndex}][qty]" class="form-control" step="0.01" required></td>
                <td><input type="text" name="items[${serviceBerkalaRowIndex}][uom]" class="form-control item-uom" readonly></td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger removeServiceBerkalaRow">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>`;
        
        $('#serviceBerkalaItemRows').append(newRow);
        
        if (typeof window.loadmasterpartsDropdown === 'function') {
            window.loadmasterpartsDropdown(
                $(`select[name="items[${serviceBerkalaRowIndex}][part_name]"]`),
                '#serviceBerkalaModal'
            );
        }
        
        serviceBerkalaRowIndex++;
    });

    $('#serviceBerkalaItemTable').on('click', '.removeServiceBerkalaRow', function() {
        if ($('#serviceBerkalaItemRows tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            showErrorToast('Minimal harus ada satu baris item.');
        }
    });

    $('#serviceBerkalaModal').on('hidden.bs.modal', function() {
        $('#serviceBerkalaForm')[0].reset();
        $('#serviceBerkalaItemRows').html(`
            <tr>
                <td>
                    <select name="items[0][part_name]" class="form-select select2 part-name" data-index="0" required>
                        <option value="">Pilih part</option>
                    </select>
                </td>
                <td><input type="number" name="items[0][qty]" class="form-control" step="0.01" required></td>
                <td><input type="text" name="items[0][uom]" class="form-control item-uom" readonly></td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger removeServiceBerkalaRow">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `);
        serviceBerkalaRowIndex = 1;
        
        if (typeof window.loadmasterpartsDropdown === 'function') {
            window.loadmasterpartsDropdown(
                $('#serviceBerkalaItemRows select[name="items[0][part_name]"]'),
                '#serviceBerkalaModal'
            );
        }
    });

    $('#serviceBerkalaForm').on('submit', function(e) {
    e.preventDefault();
    const $submitBtn = $(this).find('button[type="submit"]');
    $submitBtn.prop('disabled', true);
   
    if (typeof window.showLoading === 'function') window.showLoading();

    $.ajax({
        url: 'modules/proses_service_berkala.php',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            if (typeof window.hideLoading === 'function') window.hideLoading();
            $submitBtn.prop('disabled', false);

            if (response.status === 'success') {
                $('#serviceBerkalaModal').modal('hide');

                // Reset form
                $('#serviceBerkalaForm')[0].reset();
                $('#serviceBerkalaItemRows').html($('#serviceBerkalaItemRows tr:first').clone());

                // Reload tabel
                if ($('#tabelService').length && $.fn.DataTable.isDataTable('#tabelService')) {
                    $('#tabelService').DataTable().ajax.reload();
                }
                if (tableLastServiceBerkala) tableLastServiceBerkala.ajax.reload();
                if (tableLastPergantianPart) tableLastPergantianPart.ajax.reload();

                // set time out
                setTimeout(function() {
                    showSuccessToast(
                        response.message || 'Service berkala berhasil disimpan!',
                        'Success!'
                    );
                }, 300); // 300ms lebih aman dari 200ms

            } else {
                showErrorToast(response.message || 'Gagal menyimpan data.');
            }
        },
        error: function(xhr) {
            if (typeof window.hideLoading === 'function') window.hideLoading();
            $submitBtn.prop('disabled', false);
            showErrorToast('Terjadi kesalahan pada server.');
            console.error('Error:', xhr.responseText);
        }
    });
});

    // ======================================================
    // MODAL PERGANTIAN PART
    // ======================================================
    
    $('#pergantianPartModal').on('shown.bs.modal', function() {
        if (typeof window.loadDropdownData === 'function') {
            window.loadDropdownData(
                $('#nopolPergantianPart'),
                'register_unit',
                'nopol',
                'nopol',
                '#pergantianPartModal'
            );
        }
        
        if (typeof window.loadmasterpartsDropdown === 'function') {
            window.loadmasterpartsDropdown(
                $('#pergantianPartItemRows select[name="items[0][part_name]"]'),
                '#pergantianPartModal'
            );
        }
    });

    $('#addPergantianRow').on('click', function() {
        const newRow = `
            <tr>
                <td>
                    <select name="items[${pergantianPartRowIndex}][part_name]" 
                            class="form-select select2 part-name" 
                            data-index="${pergantianPartRowIndex}" required>
                        <option value="">Pilih part</option>
                    </select>
                </td>
                <td><input type="number" name="items[${pergantianPartRowIndex}][qty]" class="form-control" step="0.01" required></td>
                <td><input type="text" name="items[${pergantianPartRowIndex}][uom]" class="form-control item-uom" readonly></td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger removePergantianRow">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>`;
        
        $('#pergantianPartItemRows').append(newRow);
        
        if (typeof window.loadmasterpartsDropdown === 'function') {
            window.loadmasterpartsDropdown(
                $(`select[name="items[${pergantianPartRowIndex}][part_name]"]`),
                '#pergantianPartModal'
            );
        }
        
        pergantianPartRowIndex++;
    });

    $('#pergantianPartTable').on('click', '.removePergantianRow', function() {
        if ($('#pergantianPartItemRows tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            showErrorToast('Minimal harus ada satu baris item.');
        }
    });

    $('#pergantianPartModal').on('hidden.bs.modal', function() {
        $('#pergantianPartForm')[0].reset();
        $('#pergantianPartItemRows').html(`
            <tr>
                <td>
                    <select name="items[0][part_name]" class="form-select select2 part-name" data-index="0" required>
                        <option value="">Pilih part</option>
                    </select>
                </td>
                <td><input type="number" name="items[0][qty]" class="form-control" step="0.01" required></td>
                <td><input type="text" name="items[0][uom]" class="form-control item-uom" readonly></td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger removePergantianRow">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `);
        pergantianPartRowIndex = 1;
        
        if (typeof window.loadmasterpartsDropdown === 'function') {
            window.loadmasterpartsDropdown(
                $('#pergantianPartItemRows select[name="items[0][part_name]"]'),
                '#pergantianPartModal'
            );
        }
    });

    $('#pergantianPartForm').on('submit', function(e) {
    e.preventDefault();
    const $submitBtn = $(this).find('button[type="submit"]');
    $submitBtn.prop('disabled', true);

    if (typeof window.showLoading === 'function') window.showLoading();

    $.ajax({
        url: 'modules/proses_pergantian_part.php',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            if (typeof window.hideLoading === 'function') window.hideLoading();
            $submitBtn.prop('disabled', false);

            if (response.status === 'success') {
                $('#pergantianPartModal').modal('hide');

                // Reset form
                $('#pergantianPartForm')[0].reset();
                $('#pergantianPartItemRows').html($('#pergantianPartItemRows tr:first').clone());

                // Reload semua tabel yang relevan
                if ($.fn.DataTable.isDataTable('#tabelService')) {
                    $('#tabelService').DataTable().ajax.reload();
                }
                if (typeof tableLastPergantianPart !== 'undefined') {
                    tableLastPergantianPart.ajax.reload();
                }
                if (typeof tableLastServiceBerkala !== 'undefined') {
                    tableLastServiceBerkala.ajax.reload();
                }

                // TOAST PASTI MUNCUL — PAKAI setTimeout!
                setTimeout(function() {
                    showSuccessToast(
                        response.message || 'Pergantian part berhasil disimpan!',
                        'Success!'
                    );
                }, 300);

            } else {
                showErrorToast(response.message || 'Gagal menyimpan pergantian part.');
            }
        },
        error: function(xhr) {
            if (typeof window.hideLoading === 'function') window.hideLoading();
            $submitBtn.prop('disabled', false);
            showErrorToast('Terjadi kesalahan pada server.');
            console.error('Error:', xhr.responseText);
        }
    });
});

    // ======================================================
    // EXPORT EXCEL
    // ======================================================
    $('#exportExcelService').on('click', function() {
        window.location.href = 'API/export_service.php';
    });

    // Event klik tombol View Parts
$(document).on('click', '.view-parts-btn', function() {
    const noTransaksi = $(this).data('transaksi');
    const jenis = $(this).data('jenis');

    // Update judul modal
    $('#modalTransaksiInfo').text(`Transaksi: ${noTransaksi} | ${jenis === 'service_berkala' ? 'Service Berkala' : 'Pergantian Part'}`);

    // Destroy dulu kalau sudah ada
    if ($.fn.DataTable.isDataTable('#tabelDetailParts')) {
        tabelDetailParts.destroy();
    }

    // Tampilkan modal dulu
    $('#detailPartsModal').modal('show');

    // Init DataTable
    tabelDetailParts = $('#tabelDetailParts').DataTable({
        ajax: {
            url: 'API/api_detail_parts.php',
            type: 'GET',
            data: {
                no_transaksi: noTransaksi,
                jenis: jenis
            },
            dataSrc: 'data',
            beforeSend: () => {
                $('#tabelDetailParts tbody').html('<tr><td colspan="5" class="text-center"><div class="spinner-border spinner-border-sm"></div> Loading...</td></tr>');
            },
            error: function(xhr) {
                console.error('Error loading detail parts:', xhr.responseText);
                $('#tabelDetailParts tbody').html('<tr><td colspan="5" class="text-danger text-center">Gagal memuat data</td></tr>');
            }
        },
        columns: [
            { data: null, render: (d, t, r, m) => m.row + 1 },
            { data: 'part_name', render: data => `<strong>${data}</strong>` },
            { 
                data: 'qty', 
                render: data => parseFloat(data).toLocaleString('id-ID', { minimumFractionDigits: 2 })
            },
            { data: 'uom', render: data => data || 'PCS' },
            { data: 'notes', render: data => data || '<em class="text-muted">-</em>' }
        ],
        order: [[0, 'asc']],
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/id.json' },
        scrollX: true,
        pageLength: 10,
        initComplete: function() {
            if (typeof window.initDataTableSearch === 'function') {
                window.initDataTableSearch(this.api());
            }
        },
        destroy: true
    });
});

    console.log('✅ service_unit.js with tabs initialized successfully');
}