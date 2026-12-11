/**
 * Damkar Majalengka - Sistem Informasi Surat
 */

document.addEventListener('DOMContentLoaded', () => {
    // Logo position selector
    document.querySelectorAll('.pos-option').forEach(el => {
        el.addEventListener('click', function () {
            document.querySelectorAll('.pos-option').forEach(o => o.classList.remove('active'));
            this.classList.add('active');
            const input = document.getElementById('logo_posisi');
            if (input) input.value = this.dataset.pos;
            updateLogoPreviewPos();
        });
    });

    // Logo file preview
    const logoInput = document.getElementById('logo_file');
    if (logoInput) {
        logoInput.addEventListener('change', function () {
            const file = this.files[0];
            const box = document.getElementById('logoPreviewBox');
            const uploader = document.getElementById('logoUploader');
            if (file && box) {
                const reader = new FileReader();
                reader.onload = e => {
                    box.innerHTML = `<img src="${e.target.result}" alt="Logo preview">`;
                    if (uploader) uploader.classList.add('has-logo');
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Size slider live update
    const sizeSlider = document.getElementById('logo_ukuran');
    const sizeLabel = document.getElementById('logoSizeLabel');
    if (sizeSlider && sizeLabel) {
        sizeSlider.addEventListener('input', () => {
            sizeLabel.textContent = sizeSlider.value + ' px';
        });
    }

    // WA share modal
    const waForm = document.getElementById('waShareForm');
    if (waForm) {
        waForm.addEventListener('submit', function (e) {
            e.preventDefault();
            let phone = document.getElementById('wa_phone').value.replace(/\D/g, '');
            if (phone.startsWith('0')) phone = '62' + phone.slice(1);
            if (!phone.startsWith('62')) phone = '62' + phone;
            const text = document.getElementById('wa_message').value;
            const url = `https://wa.me/${phone}?text=${encodeURIComponent(text)}`;
            window.open(url, '_blank');
            const modal = bootstrap.Modal.getInstance(document.getElementById('waModal'));
            if (modal) modal.hide();
        });
    }
});

function updateLogoPreviewPos() {
    // optional live preview if needed
}

function printLetter() {
    window.print();
}

function downloadWord(id) {
    window.location.href = `actions/export-word.php?id=${id}`;
}

function downloadExcel() {
    const params = new URLSearchParams(window.location.search);
    window.location.href = `actions/export-excel.php?${params.toString()}`;
}

function confirmDelete(id) {
    if (confirm('Yakin ingin menghapus surat ini? Data tidak dapat dikembalikan.')) {
        window.location.href = `actions/delete-surat.php?id=${id}`;
    }
}
