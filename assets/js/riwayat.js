// Riwayat JavaScript with Smooth Animations

document.addEventListener('DOMContentLoaded', function() {
    // Animate filter card
    const filterCard = document.querySelector('.filter-card');
    if (filterCard) {
        filterCard.style.opacity = '0';
        filterCard.style.transform = 'translateY(-20px)';
        filterCard.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        
        setTimeout(() => {
            filterCard.style.opacity = '1';
            filterCard.style.transform = 'translateY(0)';
        }, 100);
    }
    
    // Animate summary boxes
    const summaryBoxes = document.querySelectorAll('.summary-box');
    summaryBoxes.forEach((box, index) => {
        box.style.opacity = '0';
        box.style.transform = 'translateY(20px)';
        box.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        
        setTimeout(() => {
            box.style.opacity = '1';
            box.style.transform = 'translateY(0)';
        }, 200 + (index * 100));
    });
    
    // Animate table rows
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach((row, index) => {
        row.style.opacity = '0';
        row.style.transform = 'translateX(-20px)';
        row.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        
        setTimeout(() => {
            row.style.opacity = '1';
            row.style.transform = 'translateX(0)';
        }, 400 + (index * 50));
    });
    
    // Add smooth filter form submission
    const filterForm = document.querySelector('.filter-card form');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            const submitBtn = filterForm.querySelector('.btn-filter');
            if (submitBtn) {
                submitBtn.style.transform = 'scale(0.95)';
                submitBtn.style.transition = 'transform 0.2s ease';
                
                setTimeout(() => {
                    submitBtn.style.transform = 'scale(1)';
                }, 200);
            }
        });
    }
    
    // Add smooth input focus effects
    const inputs = document.querySelectorAll('.filter-card input, .filter-card select');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.style.transform = 'scale(1.02)';
            this.style.transition = 'transform 0.2s ease';
        });
        
        input.addEventListener('blur', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Animate numbers in summary
    const summaryValues = document.querySelectorAll('.summary-box p');
    summaryValues.forEach(value => {
        const text = value.textContent;
        const number = parseFloat(text.replace(/[^\d]/g, '')) || 0;
        
        if (number > 0) {
            value.textContent = '0';
            value.style.opacity = '0';
            
            setTimeout(() => {
                animateNumber(value, 0, number, 1000);
                value.style.transition = 'opacity 0.5s ease';
                value.style.opacity = '1';
            }, 300);
        }
    });
});

// Animate number counting
function animateNumber(element, start, end, duration) {
    let startTimestamp = null;
    const isCurrency = element.textContent.includes('Rp');
    
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        const value = Math.floor(progress * (end - start) + start);
        
        if (isCurrency) {
            element.textContent = formatRupiah(value);
        } else {
            element.textContent = value.toLocaleString('id-ID');
        }
        
        if (progress < 1) {
            window.requestAnimationFrame(step);
        } else {
            if (isCurrency) {
                element.textContent = formatRupiah(end);
            } else {
                element.textContent = end.toLocaleString('id-ID');
            }
        }
    };
    window.requestAnimationFrame(step);
}

// Format rupiah
function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(angka);
}
