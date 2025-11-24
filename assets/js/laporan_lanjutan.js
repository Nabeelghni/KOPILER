// Laporan Lanjutan - Chart dengan Chart.js
document.addEventListener('DOMContentLoaded', () => {
    if (typeof chartData === 'undefined' || !chartData.length) {
        return;
    }

    // Chart Pemasukan
    const ctxPemasukan = document.getElementById('chartPemasukan');
    if (ctxPemasukan) {
        new Chart(ctxPemasukan, {
            type: 'line',
            data: {
                labels: chartData.map(d => d.periode),
                datasets: [
                    {
                        label: 'Pemasukan (Sudah Bayar)',
                        data: chartData.map(d => d.pemasukan),
                        borderColor: '#d89b40',
                        backgroundColor: 'rgba(216, 155, 64, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Belum Bayar',
                        data: chartData.map(d => d.belum_bayar),
                        borderColor: '#ff6b6b',
                        backgroundColor: 'rgba(255, 107, 107, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Grafik Pemasukan'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': Rp ' + 
                                    new Intl.NumberFormat('id-ID').format(context.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                            }
                        }
                    }
                }
            }
        });
    }

    // Chart Transaksi
    const ctxTransaksi = document.getElementById('chartTransaksi');
    if (ctxTransaksi) {
        new Chart(ctxTransaksi, {
            type: 'bar',
            data: {
                labels: chartData.map(d => d.periode),
                datasets: [{
                    label: 'Jumlah Transaksi',
                    data: chartData.map(d => d.transaksi),
                    backgroundColor: 'rgba(216, 155, 64, 0.8)',
                    borderColor: '#d89b40',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Grafik Jumlah Transaksi'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // Auto submit form saat periode berubah
    const periodeSelect = document.getElementById('periode-select');
    if (periodeSelect) {
        periodeSelect.addEventListener('change', function() {
            const form = this.closest('form');
            if (form) {
                form.submit();
            }
        });
    }
});

