<?php
/**
 * Backup & Restore Management Page
 * 
 * Database backup, restore, and system maintenance tools
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration and dependencies
require_once '../../../config/constants.php';
require_once '../../../config/database.php';
require_once '../../../config/navigation.php';
require_once '../../../includes/auth_check.php';
require_once '../../../includes/functions.php';

// Page configuration
$page_title = 'Backup & Restore';
$page_subtitle = 'Database backup, restore, and system maintenance';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$backup_info = [];

// Backup directory
$backup_dir = dirname(dirname(dirname(dirname(__DIR__)))) . '/backups/';
if (!is_dir($backup_dir)) {
    mkdir($backup_dir, 0755, true);
}

// Get database info
try {
    $db_info_query = "
        SELECT 
            COUNT(*) as total_tables,
            SUM(table_rows) as total_rows,
            ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as db_size_mb
        FROM information_schema.tables 
        WHERE table_schema = DATABASE()
    ";
    $db_info_result = $conn->query($db_info_query);
    if ($db_info_result) {
        $backup_info['database'] = $db_info_result->fetch_assoc();
    }
} catch (Exception $e) {
    $errors[] = "Error getting database info: " . $e->getMessage();
}

// Get existing backups
$existing_backups = [];
if (is_dir($backup_dir)) {
    $backup_files = glob($backup_dir . '*.sql');
    foreach ($backup_files as $file) {
        $existing_backups[] = [
            'filename' => basename($file),
            'path' => $file,
            'size' => filesize($file),
            'created' => date('Y-m-d H:i:s', filemtime($file)),
            'age_days' => floor((time() - filemtime($file)) / (60 * 60 * 24))
        ];
    }
    
    // Sort by creation date (newest first)
    usort($existing_backups, function($a, $b) {
        return strcmp($b['created'], $a['created']);
    });
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        switch ($_POST['action']) {
            case 'create_backup':
                try {
                    $backup_name = sanitize($_POST['backup_name'] ?? '');
                    $include_data = isset($_POST['include_data']) ? true : false;
                    
                    if (empty($backup_name)) {
                        $backup_name = 'backup_' . date('Y-m-d_H-i-s');
                    } else {
                        $backup_name = preg_replace('/[^a-zA-Z0-9_-]/', '', $backup_name);
                        $backup_name .= '_' . date('Y-m-d_H-i-s');
                    }
                    
                    $backup_file = $backup_dir . $backup_name . '.sql';
                    
                    // Create backup
                    $backup_content = generateDatabaseBackup($conn, $include_data);
                    
                    if (file_put_contents($backup_file, $backup_content)) {
                        $file_size = filesize($backup_file);
                        $file_size_mb = round($file_size / 1024 / 1024, 2);
                        setFlashMessage("Backup created successfully! File: {$backup_name}.sql ({$file_size_mb} MB)", 'success');
                    } else {
                        $errors[] = "Failed to save backup file.";
                    }
                    
                } catch (Exception $e) {
                    $errors[] = "Error creating backup: " . $e->getMessage();
                }
                break;
                
            case 'restore_backup':
                $backup_file = sanitize($_POST['backup_file'] ?? '');
                $confirm_restore = isset($_POST['confirm_restore']) ? true : false;
                
                if (!$confirm_restore) {
                    $errors[] = "Please confirm that you want to restore the backup by checking the confirmation box.";
                } elseif (empty($backup_file) || !file_exists($backup_dir . $backup_file)) {
                    $errors[] = "Backup file not found.";
                } else {
                    try {
                        $sql_content = file_get_contents($backup_dir . $backup_file);
                        
                        if ($sql_content) {
                            // Execute SQL restoration
                            $restore_result = executeSQLBackup($conn, $sql_content);
                            
                            if ($restore_result['success']) {
                                setFlashMessage("Database restored successfully! Executed {$restore_result['queries']} queries.", 'success');
                            } else {
                                $errors[] = "Restore failed: " . $restore_result['error'];
                            }
                        } else {
                            $errors[] = "Could not read backup file.";
                        }
                    } catch (Exception $e) {
                        $errors[] = "Error restoring backup: " . $e->getMessage();
                    }
                }
                break;
                
            case 'delete_backup':
                $backup_file = sanitize($_POST['backup_file'] ?? '');
                
                if (!empty($backup_file) && file_exists($backup_dir . $backup_file)) {
                    if (unlink($backup_dir . $backup_file)) {
                        setFlashMessage("Backup file deleted successfully.", 'success');
                    } else {
                        $errors[] = "Failed to delete backup file.";
                    }
                } else {
                    $errors[] = "Backup file not found.";
                }
                break;
                
            case 'cleanup_old_backups':
                $days_old = (int)($_POST['cleanup_days'] ?? 30);
                $cutoff_time = time() - ($days_old * 24 * 60 * 60);
                $deleted_count = 0;
                
                foreach ($existing_backups as $backup) {
                    if (filemtime($backup['path']) < $cutoff_time) {
                        if (unlink($backup['path'])) {
                            $deleted_count++;
                        }
                    }
                }
                
                setFlashMessage("Cleanup completed! Deleted {$deleted_count} old backup files.", 'success');
                break;
                
            case 'optimize_database':
                try {
                    $optimized_tables = 0;
                    $tables_result = $conn->query("SHOW TABLES");
                    
                    while ($table = $tables_result->fetch_array(MYSQLI_NUM)) {
                        $table_name = $table[0];
                        $conn->query("OPTIMIZE TABLE `{$table_name}`");
                        $optimized_tables++;
                    }
                    
                    setFlashMessage("Database optimization completed! Optimized {$optimized_tables} tables.", 'success');
                    
                } catch (Exception $e) {
                    $errors[] = "Error optimizing database: " . $e->getMessage();
                }
                break;
        }
    } else {
        setFlashMessage("Invalid security token.", 'error');
    }
    
    if (empty($errors)) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

/**
 * Generate database backup SQL
 */
