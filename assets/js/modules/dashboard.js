// ======================================================
// assets/js/modules/dashboard.js
// Modul khusus halaman dashboard (SPA friendly)
// ======================================================

function initPageScripts() {
    console.log("✅ dashboard.js loaded");

    // ======================================================
    // 1️⃣ Variabel Global
    // ======================================================
    let inventoryChart = null;
    let stockPieChart = null;

    // ======================================================
    // 2️⃣ Load Dashboard Data
    // ======================================================
    function loadDashboardData(region = '') {
        console.log("🔄 Loading dashboard data for region:", region || "All");
        
        if (typeof window.showLoading === "function") {
            window.showLoading('Loading dashboard data...');
        }

        $.ajax({
            url: 'API/dashboard_stats.php',
            type: 'GET',
            data: { region: region },
            dataType: 'json',
            success: function(response) {
                if (typeof window.hideLoading === "function") {
                    window.hideLoading();
                }

                if (response.status === 'success') {
                    console.log("✅ Dashboard data loaded:", response.data);
                    
                    // Update cards
                    updateSummaryCards(response.data);
                    
                    // Update charts
                    updateInventoryChart(response.chartData);
                    updateStockPieChart(response.data);
                    
                } else {
                    console.error("❌ No data received from server");
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Data',
                        text: 'Tidak ada data untuk region yang dipilih',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            },
            error: function(xhr, status, error) {
                if (typeof window.hideLoading === "function") {
                    window.hideLoading();
                }
                
                console.error("❌ Failed to load dashboard data:", error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat data dashboard. Silakan refresh halaman.'
                });
            }
        });
    }

    // ======================================================
    // 3️⃣ Update Summary Cards
    // ======================================================
    function updateSummaryCards(data) {
        $('#totalUnit').text(formatNumber(data.total_unit || 0));
        $('#kirActive').text(formatNumber(data.kir_active || 0));
        $('#stnkActive').text(formatNumber(data.stnk_active || 0));
        $('#taxActive').text(formatNumber(data.tax_active || 0));
        $('#kirInactive').text(formatNumber(data.kir_inactive || 0));
        $('#stnkInactive').text(formatNumber(data.stnk_inactive || 0));
        $('#taxInactive').text(formatNumber(data.tax_inactive || 0));
        
        console.log("✅ Summary cards updated");
    }

    // ======================================================
    // 4️⃣ Update Inventory Chart (Bar Chart by Region)
    // ======================================================
    function updateInventoryChart(chartData) {
        const ctx = document.getElementById('inventoryChart');
        if (!ctx) {
            console.warn("⚠️ inventoryChart canvas not found");
            return;
        }

        // Destroy existing chart
        if (inventoryChart) {
            inventoryChart.destroy();
        }

        // Prepare data
        const regions = chartData.map(item => item.region || 'Unknown');
        const totals = chartData.map(item => parseInt(item.total) || 0);
        const kirInactive = chartData.map(item => parseInt(item.kir_inactive) || 0);
        const stnkInactive = chartData.map(item => parseInt(item.stnk_inactive) || 0);
        const taxInactive = chartData.map(item => parseInt(item.tax_inactive) || 0);

        // Create new chart
        inventoryChart = new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: regions,
                datasets: [
                    {
                        label: 'Total Unit',
                        data: totals,
                        backgroundColor: 'rgba(78, 115, 223, 0.8)',
                        borderColor: 'rgb(78, 115, 223)',
                        borderWidth: 2
                    },
                    {
                        label: 'Kir In-Active',
                        data: kirInactive,
                        backgroundColor: 'rgba(231, 74, 59, 0.8)',
                        borderColor: 'rgb(231, 74, 59)',
                        borderWidth: 2
                    },
                    {
                        label: 'STNK In-Active',
                        data: stnkInactive,
                        backgroundColor: 'rgba(246, 194, 62, 0.8)',
                        borderColor: 'rgb(246, 194, 62)',
                        borderWidth: 2
                    },
                    {
                        label: 'Tax In-Active',
                        data: taxInactive,
                        backgroundColor: 'rgba(54, 185, 204, 0.8)',
                        borderColor: 'rgb(54, 185, 204)',
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom'
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        padding: 12,
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + formatNumber(context.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return formatNumber(value);
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        console.log("✅ Inventory chart updated");
    }

    // ======================================================
    // 5️⃣ Update Stock Pie Chart (Inactive Documents)
    // ======================================================
    function updateStockPieChart(data) {
        const ctx = document.getElementById('stockPieChart');
        if (!ctx) {
            console.warn("⚠️ stockPieChart canvas not found");
            return;
        }

        // Destroy existing chart
        if (stockPieChart) {
            stockPieChart.destroy();
        }

        const kirInactive = parseInt(data.kir_inactive) || 0;
        const stnkInactive = parseInt(data.stnk_inactive) || 0;
        const taxInactive = parseInt(data.tax_inactive) || 0;
        const total = kirInactive + stnkInactive + taxInactive;

        // Create new chart
        stockPieChart = new Chart(ctx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Kir In-Active', 'STNK In-Active', 'Tax In-Active'],
                datasets: [{
                    data: [kirInactive, stnkInactive, taxInactive],
                    backgroundColor: [
                        'rgba(231, 74, 59, 0.8)',
                        'rgba(246, 194, 62, 0.8)',
                        'rgba(54, 185, 204, 0.8)'
                    ],
                    borderColor: [
                        'rgb(231, 74, 59)',
                        'rgb(246, 194, 62)',
                        'rgb(54, 185, 204)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        padding: 12,
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return label + ': ' + formatNumber(value) + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });

        console.log("✅ Stock pie chart updated");
    }

    // ======================================================
    // 6️⃣ Region Filter Change Event
    // ======================================================
    $('#whFilter').on('change', function() {
        const selectedRegion = $(this).val();
        console.log("🏢 Region filter changed to:", selectedRegion || "All");
        loadDashboardData(selectedRegion);
    });

    // ======================================================
    // 7️⃣ Helper Function - Format Number
    // ======================================================
    function formatNumber(num) {
        if (num === null || num === undefined) return '0';
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }

    // ======================================================
    // 8️⃣ Cleanup Function
    // ======================================================
    window.cleanupDashboard = function() {
        // Destroy charts
        if (inventoryChart) {
            inventoryChart.destroy();
            inventoryChart = null;
        }
        if (stockPieChart) {
            stockPieChart.destroy();
            stockPieChart = null;
        }
        
        // Remove event listeners
        $('#whFilter').off('change');
        
        console.log("🧹 Dashboard cleanup completed");
    };

    // ======================================================
    // 9️⃣ Initialize Dashboard
    // ======================================================
    function initDashboard() {
        console.log("🚀 Initializing dashboard...");
        
        // Load data berdasarkan region yang dipilih di dropdown
        const selectedRegion = $('#whFilter').val();
        loadDashboardData(selectedRegion);
    }

    // ======================================================
    // 🔟 Auto Initialize on Page Load
    // ======================================================
    setTimeout(function() {
        if (typeof Chart === 'undefined') {
            console.error("❌ Chart.js library not loaded!");
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Chart.js library tidak ditemukan. Silakan periksa koneksi internet Anda.'
            });
        } else {
            initDashboard();
        }
    }, 100);

    console.log("✅ All dashboard event handlers initialized");
}

// Export function untuk SPA
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { initPageScripts };
}