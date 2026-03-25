// ======================================================
// GLOBAL FUNCTIONS - LOAD ONCE (SPA READY)
// ======================================================
// File ini di-load SEKALI di index.html dan tidak perlu reload
(function() {
    'use strict';

    // Cegah double initialization
    if (window.FIS_GLOBAL_LOADED) {
        console.warn("⚠️ Global functions already loaded, skipping re-initialization");
        return;
    }

    console.log("🚀 Loading global functions...");

    // ======================================================
    // SESSION MANAGEMENT
    // ======================================================
    const SESSION_CONFIG = {
        idleTimeout: 1200000,    // 20 menit
        warningTimeout: 1140000, // 19 menit
        checkInterval: 60000     // 1 menit
    };

    let idleTimer, warningTimer, sessionExtended = false;
    let lastServerUpdate = Date.now();

    // PERBAIKAN 1: Update activity ke server secara periodik
    function updateLastActivity() {
        try {
            window.tempStorage = window.tempStorage || {};
            window.tempStorage.lastActivity = Date.now();
            
            // Update ke server setiap 30 detik sekali (throttling)
            if (Date.now() - lastServerUpdate > SESSION_CONFIG.updateInterval) {
                $.ajax({
                    url: "update_activity.php",
                    type: "POST",
                    dataType: "json",
                    cache: false,
                    success: function(response) {
                        if (response.status === "updated") {
                            lastServerUpdate = Date.now();
                            console.log("✅ Activity updated on server");
                        }
                    },
                    error: function() {
                        console.warn("⚠️ Failed to update activity on server");
                    }
                });
            }
            
            resetIdleTimer();
        } catch (e) {
            console.warn('Storage not available:', e);
        }
    }

    function showWarning() {
        Swal.fire({
            icon: "warning",
            title: "Session About to Expire",
            text: "Your session will expire in 1 minute. Do you want to extend your session?",
            showCancelButton: true,
            confirmButtonText: "Yes, Extend Session",
            cancelButtonText: "No, Logout",
            timer: 60000,
            timerProgressBar: true,
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "extend_session.php",
                    type: "POST",
                    success: function (response) {
                        if (response.status === "extended") {
                            sessionExtended = true;
                            lastServerUpdate = Date.now();
                            updateLastActivity();
                            Swal.fire({
                                icon: "success",
                                title: "Session Extended",
                                text: "Your session has been extended.",
                                timer: 2000,
                                showConfirmButton: false,
                            });
                        }
                    },
                    error: function () {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: "Failed to extend session. Please login again.",
                        }).then(() => {
                            window.location.href = "/login?message=session_expired";
                        });
                    },
                });
            } else {
                clearTimeout(idleTimer);
                Swal.fire({
                    icon: "warning",
                    title: "Session Time Expired",
                    text: "Please login again.",
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: true,
                    confirmButtonText: "Login Again",
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = "/login?message=session_expired";
                    }
                });
            }
        });
    }

    function resetIdleTimer() {
        clearTimeout(idleTimer);
        clearTimeout(warningTimer);
        sessionExtended = false;

        warningTimer = setTimeout(() => {
            if (!sessionExtended) showWarning();
        }, SESSION_CONFIG.warningTimeout);

        idleTimer = setTimeout(() => {
            if (!sessionExtended) {
                clearTimeout(warningTimer);
                Swal.fire({
                    icon: "warning",
                    title: "Session Time Expired",
                    text: "Please login again.",
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: true,
                    confirmButtonText: "Login Again",
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = "/login?message=session_expired";
                    }
                });
            }
        }, SESSION_CONFIG.idleTimeout);
    }

    // Event delegation untuk activity tracking (SPA friendly)
    $(document).on("mousemove keydown click", updateLastActivity);

    // PERBAIKAN 2: Hapus interval check yang tidak perlu
    // Tidak perlu check lastActivity dari tempStorage karena sudah di-handle oleh idleTimer

    // PERBAIKAN 3: Server-side session check - lebih jarang (setiap 2 menit)
    setInterval(() => {
        $.ajax({
            url: "check_session.php",
            type: "GET",
            dataType: "json",
            cache: false,
            success: function (response) {
                if (response.status === "expired") {
                    clearTimeout(idleTimer);
                    clearTimeout(warningTimer);
                    Swal.fire({
                        icon: "warning",
                        title: "Session Time Expired",
                        text: "Please login again.",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: true,
                        confirmButtonText: "Login Again",
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = "/login.php?message=session_expired";
                        }
                    });
                }
            },
            error: function () {
                console.error("Failed to check session on server");
            },
        });
    }, 120000); // Ubah dari 60000 (1 menit) ke 120000 (2 menit)

    // Initialize idle timer
    resetIdleTimer();

    // ======================================================
    // DATATABLE SEARCH BOX
    // ======================================================
    window.initDataTableSearch = function(api) {
    // Fungsi debounce untuk menunda eksekusi sampai user berhenti mengetik
    function debounce(fn, delay = 400) {
        let timer;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delay);
        };
    }

    api.columns().eq(0).each(function (colIdx) {
        if (colIdx === api.columns().count() - 1) return; // skip kolom terakhir (misal "Action")

        const $input = $('input', api.column(colIdx).header());
        if ($input.length && !$input.data('init-search')) {

            // Tandai agar tidak di-bind ulang
            $input.data('init-search', true);

            // Handle Ctrl + A
            $input.on('keydown', function (e) {
                if (e.ctrlKey && e.keyCode === 65) {
                    e.preventDefault();
                    $(this).select();
                }
            });

            // Event ketik dengan debounce agar tidak draw setiap karakter
            $input.on('keyup change clear', debounce(function (e) {
                const value = this.value;
                api.column(colIdx).search(value).draw();
            }, 400));

            // Klik fokus + select text
            $input.on('click', function (e) {
                e.stopPropagation();
                $(this).focus().select();
            });
        }
    });
};

    // ======================================================
    // TOOLTIP INITIALIZATION (Event Delegation untuk SPA)
    // ======================================================
    // Inisialisasi tooltip untuk elemen dengan attribute [title]
    $(document).ready(function() {
        initializeTooltips();
    });

    // Function untuk inisialisasi semua tooltip
    function initializeTooltips() {
        $('button[title], a[title], [data-bs-toggle="tooltip"]').each(function() {
            if (!$(this).data('bs-tooltip-initialized')) {
                new bootstrap.Tooltip(this, {
                    container: 'body',
                    boundary: 'viewport',
                    placement: $(this).data('bs-placement') || 'top',
                    trigger: 'hover'
                });
                $(this).data('bs-tooltip-initialized', true);
            }
        });
    }
    
    // Re-initialize tooltip setelah konten dinamis dimuat (untuk SPA)
    $(document).on('DOMNodeInserted', function() {
        // Debounce untuk performance
        clearTimeout(window.tooltipTimeout);
        window.tooltipTimeout = setTimeout(function() {
            initializeTooltips();
        }, 100);
    });
    
    // Event delegation untuk mouseenter (backup untuk elemen dinamis)
    $(document).on('mouseenter', '[data-bs-toggle="tooltip"], button[title], a[title]', function () {
        if (!$(this).data('bs-tooltip-initialized')) {
            if ($(this).is(':visible')) {
                const tooltip = new bootstrap.Tooltip(this, {
                    container: 'body',
                    boundary: 'viewport',
                    placement: $(this).data('bs-placement') || 'top',
                    trigger: 'hover'
                });
                $(this).data('bs-tooltip-initialized', true);
                tooltip.show();
            }
        } else {
            const existingTooltip = bootstrap.Tooltip.getInstance(this);
            if (existingTooltip) {
                existingTooltip.show();
            }
        }
    });
    
    // Event untuk hide tooltip
    $(document).on('mouseleave', '[data-bs-toggle="tooltip"], button[title], a[title]', function () {
        const tooltipInstance = bootstrap.Tooltip.getInstance(this);
        if (tooltipInstance) {
            tooltipInstance.hide();
        }
    });
    
    // Dispose tooltip ketika elemen akan dihapus (cleanup)
    $(document).on('DOMNodeRemoved', function(e) {
        const tooltipInstance = bootstrap.Tooltip.getInstance(e.target);
        if (tooltipInstance) {
            tooltipInstance.dispose();
        }
    });


    // ======================================================
    // DROPDOWN Region Nopol
    // ======================================================
    window.loadDropdownData = function($select, table, column, display, modalId) {
    return $.ajax({
        url: "API/get_region_nopol.php",
        type: "GET",
        data: { table, column, display },
        dataType: "json",
        success: function (response) {
            if (response.status === "success") {
                // DIPERBAIKI: Gunakan tanda kurung biasa
                $select.empty().append(`<option value="">Pilih ${display.charAt(0).toUpperCase() + display.slice(1)}</option>`);
                
                response.data.forEach(item => {
                    $select.append(new Option(item.text, item.id));
                });
                
                // Destroy select2 jika sudah ada
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }
                
                // Inisialisasi Select2
                $select.select2({
                    width: "100%",
                    dropdownParent: modalId ? $(modalId) : null,
                    allowClear: true,
                    placeholder: `Pilih ${display.charAt(0).toUpperCase() + display.slice(1)}`,
                    language: {
                        noResults: () => "Data tidak ditemukan",
                        searching: () => "Mencari..."
                    },
                });
            } else {
                console.error("Failed to load data:", response.message);
            }
        },
        error: function (xhr) {
            console.error("Error loading dropdown:", xhr.responseText);
        },
    });
};



    window.loadInspectionOptions = function(modalId) {
    return $.ajax({
        url: "API/dropdownlist.php",
        type: "GET",
        dataType: "json",
        success: function (response) {
            if (response.status === 'success') {
                const data = response.data;
                
                // Group options by field_name
                const groupedData = {};
                data.forEach(item => {
                    if (!groupedData[item.field_name]) {
                        groupedData[item.field_name] = [];
                    }
                    groupedData[item.field_name].push(item);
                });
                
                // Populate each select dropdown
                Object.keys(groupedData).forEach(fieldName => {
                    const $select = $(`select[name="${fieldName}"]`, modalId);
                    
                    if ($select.length > 0) {
                        // Clear only the options, not the select element
                        $select.empty().append('<option value="">-- Pilih Option --</option>');
                        
                        // Add new options
                        groupedData[fieldName].forEach(option => {
                            $select.append(
                                `<option value="${option.option_value}">${option.option_label}</option>`
                            );
                        });
                        
                        // Initialize Select2 if available
                        if (typeof $.fn.select2 !== 'undefined' && !$select.hasClass('select2-hidden-accessible')) {
                            $select.select2({
                                placeholder: "Pilih Option",
                                allowClear: true,
                                dropdownParent: $(modalId),
                                width: '100%'
                            });
                        }
                    } else {
                        console.warn(`⚠️ Select not found: ${fieldName}`);
                    }
                });
                
                console.log('✅ Inspection options loaded successfully');
            } else {
                throw new Error(response.message || 'Failed to load options');
            }
        },
        error: function (xhr, status, error) {
            console.error('❌ Error loading inspection options:', error);
            console.log('Response:', xhr.responseText);
            
            Swal.fire({
                icon: "error",
                title: "Gagal",
                text: "Gagal memuat options dari server!",
                footer: `Error: ${error}`
            });
        }
    });
};