function generateDatabaseBackup($conn, $include_data = true) {
    $backup = "-- Hotel Management System Database Backup\n";
    $backup .= "-- Created: " . date('Y-m-d H:i:s') . "\n";
    $backup .= "-- Database: " . $conn->real_escape_string($_ENV['DB_NAME'] ?? 'hotel_management_system') . "\n\n";
    
    $backup .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
    
    // Get all tables
    $tables_result = $conn->query("SHOW TABLES");
    
    while ($table = $tables_result->fetch_array(MYSQLI_NUM)) {
        $table_name = $table[0];
        
        // Get table structure
        $create_result = $conn->query("SHOW CREATE TABLE `{$table_name}`");
        $create_row = $create_result->fetch_array(MYSQLI_NUM);
        
        $backup .= "-- Table structure for {$table_name}\n";
        $backup .= "DROP TABLE IF EXISTS `{$table_name}`;\n";
        $backup .= $create_row[1] . ";\n\n";
        
        if ($include_data) {
            // Get table data
            $data_result = $conn->query("SELECT * FROM `{$table_name}`");
            
            if ($data_result && $data_result->num_rows > 0) {
                $backup .= "-- Data for table {$table_name}\n";
                
                while ($row = $data_result->fetch_assoc()) {
                    $values = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } else {
                            $values[] = "'" . $conn->real_escape_string($value) . "'";
                        }
                    }
                    
                    $backup .= "INSERT INTO `{$table_name}` VALUES (" . implode(', ', $values) . ");\n";
                }
                $backup .= "\n";
            }
        }
    }
    
    $backup .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    
    return $backup;
}

/**
 * Execute SQL backup restoration
 */
