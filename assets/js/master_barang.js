// Master Barang JavaScript with Smooth Animations

// Format Rupiah untuk Input Harga
function formatRupiahInput(input) {
    // Hapus semua karakter selain angka
    let value = input.value.replace(/\D/g, '');
    
    // Format dengan titik sebagai pemisah ribuan (format Indonesia)
    if (value) {
        // Konversi ke number dan format dengan titik
        const numValue = parseInt(value);
        // Format manual dengan titik setiap 3 digit dari belakang
        value = numValue.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    
    input.value = value;
}

// Format Rupiah saat form submit
function formatRupiahOnSubmit(form) {
    const hargaInput = document.getElementById('harga');
    if (hargaInput) {
        // Konversi format rupiah ke angka murni (hapus semua titik)
        const rawValue = hargaInput.value.replace(/\./g, '');
        // Ganti nilai input harga dengan nilai raw untuk submit
        hargaInput.value = rawValue;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Format harga input
    const hargaInput = document.getElementById('harga');
    if (hargaInput) {
        // Format saat input
        hargaInput.addEventListener('input', function() {
            formatRupiahInput(this);
        });
        
        // Format saat blur (keluar dari field)
        hargaInput.addEventListener('blur', function() {
            formatRupiahInput(this);
        });
        
        // Format saat load (untuk edit)
        formatRupiahInput(hargaInput);
    }
    
    // Format sebelum submit
    const form = document.querySelector('form[method="POST"]');
    if (form) {
        form.addEventListener('submit', function(e) {
            formatRupiahOnSubmit(this);
        });
    }
    // Animate barang cards on load
    const barangCards = document.querySelectorAll('.barang-card');
    barangCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px) scale(0.95)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0) scale(1)';
        }, index * 100);
    });
    
    // Add smooth image loading
    const images = document.querySelectorAll('.barang-image img');
    images.forEach(img => {
        img.style.opacity = '0';
        img.style.transition = 'opacity 0.4s ease';
        
        img.addEventListener('load', function() {
            this.style.opacity = '1';
        });
        
        // If already loaded
        if (img.complete) {
            img.style.opacity = '1';
        }
    });
    
    // Add smooth hover effects
    barangCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            const image = this.querySelector('.barang-image img');
            if (image) {
                image.style.transform = 'scale(1.1)';
                image.style.transition = 'transform 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            const image = this.querySelector('.barang-image img');
            if (image) {
                image.style.transform = 'scale(1)';
            }
        });
    });
    
    // Animate form on load
    const formCard = document.querySelector('.form-card');
    if (formCard) {
        formCard.style.opacity = '0';
        formCard.style.transform = 'scale(0.95)';
        formCard.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        
        setTimeout(() => {
            formCard.style.opacity = '1';
            formCard.style.transform = 'scale(1)';
        }, 100);
    }
    
    // Add image preview animation
    const fileInput = document.querySelector('input[type="file"]');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.querySelector('.foto-preview');
                    if (preview) {
                        const img = preview.querySelector('img');
                        if (img) {
                            img.src = e.target.result;
                            preview.style.display = 'block';
                            preview.style.opacity = '0';
                            preview.style.transform = 'scale(0.9)';
                            preview.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                            
                            setTimeout(() => {
                                preview.style.opacity = '1';
                                preview.style.transform = 'scale(1)';
                            }, 10);
                        }
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Add smooth delete confirmation
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('btn-delete')) {
            e.preventDefault();
            const href = e.target.getAttribute('href');
            
            // Add shake animation
            e.target.style.animation = 'shake 0.5s ease';
            
            setTimeout(() => {
                if (confirm('Yakin hapus barang ini?')) {
                    e.target.style.opacity = '0.5';
                    e.target.style.pointerEvents = 'none';
                    window.location.href = href;
                }
            }, 200);
        }
    });
});

// Add shake animation
const style = document.createElement('style');
style.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
        20%, 40%, 60%, 80% { transform: translateX(5px); }
    }
`;
document.head.appendChild(style);
