<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_MANAGER);
$user = getCurrentUser();

// Lấy tham số
$period = $_GET['period'] ?? 'week';

$pageTitle = 'Thống kê doanh thu';
include 'header.php';
?>

<div class="manager-content">
    <!-- Header -->
    <div class="page-header-modern">
        <div class="header-content">
            <h1><i class="fas fa-chart-bar"></i> Thống kê doanh thu</h1>
            <p>Phân tích chi tiết doanh thu nhà hàng</p>
        </div>
        
        <div class="period-selector">
            <button class="period-btn <?= $period == 'week' ? 'active' : '' ?>" onclick="changePeriod('week')">
                <i class="fas fa-calendar-week"></i> 7 ngày
            </button>
            <button class="period-btn <?= $period == 'month' ? 'active' : '' ?>" onclick="changePeriod('month')">
                <i class="fas fa-calendar-alt"></i> 30 ngày
            </button>
        </div>
    </div>
    
    <!-- Biểu đồ chính -->
    <div class="chart-main-card">
        <div class="chart-header">
            <h3><i class="fas fa-chart-line"></i> Biểu đồ doanh thu</h3>
            <button onclick="refreshChart()" class="btn-refresh" id="refreshBtn">
                <i class="fas fa-sync-alt"></i> Làm mới
            </button>
        </div>
        
        <div class="chart-container-main" id="chartContainer">
            <div class="chart-loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Đang tạo biểu đồ...</p>
            </div>
        </div>
    </div>
    
    <!-- Thống kê nhanh -->
    <div class="quick-stats">
        <div class="stat-card-mini">
            <div class="stat-icon-mini" style="background: linear-gradient(135deg, rgba(76, 175, 80, 0.3), rgba(76, 175, 80, 0.1));">
                <i class="fas fa-money-bill-wave" style="color: #4caf50;"></i>
            </div>
            <div class="stat-content-mini">
                <p>Tổng doanh thu</p>
                <h3 id="totalRevenue">0 VNĐ</h3>
            </div>
        </div>
        
        <div class="stat-card-mini">
            <div class="stat-icon-mini" style="background: linear-gradient(135deg, rgba(33, 150, 243, 0.3), rgba(33, 150, 243, 0.1));">
                <i class="fas fa-shopping-cart" style="color: #2196f3;"></i>
            </div>
            <div class="stat-content-mini">
                <p>Số đơn hàng</p>
                <h3 id="totalOrders">0</h3>
            </div>
        </div>
        
        <div class="stat-card-mini">
            <div class="stat-icon-mini" style="background: linear-gradient(135deg, rgba(255, 152, 0, 0.3), rgba(255, 152, 0, 0.1));">
                <i class="fas fa-calculator" style="color: #ff9800;"></i>
            </div>
            <div class="stat-content-mini">
                <p>Trung bình/ngày</p>
                <h3 id="avgRevenue">0 VNĐ</h3>
            </div>
        </div>
        
        <div class="stat-card-mini">
            <div class="stat-icon-mini" style="background: linear-gradient(135deg, rgba(156, 39, 176, 0.3), rgba(156, 39, 176, 0.1));">
                <i class="fas fa-chart-line" style="color: #9c27b0;"></i>
            </div>
            <div class="stat-content-mini">
                <p>Số ngày có dữ liệu</p>
                <h3 id="dataPoints">0</h3>
            </div>
        </div>
    </div>
</div>