function executeSQLBackup($conn, $sql_content) {
    $queries = explode(';', $sql_content);
    $executed = 0;
    $errors = [];
    
    // Disable foreign key checks
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    
    foreach ($queries as $query) {
        $query = trim($query);
        if (empty($query) || substr($query, 0, 2) === '--') {
            continue;
        }
        
        if ($conn->query($query)) {
            $executed++;
        } else {
            $errors[] = "Query failed: " . $conn->error;
        }
    }
    
    // Re-enable foreign key checks
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    
    return [
        'success' => empty($errors),
        'queries' => $executed,
        'error' => empty($errors) ? null : implode(', ', $errors)
    ];
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <button class="btn btn-primary" onclick="showBackupModal()">
            <i class="fas fa-database"></i> Create Backup
        </button>
        <button class="btn btn-outline" onclick="optimizeDatabase()">
            <i class="fas fa-tools"></i> Optimize Database
        </button>
    </div>
';

// Include header
include '../../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <h4><i class="fas fa-exclamation-triangle"></i> Errors Found</h4>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <!-- Database Information -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-database"></i>
                Database Information
            </h3>
        </div>
        <div style="padding: var(--space-6);">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4);">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $backup_info['database']['total_tables'] ?? 0; ?></div>
                    <div class="stat-label">Total Tables</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo number_format($backup_info['database']['total_rows'] ?? 0); ?></div>
                    <div class="stat-label">Total Records</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $backup_info['database']['db_size_mb'] ?? 0; ?> MB</div>
                    <div class="stat-label">Database Size</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo count($existing_backups); ?></div>
                    <div class="stat-label">Available Backups</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Backup Operations -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-tools"></i>
                Database Operations
            </h3>
        </div>
        <div style="padding: var(--space-6);">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-6);">
                
                <!-- Create Backup -->
                <div class="operation-card">
                    <div class="operation-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <h4>Create Database Backup</h4>
                    <p>Generate a complete backup of your database including structure and data.</p>
                    <button class="btn btn-primary" onclick="showBackupModal()">
                        <i class="fas fa-plus"></i> Create Backup
                    </button>
                </div>
                
                <!-- Optimize Database -->
                <div class="operation-card">
                    <div class="operation-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h4>Optimize Database</h4>
                    <p>Optimize all database tables to improve performance and reclaim space.</p>
                    <button class="btn btn-secondary" onclick="optimizeDatabase()">
                        <i class="fas fa-cog"></i> Optimize Now
                    </button>
                </div>
                
                <!-- Cleanup Old Backups -->
                <div class="operation-card">
                    <div class="operation-icon">
                        <i class="fas fa-broom"></i>
                    </div>
                    <h4>Cleanup Old Backups</h4>
                    <p>Remove backup files older than a specified number of days to free up space.</p>
                    <button class="btn btn-outline" onclick="showCleanupModal()">
                        <i class="fas fa-trash"></i> Cleanup Backups
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Existing Backups -->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 class="card-title">
                    <i class="fas fa-archive"></i>
                    Available Backups
                </h3>
                <p style="margin: 0; color: var(--gray-600); font-size: var(--font-size-sm);">
                    Manage and restore database backups
                </p>
            </div>
            <button class="btn btn-outline btn-sm" onclick="location.reload()">
                <i class="fas fa-refresh"></i> Refresh
            </button>
        </div>
        
        <div style="padding: var(--space-6);">
            <?php if (empty($existing_backups)): ?>
                <div style="text-align: center; padding: var(--space-8);">
                    <i class="fas fa-archive" style="font-size: 64px; color: var(--gray-300); margin-bottom: var(--space-4);"></i>
                    <h3 style="color: var(--gray-500);">No Backups Found</h3>
                    <p style="color: var(--gray-400);">Create your first database backup to get started.</p>
                    <button class="btn btn-primary" onclick="showBackupModal()">
                        <i class="fas fa-database"></i> Create First Backup
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Backup Name</th>
                                <th>Size</th>
                                <th>Created</th>
                                <th>Age</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($existing_backups as $backup): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: var(--space-2);">
                                            <i class="fas fa-file-archive" style="color: var(--primary);"></i>
                                            <span style="font-family: monospace;"><?php echo htmlspecialchars($backup['filename'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span><?php echo formatBytes($backup['size']); ?></span>
                                    </td>
                                    <td>
                                        <div><?php echo date('M d, Y', strtotime($backup['created'])); ?></div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-500);"><?php echo date('g:i A', strtotime($backup['created'])); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $backup['age_days'] > 30 ? 'badge-warning' : 'badge-secondary'; ?>">
                                            <?php echo $backup['age_days']; ?> days
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: var(--space-1);">
                                            <a href="../../../handlers/download_backup.php?file=<?php echo urlencode($backup['filename']); ?>" 
                                               class="btn btn-outline btn-sm" title="Download Backup">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <button class="btn btn-outline btn-sm" onclick="restoreBackup('<?php echo htmlspecialchars($backup['filename'], ENT_QUOTES, 'UTF-8'); ?>')" title="Restore Backup">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                            <button class="btn btn-outline btn-sm text-danger" onclick="deleteBackup('<?php echo htmlspecialchars($backup['filename'], ENT_QUOTES, 'UTF-8'); ?>')" title="Delete Backup">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create Backup Modal -->
<div class="modal-overlay" id="backupModal" style="display: none;">
    <div class="modal-container" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-database"></i> Create Database Backup</h3>
            <button type="button" onclick="hideBackupModal()" class="btn-close">&times;</button>
        </div>
        <form method="POST" id="backupForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="create_backup">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="backup_name" class="form-label">Backup Name (Optional)</label>
                    <input type="text" id="backup_name" name="backup_name" class="form-input" 
                           placeholder="e.g., before_update">
                    <p style="font-size: var(--font-size-xs); color: var(--gray-500); margin-top: var(--space-1);">
                        Leave empty for automatic naming with timestamp
                    </p>
                </div>
                
                <div class="form-group">
                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                        <input type="checkbox" id="include_data" name="include_data" value="1" checked class="form-checkbox">
                        <label for="include_data" style="margin: 0;">Include table data</label>
                    </div>
                    <p style="font-size: var(--font-size-xs); color: var(--gray-500); margin-top: var(--space-1);">
                        Uncheck to backup only table structure
                    </p>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Note:</strong> Creating a backup may take several minutes for large databases.
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="hideBackupModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Backup</button>
            </div>
        </form>
    </div>
</div>

<!-- Restore Backup Modal -->
<div class="modal-overlay" id="restoreModal" style="display: none;">
    <div class="modal-container" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-undo"></i> Restore Database Backup</h3>
            <button type="button" onclick="hideRestoreModal()" class="btn-close">&times;</button>
        </div>
        <form method="POST" id="restoreForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="restore_backup">
            <input type="hidden" name="backup_file" id="restore_backup_file">
            
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Warning:</strong> Restoring a backup will completely replace your current database. This action cannot be undone!
                </div>
                
                <div class="form-group">
                    <label class="form-label">Selected Backup File:</label>
                    <div style="font-family: monospace; background: var(--gray-100); padding: var(--space-2); border-radius: var(--radius); margin-top: var(--space-1);" id="restore_filename">
                        <!-- Will be populated by JavaScript -->
                    </div>
                </div>
                
                <div class="form-group">
                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                        <input type="checkbox" id="confirm_restore" name="confirm_restore" value="1" class="form-checkbox">
                        <label for="confirm_restore" style="margin: 0;">I understand that this will replace all current data</label>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="hideRestoreModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Restore Database</button>
            </div>
        </form>
    </div>
</div>

<!-- Cleanup Backups Modal -->
<div class="modal-overlay" id="cleanupModal" style="display: none;">
    <div class="modal-container" style="max-width: 400px;">
        <div class="modal-header">
            <h3><i class="fas fa-broom"></i> Cleanup Old Backups</h3>
            <button type="button" onclick="hideCleanupModal()" class="btn-close">&times;</button>
        </div>
        <form method="POST" id="cleanupForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="cleanup_old_backups">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="cleanup_days" class="form-label">Delete backups older than:</label>
                    <select id="cleanup_days" name="cleanup_days" class="form-select">
                        <option value="7">7 days</option>
                        <option value="14">14 days</option>
                        <option value="30" selected>30 days</option>
                        <option value="60">60 days</option>
                        <option value="90">90 days</option>
                    </select>
                </div>
                
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    This action cannot be undone. Deleted backup files cannot be recovered.
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="hideCleanupModal()">Cancel</button>
                <button type="submit" class="btn btn-warning">Cleanup Backups</button>
            </div>
        </form>
    </div>
</div>

<!-- Additional Styles -->
<style>
.operation-card {
    background: var(--gray-50);
    border-radius: var(--radius-lg);
    padding: var(--space-6);
    text-align: center;
    border: 1px solid var(--gray-200);
    transition: box-shadow 0.2s ease;
}

.operation-card:hover {
    box-shadow: var(--shadow-md);
}

.operation-icon {
    width: 64px;
    height: 64px;
    background: var(--primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto var(--space-4);
    color: white;
    font-size: 24px;
}

.operation-card h4 {
    margin: 0 0 var(--space-2) 0;
    color: var(--gray-900);
    font-size: var(--font-size-lg);
}

.operation-card p {
    margin: 0 0 var(--space-4) 0;
    color: var(--gray-600);
    font-size: var(--font-size-sm);
    line-height: 1.5;
}

.alert-info {
    background: #e3f2fd;
    border: 1px solid #bbdefb;
    color: #0d47a1;
}

.alert-warning {
    background: #fff3e0;
    border: 1px solid #ffcc02;
    color: #e65100;
}
</style>

<!-- JavaScript -->
<script>
<?php
// Helper function for formatting bytes
function formatBytes($size, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}
?>

// Modal Functions
function showBackupModal() {
    document.getElementById('backupModal').style.display = 'flex';
    setTimeout(() => document.getElementById('backupModal').classList.add('show'), 10);
}

function hideBackupModal() {
    const modal = document.getElementById('backupModal');
    modal.classList.remove('show');
    setTimeout(() => modal.style.display = 'none', 300);
}

function showRestoreModal() {
    document.getElementById('restoreModal').style.display = 'flex';
    setTimeout(() => document.getElementById('restoreModal').classList.add('show'), 10);
}

function hideRestoreModal() {
    const modal = document.getElementById('restoreModal');
    modal.classList.remove('show');
    setTimeout(() => modal.style.display = 'none', 300);
}

function showCleanupModal() {
    document.getElementById('cleanupModal').style.display = 'flex';
    setTimeout(() => document.getElementById('cleanupModal').classList.add('show'), 10);
}

function hideCleanupModal() {
    const modal = document.getElementById('cleanupModal');
    modal.classList.remove('show');
    setTimeout(() => modal.style.display = 'none', 300);
}

// Backup Management Functions
function restoreBackup(filename) {
    document.getElementById('restore_backup_file').value = filename;
    document.getElementById('restore_filename').textContent = filename;
    document.getElementById('confirm_restore').checked = false;
    showRestoreModal();
}

function deleteBackup(filename) {
    if (confirm(`Are you sure you want to delete the backup "${filename}"?\n\nThis action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="delete_backup">
            <input type="hidden" name="backup_file" value="${filename}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function optimizeDatabase() {
    if (confirm('Optimize database?\n\nThis process may take a few minutes and will improve database performance.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="optimize_database">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Form Validation
document.getElementById('backupForm').addEventListener('submit', function(e) {
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Backup...';
});

document.getElementById('restoreForm').addEventListener('submit', function(e) {
    const confirmCheckbox = document.getElementById('confirm_restore');
    
    if (!confirmCheckbox.checked) {
        e.preventDefault();
        alert('Please confirm that you understand this action will replace all current data.');
        return false;
    }
    
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Restoring...';
});

// Close modals on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideBackupModal();
        hideRestoreModal();
        hideCleanupModal();
    }
});
</script>

<?php include '../../../includes/footer.php'; ?>