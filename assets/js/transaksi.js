// Transaksi Kasir - Keranjang Multi Item

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
});

const cart = [];
let allowCustomName = false;

document.addEventListener('DOMContentLoaded', () => {
    const cartItemsEl = document.getElementById('cart-items');
    const cartEmptyEl = document.getElementById('cart-empty');
    const cartCountEl = document.getElementById('cart-count');
    const cartTotalEl = document.getElementById('cart-total');
    const cartInputEl = document.getElementById('cart_data');
    const pesananHiddenEl = document.getElementById('pesanan');
    const pesananDisplayEl = document.getElementById('pesanan_display');
    const makerSelect = document.getElementById('maker_id');
    const submitBtn = document.getElementById('btn-submit');
    const resetBtn = document.getElementById('reset-selection');
    const editBtn = document.getElementById('toggle-edit-pesanan');
    const form = document.getElementById('form-transaksi');

    const menuCards = document.querySelectorAll('.menu-card');
    menuCards.forEach(card => {
        card.addEventListener('click', () => {
            const menuData = {
                id: parseInt(card.dataset.id, 10),
                name: card.dataset.name,
                price: parseInt(card.dataset.price, 10) || 0
            };
            addToCart(menuData);
        });
    });

    resetBtn.addEventListener('click', () => resetCart());
    editBtn.addEventListener('click', () => togglePesananEdit());

    pesananDisplayEl.addEventListener('input', () => {
        if (allowCustomName) {
            pesananHiddenEl.value = pesananDisplayEl.value;
        }
    });

    if (form) {
        // Remove existing error messages
        function removeErrors() {
            document.querySelectorAll('.error-message').forEach(el => el.remove());
            document.querySelectorAll('.field-error').forEach(el => el.classList.remove('field-error'));
        }
        
        // Show error message
        function showError(field, message) {
            removeErrors();
            const fieldEl = form.querySelector(field);
            if (fieldEl) {
                fieldEl.classList.add('field-error');
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.textContent = message;
                errorDiv.style.cssText = 'color: #f44336; font-size: 13px; margin-top: 4px; padding: 8px; background: #ffebee; border-radius: 6px; border-left: 3px solid #f44336;';
                fieldEl.parentElement.appendChild(errorDiv);
                
                // Scroll to error
                fieldEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                fieldEl.focus();
            }
        }
        
        form.addEventListener('submit', (e) => {
            removeErrors();
            let hasError = false;
            
            if (cart.length === 0) {
                e.preventDefault();
                showError('#cart-empty', '⚠️ Tambahkan minimal satu menu ke keranjang terlebih dahulu.');
                hasError = true;
            }
            
            if (!makerSelect.value) {
                e.preventDefault();
                showError('select[name="maker_id"]', '⚠️ Pilih pembuat minuman terlebih dahulu.');
                hasError = true;
            }
            
            const costumerInput = form.querySelector('input[name="costumer"]');
            if (!costumerInput || !costumerInput.value.trim()) {
                e.preventDefault();
                showError('input[name="costumer"]', '⚠️ Nama customer harus diisi.');
                hasError = true;
            }
            
            if (hasError) {
                showToast('Silakan lengkapi form terlebih dahulu', 'error');
                return;
            }
            
            updateSummaryFields();
            // Show loading
            setButtonLoading(submitBtn, true);
            showLoading();
        });
    }

    function addToCart(menu) {
        if (!menu.id || menu.price <= 0) return;
        const existing = cart.find(item => item.menu_id === menu.id);
        if (existing) {
            existing.qty += 1;
        } else {
            cart.push({
                menu_id: menu.id,
                name: menu.name,
                price: menu.price,
                qty: 1
            });
        }
        renderCart();
    }

    function renderCart() {
        if (cart.length === 0) {
            cartItemsEl.innerHTML = '';
            cartItemsEl.style.display = 'none';
            cartEmptyEl.style.display = 'block';
            submitBtn.disabled = true;
            editBtn.disabled = true;
            resetBtn.disabled = true;
            allowCustomName = false;
            pesananDisplayEl.value = '';
            updateSummaryFields();
            highlightSelection();
            return;
        }

        cartItemsEl.style.display = 'flex';
        cartEmptyEl.style.display = 'none';
        submitBtn.disabled = false;
        editBtn.disabled = false;
        resetBtn.disabled = false;

        const rows = cart.map((item, index) => `
            <div class="cart-item" data-index="${index}">
                <div class="cart-item-info">
                    <h4>${item.name}</h4>
                    <span>${rupiahFormatter.format(item.price)}</span>
                </div>
                <div class="cart-item-actions">
                    <div class="qty-chip">
                        <button type="button" data-action="minus" data-index="${index}">−</button>
                        <span>${item.qty}</span>
                        <button type="button" data-action="plus" data-index="${index}">+</button>
                    </div>
                </div>
                <button type="button" class="remove-item" data-action="remove" data-index="${index}">Hapus</button>
            </div>
        `).join('');
        cartItemsEl.innerHTML = rows;

        cartItemsEl.querySelectorAll('button[data-action]').forEach(btn => {
            const idx = parseInt(btn.dataset.index, 10);
            if (btn.dataset.action === 'plus') {
                btn.addEventListener('click', () => {
                    cart[idx].qty += 1;
                    renderCart();
                });
            } else if (btn.dataset.action === 'minus') {
                btn.addEventListener('click', () => {
                    cart[idx].qty -= 1;
                    if (cart[idx].qty <= 0) {
                        cart.splice(idx, 1);
                    }
                    renderCart();
                });
            } else if (btn.dataset.action === 'remove') {
                btn.addEventListener('click', () => {
                    cart.splice(idx, 1);
                    renderCart();
                });
            }
        });

        updateSummaryFields();
        highlightSelection();
    }

    function updateSummaryFields() {
        const totalQty = cart.reduce((sum, item) => sum + item.qty, 0);
        const totalAmount = cart.reduce((sum, item) => sum + (item.qty * item.price), 0);
        cartCountEl.textContent = totalQty;
        cartTotalEl.textContent = rupiahFormatter.format(totalAmount);

        if (cart.length === 0) {
            cartInputEl.value = '';
            pesananHiddenEl.value = '';
            pesananDisplayEl.value = '';
            return;
        }

        const summary = cart.map(item => `${item.name} x${item.qty}`).join(', ');
        cartInputEl.value = JSON.stringify(cart);

        if (!allowCustomName || !pesananDisplayEl.value) {
            pesananDisplayEl.value = summary;
        }
        if (!allowCustomName) {
            pesananHiddenEl.value = summary;
        } else {
            pesananHiddenEl.value = pesananDisplayEl.value || summary;
        }
    }

    function resetCart() {
        cart.length = 0;
        allowCustomName = false;
        pesananDisplayEl.readOnly = true;
        pesananDisplayEl.classList.remove('editable');
        renderCart();
    }

    function togglePesananEdit() {
        if (cart.length === 0) return;
        allowCustomName = !allowCustomName;
        pesananDisplayEl.readOnly = !allowCustomName;
        if (allowCustomName) {
            pesananDisplayEl.classList.add('editable');
            pesananDisplayEl.focus();
            editBtn.textContent = 'Kunci Nama';
        } else {
            pesananDisplayEl.classList.remove('editable');
            editBtn.textContent = 'Izinkan Edit';
            updateSummaryFields();
        }
    }

    function highlightSelection() {
        document.querySelectorAll('.menu-card').forEach(card => card.classList.remove('selected'));
        if (!cart.length) return;
        cart.forEach(item => {
            const card = document.querySelector(`.menu-card[data-id="${item.menu_id}"]`);
            if (card) card.classList.add('selected');
        });
    }

    renderCart();
    
    // Update status pembayaran via AJAX
    document.querySelectorAll('.status-select').forEach(select => {
        select.addEventListener('change', function() {
            const transaksiId = this.dataset.id;
            const newStatus = this.value;
            const originalStatus = this.dataset.current;
            
            // Show loading
            this.disabled = true;
            const originalHTML = this.innerHTML;
            this.innerHTML = '<option>Loading...</option>';
            
            // AJAX request
            fetch('/controllers/kasir/transaksi_controller.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=update_status&id=${transaksiId}&status=${newStatus}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.dataset.current = newStatus;
                    showToast('Status berhasil diupdate', 'success');
                    // Reload page setelah 1 detik
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    this.value = originalStatus;
                    showToast(data.message || 'Gagal update status', 'error');
                    this.innerHTML = originalHTML;
                    this.value = originalStatus;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.value = originalStatus;
                showToast('Terjadi kesalahan', 'error');
                this.innerHTML = originalHTML;
                this.value = originalStatus;
            })
            .finally(() => {
                this.disabled = false;
            });
        });
    });
    
    // Check jika ada data dari antrian
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('from_antrian') === '1') {
        const antrianData = sessionStorage.getItem('antrian_to_process');
        if (antrianData) {
            try {
                const data = JSON.parse(antrianData);
                
                // Auto fill form
                const costumerInput = document.querySelector('input[name="costumer"]');
                const pesananDisplay = document.getElementById('pesanan_display');
                const statusSelect = document.querySelector('select[name="status"]');
                
                if (costumerInput) costumerInput.value = data.costumer || '';
                if (pesananDisplay) pesananDisplay.value = data.pesanan || '';
                if (statusSelect && data.status) {
                    statusSelect.value = data.status;
                }
                
                // Parse cart data dan tambahkan ke cart
                if (data.cart_data && Array.isArray(data.cart_data)) {
                    // Clear cart dulu
                    cart.length = 0;
                    
                    data.cart_data.forEach(item => {
                        const menuCard = document.querySelector(`.menu-card[data-id="${item.menu_id}"]`);
                        if (menuCard) {
                            // Tambahkan ke cart
                            const menuData = {
                                id: parseInt(menuCard.dataset.id, 10),
                                name: menuCard.dataset.name,
                                price: parseInt(menuCard.dataset.price, 10) || 0
                            };
                            addToCart(menuData);
                            
                            // Set quantity jika lebih dari 1
                            if (item.qty > 1) {
                                const cartItem = cart.find(c => c.menu_id === item.menu_id);
                                if (cartItem) {
                                    cartItem.qty = item.qty;
                                }
                            }
                        }
                    });
                    renderCart();
                }
                
                sessionStorage.removeItem('antrian_to_process');
                
                // Tampilkan notifikasi yang lebih jelas
                showToast('✅ Data dari antrian dimuat! Silakan submit form untuk menyimpan ke database.', 'success');
                
                // Scroll ke form
                setTimeout(() => {
                    const formCard = document.querySelector('.transaksi-form-card');
                    if (formCard) {
                        formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        // Highlight form
                        formCard.style.boxShadow = '0 0 0 3px rgba(216, 155, 64, 0.3)';
                        setTimeout(() => {
                            formCard.style.boxShadow = '';
                        }, 2000);
                    }
                }, 500);
                
            } catch (e) {
                console.error('Error loading antrian data:', e);
                showToast('Error memuat data dari antrian', 'error');
            }
        }
    }
});

function showToast(message, type = 'info') {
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