<style>
.manager-content {
    padding: 30px;
    background: linear-gradient(135deg, #0a0a0a 0%, #1a1410 50%, #0f0f0f 100%);
    min-height: 100vh;
}

.page-header-modern {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding: 25px;
    background: linear-gradient(135deg, #1a1410, #2a2420);
    border-radius: 16px;
    border: 1px solid rgba(212, 165, 116, 0.3);
}

.header-content h1 {
    font-size: 32px;
    color: #d4a574;
    margin: 0 0 8px 0;
    display: flex;
    align-items: center;
    gap: 15px;
}

.header-content p {
    color: #999;
    margin: 0;
}

.period-selector {
    display: flex;
    gap: 10px;
}

.period-btn {
    background: rgba(212, 165, 116, 0.1);
    border: 1px solid rgba(212, 165, 116, 0.3);
    color: #d4a574;
    padding: 12px 24px;
    border-radius: 10px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.period-btn:hover {
    background: rgba(212, 165, 116, 0.2);
    transform: translateY(-2px);
}

.period-btn.active {
    background: linear-gradient(135deg, #d4a574, #f4c794);
    color: #000;
    border-color: transparent;
}

.chart-main-card {
    background: linear-gradient(135deg, #1a1410, #0f0f0f);
    border: 1px solid rgba(212, 165, 116, 0.2);
    border-radius: 16px;
    padding: 25px;
    margin-bottom: 30px;
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid rgba(212, 165, 116, 0.1);
}

.chart-header h3 {
    color: #d4a574;
    font-size: 20px;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-refresh {
    background: rgba(212, 165, 116, 0.1);
    border: 1px solid rgba(212, 165, 116, 0.3);
    color: #d4a574;
    padding: 10px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-refresh:hover {
    background: rgba(212, 165, 116, 0.2);
    transform: translateY(-2px);
}

.btn-refresh.loading {
    opacity: 0.6;
    pointer-events: none;
}

.btn-refresh.loading i {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.chart-container-main {
    min-height: 500px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.3);
    border-radius: 12px;
    padding: 20px;
    position: relative;
}

.chart-wrapper {
    width: 100%;
    height: 500px;
    position: relative;
}

.chart-wrapper canvas {
    max-height: 100%;
}

.chart-loading {
    text-align: center;
    color: #d4a574;
}

.chart-loading i {
    font-size: 48px;
    margin-bottom: 15px;
    animation: spin 1s linear infinite;
}

.chart-loading p {
    font-size: 16px;
    color: #999;
}

.chart-container-main img {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}

.quick-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.stat-card-mini {
    background: linear-gradient(135deg, #1a1410, #0f0f0f);
    border: 1px solid rgba(212, 165, 116, 0.2);
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    transition: all 0.3s;
}

.stat-card-mini:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(212, 165, 116, 0.2);
    border-color: rgba(212, 165, 116, 0.4);
}

.stat-icon-mini {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.stat-content-mini p {
    color: #999;
    font-size: 13px;
    margin: 0 0 5px 0;
}

.stat-content-mini h3 {
    color: #fff;
    font-size: 20px;
    margin: 0;
    font-weight: 700;
}

@media (max-width: 768px) {
    .page-header-modern {
        flex-direction: column;
        gap: 20px;
        align-items: flex-start;
    }
    
    .period-selector {
        width: 100%;
    }
    
    .period-btn {
        flex: 1;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
let currentPeriod = '<?= $period ?>';
let revenueData = null;

function changePeriod(period) {
    window.location.href = `revenue.php?period=${period}`;
}

// Load dữ liệu từ webhook API
async function loadRevenueData() {
    const refreshBtn = document.getElementById('refreshBtn');
    refreshBtn.classList.add('loading');
    
    try {
        const response = await fetch(`/api/webhook_revenue.php?period=${currentPeriod}&t=${Date.now()}`);
        const result = await response.json();
        
        if (result.success && result.data) {
            revenueData = result.data;
            
            // Cập nhật thống kê nhanh
            updateQuickStats(result.data);
            
            // Load biểu đồ
            loadChart();
            
            // Log dữ liệu để debug
            console.log('Revenue data loaded:', result.data);
        } else {
            console.error('Error loading revenue data:', result.message);
            revenueData = null;
            showNoData();
        }
    } catch (error) {
        console.error('Error fetching revenue data:', error);
        revenueData = null;
        showError('Lỗi kết nối đến webhook API: ' + error.message);
    } finally {
        refreshBtn.classList.remove('loading');
    }
}

// Cập nhật thống kê nhanh
function updateQuickStats(data) {
    const overview = data.overview || {};
    
    // Tổng doanh thu
    if (overview.total_revenue) {
        document.getElementById('totalRevenue').textContent = formatCurrency(overview.total_revenue);
    }
    
    // Tổng đơn hàng
    if (overview.total_orders) {
        document.getElementById('totalOrders').textContent = overview.total_orders;
    }
    
    // Trung bình/ngày
    if (overview.avg_daily_revenue) {
        document.getElementById('avgRevenue').textContent = formatCurrency(overview.avg_daily_revenue);
    }
    
    // Số ngày có dữ liệu
    if (overview.days_with_payments !== undefined) {
        document.getElementById('dataPoints').textContent = overview.days_with_payments;
    }
}

let revenueChart = null;

// Tạo biểu đồ từ dữ liệu webhook
function createChart(data) {
    const container = document.getElementById('chartContainer');
    
    // Kiểm tra Chart.js đã load chưa
    if (typeof Chart === 'undefined') {
        container.innerHTML = `
            <div class="chart-loading">
                <i class="fas fa-exclamation-triangle" style="color: #ff6b6b; font-size: 64px; margin-bottom: 20px;"></i>
                <h3 style="color: #ff6b6b; margin-bottom: 10px;">Lỗi tải thư viện biểu đồ</h3>
                <p style="color: #999;">Vui lòng tải lại trang</p>
            </div>
        `;
        return;
    }
    
    if (!data || !data.daily_revenue || data.daily_revenue.length === 0) {
        showNoData();
        return;
    }
    
    // Chuẩn bị dữ liệu cho biểu đồ
    const dailyData = data.daily_revenue || [];
    const labels = dailyData.map(item => {
        const date = new Date(item.date + 'T00:00:00');
        return date.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' });
    });
    const revenues = dailyData.map(item => parseFloat(item.daily_revenue || 0));
    const orders = dailyData.map(item => parseInt(item.daily_orders || 0));
    
    // Tạo canvas cho biểu đồ
    container.innerHTML = '<div class="chart-wrapper"><canvas id="revenueChartCanvas"></canvas></div>';
    
    const ctx = document.getElementById('revenueChartCanvas').getContext('2d');
    
    // Hủy biểu đồ cũ nếu có
    if (revenueChart) {
        revenueChart.destroy();
    }
    
    // Tạo biểu đồ mới
    revenueChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Doanh thu (VNĐ)',
                    data: revenues,
                    borderColor: '#d4a574',
                    backgroundColor: 'rgba(212, 165, 116, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    pointBackgroundColor: '#d4a574',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    yAxisID: 'y'
                },
                {
                    label: 'Số đơn hàng',
                    data: orders,
                    borderColor: '#4caf50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    borderWidth: 2,
                    fill: false,
                    tension: 0.4,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#4caf50',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        color: '#e0e0e0',
                        font: {
                            size: 14,
                            weight: 'bold'
                        },
                        padding: 20,
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(30, 30, 30, 0.95)',
                    titleColor: '#d4a574',
                    bodyColor: '#e0e0e0',
                    borderColor: '#d4a574',
                    borderWidth: 1,
                    padding: 12,
                    displayColors: true,
                    callbacks: {
                        label: function(context) {
                            if (context.datasetIndex === 0) {
                                return 'Doanh thu: ' + formatCurrency(context.parsed.y);
                            } else {
                                return 'Đơn hàng: ' + context.parsed.y;
                            }
                        }
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: '#999',
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.05)'
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    ticks: {
                        color: '#d4a574',
                        font: {
                            size: 12
                        },
                        callback: function(value) {
                            return formatCurrency(value);
                        }
                    },
                    grid: {
                        color: 'rgba(212, 165, 116, 0.1)'
                    },
                    title: {
                        display: true,
                        text: 'Doanh thu (VNĐ)',
                        color: '#d4a574',
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    ticks: {
                        color: '#4caf50',
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        drawOnChartArea: false,
                        color: 'rgba(76, 175, 80, 0.1)'
                    },
                    title: {
                        display: true,
                        text: 'Số đơn hàng',
                        color: '#4caf50',
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

// Load biểu đồ từ dữ liệu webhook
function loadChart() {
    if (!revenueData) {
        const container = document.getElementById('chartContainer');
        container.innerHTML = `
            <div class="chart-loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Đang tải dữ liệu...</p>
            </div>
        `;
        return;
    }
    
    createChart(revenueData);
}

function refreshChart() {
    loadRevenueData();
}

function showError(message) {
    const container = document.getElementById('chartContainer');
    container.innerHTML = `
        <div class="chart-loading">
            <i class="fas fa-exclamation-triangle" style="color: #ff6b6b; font-size: 64px; margin-bottom: 20px;"></i>
            <h3 style="color: #ff6b6b; margin-bottom: 10px;">Lỗi</h3>
            <p style="color: #999;">${message}</p>
        </div>
    `;
}

function showNoData() {
    const container = document.getElementById('chartContainer');
    container.innerHTML = `
        <div class="chart-loading">
            <i class="fas fa-inbox" style="font-size: 64px; margin-bottom: 20px; color: #d4a574;"></i>
            <h3 style="color: #d4a574; margin-bottom: 10px;">Chưa có dữ liệu doanh thu</h3>
            <p style="color: #999; margin-bottom: 20px;">Hãy thực hiện thanh toán để xem biểu đồ doanh thu</p>
            <button onclick="loadRevenueData()" class="btn-refresh" style="margin-top: 10px;">
                <i class="fas fa-sync-alt"></i> Làm mới
            </button>
        </div>
    `;
}

function formatCurrency(value) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(value);
}

// Load dữ liệu khi trang load
document.addEventListener('DOMContentLoaded', function() {
    loadRevenueData();
});

// Auto refresh mỗi 5 phút
setInterval(loadRevenueData, 300000);
</script>

<?php include 'footer.php'; ?>
