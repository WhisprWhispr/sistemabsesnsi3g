/**
 * ============================================================
 * DASHBOARD.JS - Visualisasi Grafik Statistik Chart.js
 * ============================================================
 */

function initDashboardCharts(dataHariIni, dataTrenMingguan) {
    // 1. Grafik Donat Distribusi Kehadiran Hari Ini
    const ctxToday = document.getElementById('chartToday');
    if (ctxToday && dataHariIni) {
        new Chart(ctxToday, {
            type: 'doughnut',
            data: {
                labels: ['Tepat Waktu', 'Terlambat', 'Izin & Cuti', 'Tidak Hadir', 'WFH', 'Dinas Luar'],
                datasets: [{
                    data: [
                        dataHariIni.hadir || 0,
                        dataHariIni.terlambat || 0,
                        dataHariIni.izin || 0,
                        dataHariIni.tidak_hadir || 0,
                        dataHariIni.wfh || 0,
                        dataHariIni.dinas || 0
                    ],
                    backgroundColor: [
                        '#10b981', // Success green
                        '#f59e0b', // Warning yellow
                        '#8b5cf6', // Violet/Purple untuk Izin & Cuti
                        '#ef4444', // Danger red
                        '#06b6d4', // Info cyan
                        '#64748b'  // Secondary slate
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            padding: 14,
                            font: { size: 11 }
                        }
                    }
                },
                cutout: '65%'
            }
        });
    }

    // 2. Grafik Batang Tren Kehadiran 7 Hari Terakhir
    const ctxTrend = document.getElementById('chartTrend');
    if (ctxTrend && dataTrenMingguan) {
        new Chart(ctxTrend, {
            type: 'bar',
            data: {
                labels: dataTrenMingguan.labels || [],
                datasets: [
                    {
                        label: 'Hadir Tepat Waktu',
                        data: dataTrenMingguan.hadir || [],
                        backgroundColor: '#10b981',
                        borderRadius: 6
                    },
                    {
                        label: 'Terlambat',
                        data: dataTrenMingguan.terlambat || [],
                        backgroundColor: '#f59e0b',
                        borderRadius: 6
                    },
                    {
                        label: 'Izin & Cuti',
                        data: dataTrenMingguan.izin || [],
                        backgroundColor: '#8b5cf6',
                        borderRadius: 6
                    },
                    {
                        label: 'Tidak Hadir',
                        data: dataTrenMingguan.tidak_hadir || [],
                        backgroundColor: '#ef4444',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            boxWidth: 12,
                            font: { size: 12 }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }
}