window.loadmasterpartsDropdown = function($select, modalId) {
        return $.ajax({
            url: "API/get_master_parts",
            type: "GET",
            data: {
                table: "master_parts",
                column: "part_name",
                display: "part_name",
               
            },
            dataType: "json",
            success: function (response) {
                if (response.status === "success" && response.data) {
                    $select.empty().append('<option value="">Pilih masterparts</option>');
                    response.data.forEach(item => {
                        $select.append(new Option(item.text, item.id));
                    });

                    // Destroy select2 jika sudah ada
                    if ($select.hasClass('select2-hidden-accessible')) {
                        $select.select2('destroy');
                    }

                    $select.select2({
                        width: "100%",
                        dropdownParent: modalId ? $(modalId) : null,
                        allowClear: true,
                        placeholder: "Pilih masterparts",
                        language: {
                            noResults: () => "Data masterparts tidak ditemukan",
                            searching: () => "Mencari..."
                        },
                    });
                } else {
                    console.error("Failed to load masterparts:", response.message || "Data kosong");
                    $select.empty().append('<option value="">Pilih masterparts</option>');
                }
            },
            error: function (xhr) {
                console.error("Error loading masterparts:", xhr.responseText);
                Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: "Gagal memuat data masterparts. Silakan periksa koneksi atau server.",
                });
                $select.empty().append('<option value="">Pilih masterparts</option>');
            },
        });
    };

    // ======================================================
    // LOADING INDICATOR
    // ======================================================
    window.showLoading = function(message = 'Loading...') {
        Swal.fire({
            title: message,
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    };

    window.hideLoading = function() {
        Swal.close();
    };


    // ======================================================
    // CLEANUP FUNCTION (untuk destroy DataTable, Select2, dll saat page change)
    // ======================================================
    window.cleanupPage = function() {
    // Destroy all DataTables
    if ($.fn.DataTable.isDataTable) {
        $.fn.dataTable.tables({ visible: true, api: true }).each(function() {
            $(this).DataTable().destroy();
        });
    }

    // Destroy all Select2
    $('.select2-hidden-accessible').select2('destroy');

    // BENAR: Dispose tooltip Bootstrap (INI YANG HARUS DIGANTI!)
    $('[data-bs-toggle="tooltip"]').tooltip('dispose');

    // Hapus manual DOM tooltip yang mungkin masih nyangkut
    $('.tooltip').remove();

    // Tutup SweetAlert
    Swal.close();

    console.log("Page cleanup completed");
};

    //  fungsi timer
    
    window.initRealtimeClock = function() {
        function updateClock() {
            const now = new Date();
            
            // Convert ke WIB (GMT+7) menggunakan toLocaleString
            const options = {
                timeZone: 'Asia/Jakarta',
                year: 'numeric',
                month: 'long',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            };
            
            const formatter = new Intl.DateTimeFormat('en-US', options);
            const parts = formatter.formatToParts(now);
            
            // Parse hasil format
            let day, month, year, hour, minute, second;
            
            parts.forEach(part => {
                if (part.type === 'day') day = part.value;
                if (part.type === 'month') month = part.value;
                if (part.type === 'year') year = part.value;
                if (part.type === 'hour') hour = part.value;
                if (part.type === 'minute') minute = part.value;
                if (part.type === 'second') second = part.value;
            });
            
            // Update setiap button
            $('#dayBtn').text(day);
            $('#monthBtn').text(month);
            $('#yearBtn').text(year);
            $('#timeBtn').text(`${hour}:${minute}:${second} WIB`);
        }

        // Jalankan saat pertama kali
        updateClock();

        // Update setiap 1 detik (1000 millisecond)
        setInterval(updateClock, 1000);
    };

    // Panggil fungsi saat DOM siap
    $(document).ready(function() {
        window.initRealtimeClock();
    });

    // Mark as loaded
    window.FIS_GLOBAL_LOADED = true;
    console.log("✅ Global functions loaded successfully");

})();