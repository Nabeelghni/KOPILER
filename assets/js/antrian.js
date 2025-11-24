// Antrian - localStorage based
const STORAGE_KEY = 'kopiler_antrian';

let antrian = [];

document.addEventListener('DOMContentLoaded', () => {
    loadAntrian();
    renderAntrian();
    
    // Event listeners untuk menu cards
    document.querySelectorAll('.menu-card-antrian').forEach(card => {
        card.addEventListener('click', () => {
            const menuData = {
                id: parseInt(card.dataset.id, 10),
                name: card.dataset.name,
                price: parseFloat(card.dataset.price) || 0,
                image: card.dataset.image,
                timestamp: Date.now()
            };
            addToAntrian(menuData);
        });
    });
    
    // Clear all button
    const btnClearAll = document.getElementById('btn-clear-all');
    if (btnClearAll) {
        btnClearAll.addEventListener('click', () => {
            if (confirm('Hapus semua pesanan dari antrian?')) {
                antrian = [];
                saveAntrian();
                renderAntrian();
            }
        });
    }
});

function addToAntrian(menu) {
    antrian.push({
        ...menu,
        qty: 1,
        status_pesanan: 'belum_selesai',
        status_bayar: 'belum_bayar'
    });
    saveAntrian();
    renderAntrian();
    showToast('Pesanan ditambahkan ke antrian', 'success');
}

function removeFromAntrian(index) {
    antrian.splice(index, 1);
    saveAntrian();
    renderAntrian();
    showToast('Pesanan dihapus dari antrian', 'info');
}

function updateStatusAntrian(index, field, value) {
    if (antrian[index]) {
        antrian[index][field] = value;
        saveAntrian();
        renderAntrian();
    }
}

function processAntrian(index) {
    const item = antrian[index];
    if (!item) return;
    
    // Validasi: harus sudah selesai dan sudah bayar
    if (item.status_pesanan !== 'selesai' || item.status_bayar !== 'sudah_bayar') {
        showToast('Pesanan harus selesai dan sudah dibayar terlebih dahulu', 'error');
        return;
    }
    
    // Konfirmasi sebelum proses
    if (!confirm(`Proses pesanan "${item.name}" ke transaksi? Data akan masuk ke database setelah Anda submit form transaksi.`)) {
        return;
    }
    
    // Redirect ke halaman transaksi dengan data
    const cartData = [{
        menu_id: item.id,
        qty: item.qty
    }];
    
    // Simpan ke sessionStorage untuk diproses di halaman transaksi
    sessionStorage.setItem('antrian_to_process', JSON.stringify({
        cart_data: cartData,
        costumer: `Antrian #${index + 1}`,
        pesanan: `${item.name} x${item.qty}`,
        status: 'sudah_bayar' // Auto set sudah bayar karena sudah dikonfirmasi di antrian
    }));
    
    // Hapus dari antrian
    removeFromAntrian(index);
    
    // Redirect
    window.location.href = '/views/kasir/transaksi.php?from_antrian=1';
}

function loadAntrian() {
    try {
        const stored = localStorage.getItem(STORAGE_KEY);
        if (stored) {
            antrian = JSON.parse(stored);
            // Filter antrian yang lebih dari 24 jam (bersihkan otomatis)
            const now = Date.now();
            antrian = antrian.filter(item => {
                const age = now - (item.timestamp || 0);
                return age < 24 * 60 * 60 * 1000; // 24 jam
            });
            if (antrian.length !== JSON.parse(stored).length) {
                saveAntrian();
            }
        }
    } catch (e) {
        console.error('Error loading antrian:', e);
        antrian = [];
    }
}

function saveAntrian() {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(antrian));
    } catch (e) {
        console.error('Error saving antrian:', e);
    }
}

function renderAntrian() {
    const listEl = document.getElementById('antrian-list');
    const countEl = document.getElementById('antrian-count');
    
    if (!listEl) return;
    
    if (antrian.length === 0) {
        listEl.innerHTML = '<div class="empty-state">Belum ada pesanan di antrian</div>';
        if (countEl) countEl.textContent = '0';
        return;
    }
    
    if (countEl) countEl.textContent = antrian.length;
    
    const rupiahFormatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    });
    
    listEl.innerHTML = antrian.map((item, index) => {
        const total = item.price * item.qty;
        return `
            <div class="antrian-item">
                <div class="antrian-item-info">
                    <h4>${item.name}</h4>
                    <p>Jumlah: ${item.qty} x ${rupiahFormatter.format(item.price)}</p>
                    <p><strong>Total: ${rupiahFormatter.format(total)}</strong></p>
                </div>
                <div class="antrian-item-actions">
                    <div class="status-radio-group">
                        <div class="status-radio">
                            <input type="radio" 
                                   id="pesanan_${index}" 
                                   name="pesanan_${index}" 
                                   value="selesai"
                                   ${item.status_pesanan === 'selesai' ? 'checked' : ''}
                                   onchange="updateStatusAntrian(${index}, 'status_pesanan', 'selesai')">
                            <label for="pesanan_${index}" title="Centang jika pesanan sudah selesai dibuat">✅ Pesanan Selesai</label>
                        </div>
                        <div class="status-radio">
                            <input type="radio" 
                                   id="bayar_${index}" 
                                   name="bayar_${index}" 
                                   value="sudah_bayar"
                                   ${item.status_bayar === 'sudah_bayar' ? 'checked' : ''}
                                   onchange="updateStatusAntrian(${index}, 'status_bayar', 'sudah_bayar')">
                            <label for="bayar_${index}" title="Centang jika customer sudah membayar">💰 Sudah Bayar</label>
                        </div>
                    </div>
                    <button type="button" class="btn-process" onclick="processAntrian(${index})" title="Pindahkan ke halaman transaksi untuk disimpan ke database">
                        Proses ke Transaksi
                    </button>
                    <button type="button" class="btn-remove-antrian" onclick="removeFromAntrian(${index})">
                        Hapus
                    </button>
                </div>
            </div>
        `;
    }).join('');
}

// Expose functions to global scope
window.updateStatusAntrian = updateStatusAntrian;
window.processAntrian = processAntrian;
window.removeFromAntrian = removeFromAntrian;

function showToast(message, type = 'info') {
    // Simple toast notification
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#4caf50' : type === 'error' ? '#f44336' : '#2196f3'};
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

