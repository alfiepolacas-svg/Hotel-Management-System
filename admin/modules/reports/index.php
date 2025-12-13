<?php
/**
 * Reports & Analytics Page
 * 
 * Complete reporting and analytics dashboard
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration and dependencies
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/navigation.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

// Page configuration
$page_title = 'Reports & Analytics';
$page_subtitle = 'Business insights and performance analytics';
$page_css = [];

// Initialize variables
$report_type = $_GET['type'] ?? 'overview';
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Today

// Validate and sanitize dates
$date_from = date('Y-m-d', strtotime(sanitize($date_from)));
$date_to = date('Y-m-d', strtotime(sanitize($date_to)));

// Financial Analytics
$revenue_query = "
    SELECT 
        DATE(payment_date) as date,
        SUM(amount) as daily_revenue,
        COUNT(*) as transaction_count
    FROM payments 
    WHERE status = 'Completed' 
    AND DATE(payment_date) BETWEEN ? AND ?
    GROUP BY DATE(payment_date)
    ORDER BY date
";
$revenue_stmt = $conn->prepare($revenue_query);
$revenue_stmt->bind_param("ss", $date_from, $date_to);
$revenue_stmt->execute();
$daily_revenue = $revenue_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$revenue_stmt->close();

// Calculate totals
$total_revenue = array_sum(array_column($daily_revenue, 'daily_revenue'));
$total_transactions = array_sum(array_column($daily_revenue, 'transaction_count'));

// Occupancy Analytics
$occupancy_query = "
    SELECT 
        DATE(check_in_date) as date,
        COUNT(*) as bookings,
        SUM(DATEDIFF(check_out_date, check_in_date)) as total_nights
    FROM reservations 
    WHERE status IN ('Confirmed', 'Checked-In', 'Checked-Out')
    AND DATE(check_in_date) BETWEEN ? AND ?
    GROUP BY DATE(check_in_date)
    ORDER BY date
";
$occupancy_stmt = $conn->prepare($occupancy_query);
$occupancy_stmt->bind_param("ss", $date_from, $date_to);
$occupancy_stmt->execute();
$occupancy_data = $occupancy_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$occupancy_stmt->close();

// Room Performance
$room_performance = $conn->query("
    SELECT 
        rm.room_number,
        rt.type_name as room_type,
        COUNT(r.id) as total_bookings,
        SUM(DATEDIFF(r.check_out_date, r.check_in_date)) as total_nights,
        AVG(r.total_amount) as avg_booking_value,
        SUM(r.total_amount) as total_revenue
    FROM rooms rm
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    LEFT JOIN reservations r ON rm.id = r.room_id 
        AND r.status IN ('Confirmed', 'Checked-In', 'Checked-Out')
        AND DATE(r.check_in_date) BETWEEN '{$date_from}' AND '{$date_to}'
    GROUP BY rm.id, rm.room_number, rt.type_name
    ORDER BY total_revenue DESC
")->fetch_all(MYSQLI_ASSOC);

// Guest Analytics
$guest_analytics = $conn->query("
    SELECT 
        COUNT(DISTINCT g.id) as total_guests,
        COUNT(DISTINCT CASE WHEN DATE(g.created_at) BETWEEN '{$date_from}' AND '{$date_to}' THEN g.id END) as new_guests,
        COUNT(DISTINCT CASE WHEN r.status = 'Checked-In' THEN g.id END) as current_guests,
        AVG(guest_stats.booking_count) as avg_bookings_per_guest
    FROM guests g
    LEFT JOIN reservations r ON g.id = r.guest_id
    LEFT JOIN (
        SELECT guest_id, COUNT(*) as booking_count
        FROM reservations 
        WHERE DATE(check_in_date) BETWEEN '{$date_from}' AND '{$date_to}'
        GROUP BY guest_id
    ) guest_stats ON g.id = guest_stats.guest_id
")->fetch_assoc();

// Payment Methods Breakdown
$payment_methods = $conn->query("
    SELECT 
        payment_method,
        COUNT(*) as transaction_count,
        SUM(amount) as total_amount,
        AVG(amount) as avg_amount
    FROM payments 
    WHERE status = 'Completed' 
    AND DATE(payment_date) BETWEEN '{$date_from}' AND '{$date_to}'
    GROUP BY payment_method
    ORDER BY total_amount DESC
")->fetch_all(MYSQLI_ASSOC);

// Top Performing Room Types
$room_type_performance = $conn->query("
    SELECT 
        rt.type_name as room_type,
        COUNT(r.id) as bookings,
        SUM(r.total_amount) as revenue,
        AVG(r.total_amount) as avg_booking_value,
        SUM(DATEDIFF(r.check_out_date, r.check_in_date)) as total_nights
    FROM rooms rm
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    LEFT JOIN reservations r ON rm.id = r.room_id 
        AND r.status IN ('Confirmed', 'Checked-In', 'Checked-Out')
        AND DATE(r.check_in_date) BETWEEN '{$date_from}' AND '{$date_to}'
    GROUP BY rt.type_name
    ORDER BY revenue DESC
")->fetch_all(MYSQLI_ASSOC);

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <button onclick="printReport()" class="btn btn-outline">
            <i class="fas fa-print"></i> Print Report
        </button>
        <button onclick="exportReport()" class="btn btn-primary">
            <i class="fas fa-download"></i> Export CSV
        </button>
    </div>
';

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <!-- Report Filters -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">Report Configuration</h3>
            <p class="card-subtitle">Customize your report parameters</p>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: var(--space-4); align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="date_from" class="form-label">From Date</label>
                    <input type="date" id="date_from" name="date_from" class="form-input" 
                           value="<?php echo htmlspecialchars($date_from, ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="date_to" class="form-label">To Date</label>
                    <input type="date" id="date_to" name="date_to" class="form-input" 
                           value="<?php echo htmlspecialchars($date_to, ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="type" class="form-label">Report Type</label>
                    <select id="type" name="type" class="form-select">
                        <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>Overview</option>
                        <option value="financial" <?php echo $report_type === 'financial' ? 'selected' : ''; ?>>Financial</option>
                        <option value="occupancy" <?php echo $report_type === 'occupancy' ? 'selected' : ''; ?>>Occupancy</option>
                        <option value="guests" <?php echo $report_type === 'guests' ? 'selected' : ''; ?>>Guest Analytics</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-chart-bar"></i> Generate Report
                </button>
            </div>
        </form>
    </div>

    <!-- Key Metrics Summary -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">₱<?php echo number_format($total_revenue, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-peso-sign"></i>
                </div>
            </div>
            <div class="stat-details">
                <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                    <?php echo $total_transactions; ?> transactions
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $guest_analytics['total_guests']; ?></div>
                    <div class="stat-label">Total Guests</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="stat-details">
                <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                    <?php echo $guest_analytics['new_guests']; ?> new guests
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo array_sum(array_column($occupancy_data, 'total_nights')); ?></div>
                    <div class="stat-label">Total Nights</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-moon"></i>
                </div>
            </div>
            <div class="stat-details">
                <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                    <?php echo array_sum(array_column($occupancy_data, 'bookings')); ?> bookings
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">₱<?php echo $total_transactions > 0 ? number_format($total_revenue / $total_transactions, 2) : '0.00'; ?></div>
                    <div class="stat-label">Avg. Transaction</div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-calculator"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts and Detailed Analytics -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6); margin-top: var(--space-6);">
        
        <!-- Revenue Trend -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Daily Revenue Trend</h3>
                <p class="card-subtitle">Revenue performance over time</p>
            </div>
            <div style="padding: var(--space-4);">
                <?php if (!empty($daily_revenue)): ?>
                    <div class="chart-container" style="height: 300px; display: flex; align-items: end; justify-content: space-between; padding: var(--space-4) 0;">
                        <?php 
                        $max_revenue = max(array_column($daily_revenue, 'daily_revenue'));
                        foreach ($daily_revenue as $day): 
                            $height = $max_revenue > 0 ? ($day['daily_revenue'] / $max_revenue) * 250 : 0;
                        ?>
                            <div style="display: flex; flex-direction: column; align-items: center;">
                                <div style="width: 20px; background: var(--primary); height: <?php echo $height; ?>px; margin-bottom: var(--space-2); border-radius: var(--radius-sm);"></div>
                                <div style="font-size: var(--font-size-xs); color: var(--gray-600); transform: rotate(-45deg); white-space: nowrap;">
                                    <?php echo date('M d', strtotime($day['date'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                        <i class="fas fa-chart-line" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-2); opacity: 0.5;"></i>
                        <div>No revenue data for selected period</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Payment Methods Breakdown -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Payment Methods</h3>
                <p class="card-subtitle">Revenue by payment method</p>
            </div>
            <div style="padding: var(--space-4);">
                <?php if (!empty($payment_methods)): ?>
                    <div style="display: flex; flex-direction: column; gap: var(--space-3);">
                        <?php foreach ($payment_methods as $method): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: var(--space-3); background: var(--gray-50); border-radius: var(--radius-md);">
                                <div>
                                    <div style="font-weight: var(--font-weight-medium);">
                                        <?php echo htmlspecialchars($method['payment_method'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        <?php echo $method['transaction_count']; ?> transactions
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        ₱<?php echo number_format($method['total_amount'], 2); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        ₱<?php echo number_format($method['avg_amount'], 2); ?> avg
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                        <i class="fas fa-credit-card" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-2); opacity: 0.5;"></i>
                        <div>No payment data available</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Room Performance Table -->
    <div class="card" style="margin-top: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">Room Performance Analysis</h3>
            <p class="card-subtitle">Individual room booking and revenue statistics</p>
        </div>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Room</th>
                        <th>Type</th>
                        <th>Bookings</th>
                        <th>Total Nights</th>
                        <th>Total Revenue</th>
                        <th>Avg. Booking Value</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($room_performance)): ?>
                        <?php 
                        $max_revenue = max(array_column($room_performance, 'total_revenue'));
                        foreach ($room_performance as $room): 
                            $performance_pct = $max_revenue > 0 ? ($room['total_revenue'] / $max_revenue) * 100 : 0;
                        ?>
                            <tr>
                                <td style="font-weight: var(--font-weight-semibold);">
                                    Room <?php echo htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td><?php echo htmlspecialchars($room['room_type'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo $room['total_bookings']; ?></td>
                                <td><?php echo $room['total_nights']; ?></td>
                                <td style="font-weight: var(--font-weight-semibold);">
                                    ₱<?php echo number_format($room['total_revenue'], 2); ?>
                                </td>
                                <td>₱<?php echo number_format($room['avg_booking_value'] ?? 0, 2); ?></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                                        <div style="flex: 1; background: var(--gray-200); height: 8px; border-radius: var(--radius-full); overflow: hidden;">
                                            <div style="background: var(--primary); height: 100%; width: <?php echo $performance_pct; ?>%; transition: width 0.3s ease;"></div>
                                        </div>
                                        <span style="font-size: var(--font-size-sm); color: var(--gray-600); min-width: 40px;">
                                            <?php echo number_format($performance_pct, 1); ?>%
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                                No room performance data available for the selected period
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Room Type Performance -->
    <div class="card" style="margin-top: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">Room Type Performance</h3>
            <p class="card-subtitle">Performance comparison by room category</p>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-4); padding: var(--space-4);">
            <?php if (!empty($room_type_performance)): ?>
                <?php foreach ($room_type_performance as $type): ?>
                    <div style="padding: var(--space-4); background: var(--gray-50); border-radius: var(--radius-lg); text-align: center;">
                        <h4 style="color: var(--gray-900); margin-bottom: var(--space-3);">
                            <?php echo htmlspecialchars($type['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                        </h4>
                        <div style="font-size: var(--font-size-2xl); font-weight: var(--font-weight-bold); color: var(--primary); margin-bottom: var(--space-2);">
                            ₱<?php echo number_format($type['revenue'], 0); ?>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: var(--font-size-sm); color: var(--gray-600);">
                            <span><?php echo $type['bookings']; ?> bookings</span>
                            <span><?php echo $type['total_nights']; ?> nights</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: var(--space-8); color: var(--gray-500);">
                    No room type data available for the selected period
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Print Styles -->
<style>
@media print {
    .header-actions, .btn, form { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .sidebar { display: none !important; }
}

.chart-container {
    border-left: 2px solid var(--gray-300);
    border-bottom: 2px solid var(--gray-300);
    position: relative;
}
</style>

<!-- Reports JavaScript with Animations -->
<script src="../../assets/js/animations.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize report animations
    initReportAnimations();
    
    // Enhanced chart animations
    initChartAnimations();
    
    // Interactive elements
    initInteractiveFeatures();
});

function initReportAnimations() {
    // Animate statistics cards with counting effect
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach((stat, index) => {
        const finalValue = stat.textContent;
        const numericValue = parseFloat(finalValue.replace(/[^\d.]/g, ''));
        
        if (!isNaN(numericValue) && numericValue > 0) {
            stat.textContent = finalValue.replace(/[\d.,]/g, '0');
            
            setTimeout(() => {
                animateCounter(stat, 0, numericValue, finalValue, 2000);
            }, index * 500);
        }
    });

    // Staggered fade-in for cards
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px) scale(0.95)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.8s cubic-bezier(0.4, 0, 0.2, 1)';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0) scale(1)';
        }, index * 200);
    });

    // Progress bar animations for room performance
    const progressBars = document.querySelectorAll('[style*="width:"]');
    progressBars.forEach((bar, index) => {
        const finalWidth = bar.style.width;
        bar.style.width = '0%';
        
        setTimeout(() => {
            bar.style.transition = 'width 2s cubic-bezier(0.4, 0, 0.2, 1)';
            bar.style.width = finalWidth;
        }, 1000 + (index * 100));
    });
}

function initChartAnimations() {
    // Animate revenue chart bars
    const chartBars = document.querySelectorAll('.chart-container > div');
    chartBars.forEach((bar, index) => {
        const finalHeight = bar.style.height || '0px';
        bar.style.height = '0px';
        bar.style.transition = 'height 1.5s cubic-bezier(0.4, 0, 0.2, 1)';
        
        setTimeout(() => {
            bar.style.height = finalHeight;
            
            // Add glow effect
            bar.style.boxShadow = '0 0 15px rgba(37, 99, 235, 0.5)';
            setTimeout(() => {
                bar.style.boxShadow = '';
            }, 1000);
        }, 800 + (index * 150));

        // Add hover effects to chart bars
        bar.addEventListener('mouseenter', function() {
            this.style.transform = 'scaleY(1.1) scaleX(0.9)';
            this.style.filter = 'brightness(1.2)';
            this.style.boxShadow = '0 4px 15px rgba(37, 99, 235, 0.3)';
        });

        bar.addEventListener('mouseleave', function() {
            this.style.transform = 'scaleY(1) scaleX(1)';
            this.style.filter = 'brightness(1)';
            this.style.boxShadow = '';
        });
    });

    // Animate payment method breakdowns
    const paymentMethods = document.querySelectorAll('[style*="background: var(--gray-50)"]');
    paymentMethods.forEach((method, index) => {
        method.style.opacity = '0';
        method.style.transform = 'translateX(-50px)';
        
        setTimeout(() => {
            method.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            method.style.opacity = '1';
            method.style.transform = 'translateX(0)';
        }, 1200 + (index * 200));

        // Add interactive hover effects
        method.addEventListener('mouseenter', function() {
            this.style.background = 'linear-gradient(135deg, var(--primary-light), var(--gray-50))';
            this.style.transform = 'translateX(10px) scale(1.02)';
            this.style.boxShadow = '0 4px 15px rgba(0, 0, 0, 0.1)';
        });

        method.addEventListener('mouseleave', function() {
            this.style.background = 'var(--gray-50)';
            this.style.transform = 'translateX(0) scale(1)';
            this.style.boxShadow = '';
        });
    });
}

function initInteractiveFeatures() {
    // Enhanced form interactions
    const reportForm = document.querySelector('form');
    const submitButton = reportForm.querySelector('button[type="submit"]');
    
    reportForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Show loading animation
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating Report...';
        submitButton.disabled = true;
        
        // Add loading overlay to charts
        const chartContainer = document.querySelector('.chart-container');
        if (chartContainer) {
            chartContainer.style.position = 'relative';
            chartContainer.insertAdjacentHTML('beforeend', `
                <div class="chart-loading-overlay">
                    <div class="loading-spinner">
                        <div class="spinner-ring"></div>
                        <div>Updating charts...</div>
                    </div>
                </div>
            `);
        }

        // Simulate processing time
        setTimeout(() => {
            this.submit();
        }, 2000);
    });

    // Date input animations
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.style.boxShadow = '0 0 0 3px rgba(37, 99, 235, 0.1)';
            this.style.borderColor = 'var(--primary)';
            this.parentElement.style.transform = 'translateY(-3px)';
        });

        input.addEventListener('blur', function() {
            this.style.boxShadow = '';
            this.style.borderColor = '';
            this.parentElement.style.transform = 'translateY(0)';
        });
    });

    // Table row animations with data insights
    const tableRows = document.querySelectorAll('.table tbody tr');
    tableRows.forEach((row, index) => {
        row.style.opacity = '0';
        row.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            row.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 1500 + (index * 100));

        // Add hover insights
        row.addEventListener('mouseenter', function() {
            this.style.background = 'linear-gradient(135deg, var(--blue-50), var(--white))';
            this.style.transform = 'scale(1.02)';
            this.style.boxShadow = '0 4px 15px rgba(0, 0, 0, 0.1)';
            
            // Highlight performance percentage
            const performanceBar = this.querySelector('[style*="background: var(--primary)"]');
            if (performanceBar) {
                performanceBar.style.background = 'var(--success)';
                performanceBar.style.animation = 'pulse-glow 1s infinite';
            }
        });

        row.addEventListener('mouseleave', function() {
            this.style.background = '';
            this.style.transform = 'scale(1)';
            this.style.boxShadow = '';
            
            const performanceBar = this.querySelector('[style*="background: var(--success)"]');
            if (performanceBar) {
                performanceBar.style.background = 'var(--primary)';
                performanceBar.style.animation = '';
            }
        });
    });
}

function animateCounter(element, start, end, template, duration) {
    const range = end - start;
    const startTime = Date.now();
    
    function updateCounter() {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const current = start + (range * easeOutCubic(progress));
        
        // Format the number based on the original template
        let formattedNumber;
        if (template.includes('.')) {
            formattedNumber = current.toLocaleString('en-US', {minimumFractionDigits: 2});
        } else {
            formattedNumber = Math.floor(current).toLocaleString();
        }
        
        element.textContent = template.replace(/[\d.,]+/, formattedNumber);
        
        if (progress < 1) {
            requestAnimationFrame(updateCounter);
        } else {
            element.textContent = template;
            element.style.transform = 'scale(1.1)';
            setTimeout(() => {
                element.style.transform = 'scale(1)';
            }, 200);
        }
    }
    
    requestAnimationFrame(updateCounter);
}

function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
}

// Enhanced print and export functions
function printReport() {
    // Add print-specific animations
    document.body.classList.add('printing');
    
    setTimeout(() => {
        window.print();
        document.body.classList.remove('printing');
    }, 100);
}

function exportReport() {
    // Show export animation
    const exportButton = document.querySelector('[onclick="exportReport()"]');
    const originalText = exportButton.innerHTML;
    
    exportButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exporting...';
    exportButton.disabled = true;
    
    // Create CSV data
    let csvContent = "data:text/csv;charset=utf-8,";
    
    // Add headers
    csvContent += "Report Type: <?php echo ucfirst($report_type); ?>\\n";
    csvContent += "Date Range: <?php echo $date_from; ?> to <?php echo $date_to; ?>\\n";
    csvContent += "Generated: <?php echo date('Y-m-d H:i:s'); ?>\\n\\n";
    
    // Add summary data
    csvContent += "Summary\\n";
    csvContent += "Total Revenue,<?php echo $total_revenue; ?>\\n";
    csvContent += "Total Transactions,<?php echo $total_transactions; ?>\\n";
    csvContent += "Total Guests,<?php echo $guest_analytics['total_guests']; ?>\\n\\n";
    
    // Add room performance data
    csvContent += "Room Performance\\n";
    csvContent += "Room,Type,Bookings,Total Nights,Total Revenue,Avg Booking Value\\n";
    
    <?php foreach ($room_performance as $room): ?>
    csvContent += "Room <?php echo addslashes($room['room_number']); ?>,<?php echo addslashes($room['room_type']); ?>,<?php echo $room['total_bookings']; ?>,<?php echo $room['total_nights']; ?>,<?php echo $room['total_revenue']; ?>,<?php echo number_format($room['avg_booking_value'] ?? 0, 2); ?>\\n";
    <?php endforeach; ?>
    
    // Simulate processing time
    setTimeout(() => {
        // Create download link
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "hotel_report_<?php echo $date_from; ?>_to_<?php echo $date_to; ?>.csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        // Reset button
        exportButton.innerHTML = originalText;
        exportButton.disabled = false;
        
        // Show success notification
        AnimationUtils.showNotification('Report exported successfully!', 'success');
    }, 1500);
}

// Additional CSS for report animations
const reportStyles = `
<style>
@keyframes pulse-glow {
    0%, 100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.4); }
    50% { box-shadow: 0 0 0 8px rgba(22, 163, 74, 0); }
}

.chart-loading-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.9);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius-lg);
}

.loading-spinner {
    text-align: center;
    color: var(--primary);
}

.spinner-ring {
    width: 40px;
    height: 40px;
    border: 4px solid var(--gray-200);
    border-top: 4px solid var(--primary);
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto var(--space-3);
}

.chart-container > div {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
}

.stat-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.stat-card:hover {
    transform: translateY(-5px) scale(1.02);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

@media print {
    .printing .chart-container > div {
        animation: none !important;
        transform: none !important;
    }
}

.form-group {
    transition: all 0.3s ease;
}
</style>
`;

document.head.insertAdjacentHTML('beforeend', reportStyles);
</script>

<?php include '../../includes/footer.php'; ?>