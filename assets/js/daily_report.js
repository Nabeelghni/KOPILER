// Daily Report JavaScript with Smooth Animations

document.addEventListener('DOMContentLoaded', function() {
    // Animate summary boxes on load
    const summaryBoxes = document.querySelectorAll('.summary-box');
    summaryBoxes.forEach((box, index) => {
        box.style.opacity = '0';
        box.style.transform = 'translateY(20px)';
        box.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        
        setTimeout(() => {
            box.style.opacity = '1';
            box.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Animate table rows
    const tableRows = document.querySelectorAll('.transaction-table tbody tr');
    tableRows.forEach((row, index) => {
        row.style.opacity = '0';
        row.style.transform = 'translateX(-20px)';
        row.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        
        setTimeout(() => {
            row.style.opacity = '1';
            row.style.transform = 'translateX(0)';
        }, 300 + (index * 50));
    });
    
    // Add hover effect to action buttons
    const actionButtons = document.querySelectorAll('.btn-print, .btn-export');
    actionButtons.forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px) scale(1.02)';
        });
        
        btn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Animate numbers in summary boxes
    const summaryValues = document.querySelectorAll('.summary-value');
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
            }, 200);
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

// Print function with animation
function printReport() {
    // Add print animation
    document.body.style.transition = 'opacity 0.3s ease';
    document.body.style.opacity = '0.8';
    
    setTimeout(() => {
        window.print();
        document.body.style.opacity = '1';
    }, 300);
}
