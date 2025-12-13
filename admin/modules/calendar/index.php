<?php
/**
 * Calendar View
 * 
 * Visual calendar interface for viewing and managing reservations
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
$page_title = 'Reservation Calendar';
$page_subtitle = 'Visual calendar view of reservations and room availability';
$page_css = [];

// Initialize variables
$current_month = $_GET['month'] ?? date('m');
$current_year = $_GET['year'] ?? date('Y');
$view_mode = $_GET['view'] ?? 'month'; // month, week, day

// Ensure valid month and year
$current_month = max(1, min(12, intval($current_month)));
$current_year = max(2020, min(2030, intval($current_year)));

// Get calendar data
$first_day_of_month = mktime(0, 0, 0, $current_month, 1, $current_year);
$last_day_of_month = mktime(0, 0, 0, $current_month + 1, 0, $current_year);
$days_in_month = date('t', $first_day_of_month);
$day_of_week_first = date('w', $first_day_of_month);

// Calculate previous and next month
$prev_month = ($current_month == 1) ? 12 : $current_month - 1;
$prev_year = ($current_month == 1) ? $current_year - 1 : $current_year;
$next_month = ($current_month == 12) ? 1 : $current_month + 1;
$next_year = ($current_month == 12) ? $current_year + 1 : $current_year;

// Get reservations for the current month
$start_date = date('Y-m-01', $first_day_of_month);
$end_date = date('Y-m-t', $first_day_of_month);

$reservations_query = "
    SELECT r.*, 
           CONCAT(g.first_name, ' ', g.last_name) as guest_name,
           g.phone,
           rm.room_number,
           rt.type_name as room_type
    FROM reservations r
    LEFT JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    WHERE (DATE(r.check_in_date) BETWEEN ? AND ?) 
       OR (DATE(r.check_out_date) BETWEEN ? AND ?)
       OR (DATE(r.check_in_date) <= ? AND DATE(r.check_out_date) >= ?)
    AND r.status IN ('Confirmed', 'Checked-In', 'Pending')
    ORDER BY r.check_in_date ASC
";

$stmt = $conn->prepare($reservations_query);
$stmt->bind_param("ssssss", $start_date, $end_date, $start_date, $end_date, $start_date, $end_date);
$stmt->execute();
$reservations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Organize reservations by date
$calendar_data = [];
foreach ($reservations as $reservation) {
    $start = new DateTime($reservation['check_in_date']);
    $end = new DateTime($reservation['check_out_date']);
    
    // Add reservation to each day it spans
    $current_date = clone $start;
    while ($current_date <= $end) {
        $date_key = $current_date->format('Y-m-d');
        if (!isset($calendar_data[$date_key])) {
            $calendar_data[$date_key] = [];
        }
        
        // Determine event type for this day
        $event_type = 'ongoing';
        if ($current_date->format('Y-m-d') === $start->format('Y-m-d')) {
            $event_type = 'checkin';
        } elseif ($current_date->format('Y-m-d') === $end->format('Y-m-d')) {
            $event_type = 'checkout';
        }
        
        $calendar_data[$date_key][] = array_merge($reservation, ['event_type' => $event_type]);
        $current_date->add(new DateInterval('P1D'));
    }
}

// Get room availability statistics for the month
$availability_stats = $conn->query("
    SELECT 
        rm.room_number,
        rt.type_name as room_type,
        COUNT(r.id) as reservations_count,
        SUM(DATEDIFF(
            LEAST(DATE(r.check_out_date), '$end_date'),
            GREATEST(DATE(r.check_in_date), '$start_date')
        ) + 1) as occupied_nights
    FROM rooms rm
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    LEFT JOIN reservations r ON rm.id = r.room_id 
        AND r.status IN ('Confirmed', 'Checked-In')
        AND DATE(r.check_in_date) <= '$end_date'
        AND DATE(r.check_out_date) >= '$start_date'
    GROUP BY rm.id, rm.room_number, rt.type_name
    ORDER BY rm.room_number ASC
")->fetch_all(MYSQLI_ASSOC);

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3); align-items: center;">
        <div style="display: flex; gap: var(--space-2);">
            <a href="?month=' . $prev_month . '&year=' . $prev_year . '" class="btn btn-outline btn-sm">
                <i class="fas fa-chevron-left"></i>
            </a>
            <span style="min-width: 120px; text-align: center; font-weight: var(--font-weight-semibold);">
                ' . date('F Y', mktime(0, 0, 0, $current_month, 1, $current_year)) . '
            </span>
            <a href="?month=' . $next_month . '&year=' . $next_year . '" class="btn btn-outline btn-sm">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>
        <a href="?month=' . date('m') . '&year=' . date('Y') . '" class="btn btn-outline">
            <i class="fas fa-calendar-day"></i> Today
        </a>
        <a href="../reservations/" class="btn btn-primary">
            <i class="fas fa-plus"></i> New Reservation
        </a>
    </div>
';

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <!-- Calendar Statistics -->
    <div style="display: grid; grid-template-columns: 3fr 1fr; gap: var(--space-6); margin-bottom: var(--space-6);">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-calendar-alt" style="color: var(--primary); margin-right: var(--space-2);"></i>
                    Reservation Calendar - <?php echo date('F Y', mktime(0, 0, 0, $current_month, 1, $current_year)); ?>
                </h3>
                <p class="card-subtitle">Click on dates to view details and manage reservations</p>
            </div>
            
            <!-- Calendar Grid -->
            <div class="calendar-container">
                <div class="calendar-header">
                    <div class="calendar-day-header">Sun</div>
                    <div class="calendar-day-header">Mon</div>
                    <div class="calendar-day-header">Tue</div>
                    <div class="calendar-day-header">Wed</div>
                    <div class="calendar-day-header">Thu</div>
                    <div class="calendar-day-header">Fri</div>
                    <div class="calendar-day-header">Sat</div>
                </div>
                
                <div class="calendar-grid">
                    <?php
                    // Add empty cells for days before the first day of the month
                    for ($i = 0; $i < $day_of_week_first; $i++) {
                        echo '<div class="calendar-day calendar-day-other-month"></div>';
                    }
                    
                    // Add days of the month
                    for ($day = 1; $day <= $days_in_month; $day++) {
                        $date_key = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                        $day_events = $calendar_data[$date_key] ?? [];
                        $is_today = $date_key === date('Y-m-d');
                        $is_weekend = in_array(date('w', mktime(0, 0, 0, $current_month, $day, $current_year)), [0, 6]);
                        
                        $day_classes = ['calendar-day'];
                        if ($is_today) $day_classes[] = 'calendar-day-today';
                        if ($is_weekend) $day_classes[] = 'calendar-day-weekend';
                        if (!empty($day_events)) $day_classes[] = 'calendar-day-has-events';
                        
                        echo '<div class="' . implode(' ', $day_classes) . '" data-date="' . $date_key . '">';
                        echo '<div class="calendar-day-number">' . $day . '</div>';
                        
                        if (!empty($day_events)) {
                            echo '<div class="calendar-events">';
                            $event_count = 0;
                            foreach ($day_events as $event) {
                                if ($event_count >= 3) {
                                    $remaining = count($day_events) - $event_count;
                                    echo '<div class="calendar-event calendar-event-more">+' . $remaining . ' more</div>';
                                    break;
                                }
                                
                                $event_class = 'calendar-event calendar-event-' . $event['event_type'];
                                $status_class = 'status-' . strtolower(str_replace('-', '_', $event['status']));
                                
                                echo '<div class="' . $event_class . ' ' . $status_class . '" title="' . 
                                     htmlspecialchars($event['guest_name'], ENT_QUOTES, 'UTF-8') . ' - Room ' . 
                                     htmlspecialchars($event['room_number'], ENT_QUOTES, 'UTF-8') . '">';
                                
                                if ($event['event_type'] === 'checkin') {
                                    echo '<i class="fas fa-sign-in-alt"></i> ';
                                } elseif ($event['event_type'] === 'checkout') {
                                    echo '<i class="fas fa-sign-out-alt"></i> ';
                                }
                                
                                echo htmlspecialchars($event['guest_name'], ENT_QUOTES, 'UTF-8');
                                echo '</div>';
                                $event_count++;
                            }
                            echo '</div>';
                        }
                        
                        echo '</div>';
                    }
                    
                    // Fill remaining cells
                    $total_cells = ($day_of_week_first + $days_in_month);
                    $remaining_cells = (7 - ($total_cells % 7)) % 7;
                    for ($i = 0; $i < $remaining_cells; $i++) {
                        echo '<div class="calendar-day calendar-day-other-month"></div>';
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <!-- Legend and Room Availability -->
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Legend</h4>
            </div>
            <div class="card-body">
                <div style="display: flex; flex-direction: column; gap: var(--space-3);">
                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                        <div class="legend-item legend-checkin"></div>
                        <span style="font-size: var(--font-size-sm);">Check-in</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                        <div class="legend-item legend-checkout"></div>
                        <span style="font-size: var(--font-size-sm);">Check-out</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                        <div class="legend-item legend-ongoing"></div>
                        <span style="font-size: var(--font-size-sm);">Stay ongoing</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                        <div class="legend-item legend-pending"></div>
                        <span style="font-size: var(--font-size-sm);">Pending</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Room Availability Summary -->
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">
                <i class="fas fa-bed" style="color: var(--info); margin-right: var(--space-2);"></i>
                Room Availability Summary
            </h4>
            <p class="card-subtitle">Occupancy rates for <?php echo date('F Y', mktime(0, 0, 0, $current_month, 1, $current_year)); ?></p>
        </div>
        
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Room Number</th>
                        <th>Room Type</th>
                        <th>Reservations</th>
                        <th>Occupied Nights</th>
                        <th>Occupancy Rate</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($availability_stats as $room): ?>
                        <?php 
                        $occupancy_rate = ($room['occupied_nights'] / $days_in_month) * 100;
                        $status_class = 'badge-success';
                        $status_text = 'Available';
                        
                        if ($occupancy_rate >= 90) {
                            $status_class = 'badge-danger';
                            $status_text = 'Fully Booked';
                        } elseif ($occupancy_rate >= 70) {
                            $status_class = 'badge-warning';
                            $status_text = 'High Demand';
                        } elseif ($occupancy_rate >= 40) {
                            $status_class = 'badge-info';
                            $status_text = 'Moderate';
                        }
                        ?>
                        <tr>
                            <td>
                                <div style="font-weight: var(--font-weight-semibold);">
                                    Room <?php echo htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                    <?php echo htmlspecialchars($room['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-outline">
                                    <?php echo number_format($room['reservations_count']); ?> bookings
                                </span>
                            </td>
                            <td>
                                <div><?php echo number_format($room['occupied_nights'] ?? 0); ?> nights</div>
                                <div style="font-size: var(--font-size-sm); color: var(--gray-500);">
                                    of <?php echo $days_in_month; ?> days
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: var(--space-2);">
                                    <div class="progress-bar" style="width: 60px;">
                                        <div class="progress-fill" style="width: <?php echo min(100, $occupancy_rate); ?>%"></div>
                                    </div>
                                    <span style="font-weight: var(--font-weight-semibold);">
                                        <?php echo number_format($occupancy_rate, 1); ?>%
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Day Details Modal -->
<div class="modal" id="dayModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalDate">Day Details</h3>
                <button type="button" class="modal-close" onclick="closeDayModal()">&times;</button>
            </div>
            <div class="modal-body" id="modalContent">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeDayModal()">Close</button>
                <a href="#" id="newReservationBtn" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Reservation
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Styles -->
<style>
.calendar-container {
    background: var(--white);
}

.calendar-header {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    background: var(--gray-100);
    border-bottom: 2px solid var(--gray-200);
}

.calendar-day-header {
    padding: var(--space-3);
    text-align: center;
    font-weight: var(--font-weight-semibold);
    color: var(--gray-700);
    border-right: 1px solid var(--gray-200);
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 1px;
    background: var(--gray-200);
}

.calendar-day {
    background: var(--white);
    min-height: 120px;
    padding: var(--space-2);
    cursor: pointer;
    transition: var(--transition);
    position: relative;
}

.calendar-day:hover {
    background: var(--gray-50);
}

.calendar-day-today {
    background: var(--primary-light);
}

.calendar-day-weekend {
    background: var(--gray-25);
}

.calendar-day-other-month {
    background: var(--gray-100);
    cursor: default;
}

.calendar-day-has-events {
    background: var(--blue-25);
}

.calendar-day-number {
    font-weight: var(--font-weight-semibold);
    color: var(--gray-900);
    margin-bottom: var(--space-2);
}

.calendar-events {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.calendar-event {
    font-size: var(--font-size-xs);
    padding: 2px 4px;
    border-radius: var(--radius-sm);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.2;
}

.calendar-event-checkin {
    background: var(--success-light);
    color: var(--success-dark);
    border-left: 3px solid var(--success);
}

.calendar-event-checkout {
    background: var(--info-light);
    color: var(--info-dark);
    border-left: 3px solid var(--info);
}

.calendar-event-ongoing {
    background: var(--gray-100);
    color: var(--gray-700);
    border-left: 3px solid var(--gray-400);
}

.calendar-event-more {
    background: var(--warning-light);
    color: var(--warning-dark);
    text-align: center;
    font-style: italic;
}

.status-pending {
    opacity: 0.7;
    border-style: dashed !important;
}

.status-checked_in {
    font-weight: var(--font-weight-semibold);
}

.legend-item {
    width: 16px;
    height: 16px;
    border-radius: var(--radius-sm);
    flex-shrink: 0;
}

.legend-checkin {
    background: var(--success-light);
    border-left: 3px solid var(--success);
}

.legend-checkout {
    background: var(--info-light);
    border-left: 3px solid var(--info);
}

.legend-ongoing {
    background: var(--gray-100);
    border-left: 3px solid var(--gray-400);
}

.legend-pending {
    background: var(--warning-light);
    border-left: 3px dashed var(--warning);
}

.progress-bar {
    background: var(--gray-200);
    border-radius: var(--radius-full);
    height: 8px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--success), var(--warning), var(--danger));
    border-radius: var(--radius-full);
    transition: width 0.3s ease;
}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    padding: var(--space-4);
}

.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-dialog {
    background: var(--white);
    border-radius: var(--radius-lg);
    max-width: 600px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-lg {
    max-width: 800px;
}

.modal-header {
    padding: var(--space-6);
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.modal-header h3 {
    margin: 0;
    font-size: var(--font-size-xl);
    color: var(--gray-900);
}

.modal-close {
    background: none;
    border: none;
    font-size: var(--font-size-2xl);
    color: var(--gray-500);
    cursor: pointer;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    color: var(--gray-700);
}

.modal-body {
    padding: var(--space-6);
}

.modal-footer {
    padding: var(--space-6);
    border-top: 1px solid var(--gray-200);
    display: flex;
    gap: var(--space-3);
    justify-content: flex-end;
}

@media (max-width: 768px) {
    .calendar-day {
        min-height: 80px;
        padding: var(--space-1);
    }
    
    .calendar-day-number {
        font-size: var(--font-size-sm);
    }
    
    .calendar-event {
        font-size: 10px;
        padding: 1px 2px;
    }
}
</style>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Calendar day click handlers
    const calendarDays = document.querySelectorAll('.calendar-day[data-date]');
    calendarDays.forEach(day => {
        day.addEventListener('click', function() {
            const date = this.getAttribute('data-date');
            showDayDetails(date);
        });
    });
});

function showDayDetails(date) {
    const modal = document.getElementById('dayModal');
    const modalDate = document.getElementById('modalDate');
    const modalContent = document.getElementById('modalContent');
    const newReservationBtn = document.getElementById('newReservationBtn');
    
    // Format date for display
    const dateObj = new Date(date + 'T00:00:00');
    const formattedDate = dateObj.toLocaleDateString('en-US', { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
    
    modalDate.textContent = formattedDate;
    modalContent.innerHTML = '<div style="text-align: center; padding: var(--space-4);"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    
    // Set new reservation link
    newReservationBtn.href = '../reservations/add.php?date=' + date;
    
    // Show modal
    modal.classList.add('show');
    
    // Load day details via AJAX (you can implement this)
    loadDayDetails(date);
}

function loadDayDetails(date) {
    // This would typically load via AJAX
    // For now, we'll show a placeholder
    const modalContent = document.getElementById('modalContent');
    
    // Get events for this date from calendar data
    const dayElement = document.querySelector(`[data-date="${date}"]`);
    const events = dayElement ? dayElement.querySelectorAll('.calendar-event') : [];
    
    let content = '<h4>Reservations for this date:</h4>';
    
    if (events.length === 0) {
        content += '<p style="color: var(--gray-500); text-align: center; padding: var(--space-4);">No reservations found for this date.</p>';
    } else {
        content += '<div style="display: flex; flex-direction: column; gap: var(--space-3);">';
        events.forEach(event => {
            if (!event.classList.contains('calendar-event-more')) {
                const title = event.getAttribute('title') || event.textContent;
                const eventType = event.classList.contains('calendar-event-checkin') ? 'Check-in' :
                                event.classList.contains('calendar-event-checkout') ? 'Check-out' : 'Ongoing Stay';
                
                content += `
                    <div style="padding: var(--space-3); border: 1px solid var(--gray-200); border-radius: var(--radius-md);">
                        <div style="font-weight: var(--font-weight-semibold);">${title}</div>
                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">${eventType}</div>
                    </div>
                `;
            }
        });
        content += '</div>';
    }
    
    modalContent.innerHTML = content;
}

function closeDayModal() {
    document.getElementById('dayModal').classList.remove('show');
}

// Close modal when clicking outside
document.getElementById('dayModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDayModal();
    }
});

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDayModal();
    }
});
</script>

<?php include '../../includes/footer.php'; ?>