// ======================================================
// inspection_detail.js — VERSI FINAL SUPER CEPAT
// ======================================================

function initPageScripts() {
    console.log("Modul inspection_detail.js aktif!");

    // Re-init tooltip
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        bootstrap.Tooltip.getInstance(el)?.dispose();
        new bootstrap.Tooltip(el);
    });

    // Scroll otomatis ke rekomendasi kalau ada
    const rekomendasi = document.querySelector('.bg-danger');
    if (rekomendasi && rekomendasi.textContent.trim()) {
        rekomendasi.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // Toast sukses
    if (typeof showSuccessToast === 'function') {
        setTimeout(() => showSuccessToast('Detail inspeksi siap!', 'Success'), 500);
    }
}

// ======================================================
// PDF — LANGSUNG JALAN TANPA NUNGGU
// ======================================================
window.generatePDF = function(id) {
    const buttons = document.querySelectorAll('button');
    buttons.forEach(btn => btn.style.visibility = 'hidden');

    Swal.fire({
        title: 'Membuat PDF...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    // TAMBAHAN INI YANG BIKIN KECIL DARI 45MB JADI <1MB
    const element = document.querySelector('.container-fluid');
    const originalStyle = element.style.cssText;

    // 1. Paksa semua gambar jadi kecil & low quality
    const images = element.querySelectorAll('img');
    images.forEach(img => {
        img.style.imageRendering = 'pixelated';
        img.style.maxWidth = '200px';
        img.style.height = 'auto';
    });

    html2canvas(element, {
        scale: 1.5,                    // Turunkan dari 2 → 1.5 (cukup tajam)
        useCORS: true,
        backgroundColor: '#ffffff',
        logging: false,
        imageTimeout: 15000,
        removeContainer: true,
        // YANG PALING PENTING:
        allowTaint: false,
        foreignObjectRendering: false,
        // Paksa kompresi
        onclone: (clonedDoc) => {
            // Hapus background image kalau ada
            clonedDoc.body.style.background = 'white';
            clonedDoc.querySelectorAll('*').forEach(el => {
                const style = window.getComputedStyle(el);
                if (style.backgroundImage && style.backgroundImage !== 'none') {
                    el.style.backgroundImage = 'none';
                    el.style.background = 'white';
                }
            });
        }
    }).then(canvas => {
        // Kembalikan style asli
        element.style.cssText = originalStyle;

        const imgData = canvas.toDataURL('image/jpeg', 0.75); // JPEG + quality 75%
        const pdf = new window.jsPDF('p', 'mm', 'a4');

        const imgWidth = 210;
        const imgHeight = (canvas.height * imgWidth) / canvas.width;
        const maxHeight = 280;

        pdf.addImage(imgData, 'JPEG', 0, 10, imgWidth, imgHeight > maxHeight ? maxHeight : imgHeight);

        buttons.forEach(btn => btn.style.visibility = '');

        Swal.fire({
            icon: 'success',
            title: 'PDF Siap!',
            text: 'Ukuran kecil & rapi',
            timer: 1500,
            showConfirmButton: false
        });

        const nopol = document.querySelector('h3.text-white')?.textContent.trim() || 'Kendaraan';
        pdf.save(`Laporan_Inspeksi_${nopol.replace(/[^a-zA-Z0-9]/g, '_')}_${new Date().toISOString().slice(0,10)}.pdf`);
    }).catch(err => {
        element.style.cssText = originalStyle;
        buttons.forEach(btn => btn.style.visibility = '');
        Swal.fire('Error', 'Gagal membuat PDF: ' + err.message, 'error');
    });
};

// Jalankan init
window.initPageScripts = initPageScripts;
document.addEventListener('DOMContentLoaded', initPageScripts);