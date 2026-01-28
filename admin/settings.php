<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get current user data
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Timezone options
$timezones = [
    'Asia/Kolkata' => 'India Standard Time (IST)',
    'Asia/Dubai' => 'Dubai Time (GST)',
    'Asia/Singapore' => 'Singapore Time (SGT)',
    'America/New_York' => 'Eastern Time (ET)',
    'America/Los_Angeles' => 'Pacific Time (PT)',
    'Europe/London' => 'Greenwich Mean Time (GMT)',
    'Europe/Paris' => 'Central European Time (CET)'
];

// Update profile information
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $company_name = $_POST['company_name'];
    $phone = $_POST['phone'];
    $timezone = $_POST['timezone'];
    
    try {
        $sql = "UPDATE users SET name = ?, company_name = ?, phone = ?, timezone = ?, profile_updated_at = NOW() WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $company_name, $phone, $timezone, $user_id]);
        
        // Update session data
        $_SESSION['user_name'] = $name;
        
        $success = "Profile updated successfully!";
        
        // Refresh user data
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
    } catch(PDOException $e) {
        $error = "Error updating profile: " . $e->getMessage();
    }
}

// Change password
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    if(!password_verify($current_password, $user['password'])) {
        $password_error = "Current password is incorrect!";
    } elseif($new_password !== $confirm_password) {
        $password_error = "New passwords do not match!";
    } elseif(strlen($new_password) < 6) {
        $password_error = "Password must be at least 6 characters long!";
    } else {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$hashed_password, $user_id]);
            
            $password_success = "Password changed successfully!";
            
        } catch(PDOException $e) {
            $password_error = "Error changing password: " . $e->getMessage();
        }
    }
}

// Get user statistics for dashboard
$stats_sql = "SELECT 
    (SELECT COUNT(*) FROM contacts WHERE user_id = ?) as total_contacts,
    (SELECT COUNT(*) FROM templates WHERE user_id = ?) as total_templates,
    (SELECT COUNT(*) FROM messages WHERE user_id = ? AND status = 'sent') as sent_messages,
    (SELECT COUNT(*) FROM campaigns WHERE user_id = ?) as total_campaigns";
$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute([$user_id, $user_id, $user_id, $user_id]);
$user_stats = $stats_stmt->fetch();
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Settings & Profile</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="../index.php" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<div class="row">
    <!-- Left Sidebar - User Info -->
    <div class="col-lg-4">
        <!-- User Profile Card -->
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white text-center">
                <h5 class="mb-0"><i class="fas fa-user-cog"></i> Profile Overview</h5>
            </div>
            <div class="card-body text-center">
                <div class="mb-3">
                    <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center" 
                         style="width: 80px; height: 80px;">
                        <i class="fas fa-user fa-2x text-white"></i>
                    </div>
                </div>
                <h5 class="card-title"><?php echo htmlspecialchars($user['name']); ?></h5>
                <p class="card-text text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                
                <?php if($user['company_name']): ?>
                    <p class="card-text">
                        <i class="fas fa-building"></i> 
                        <?php echo htmlspecialchars($user['company_name']); ?>
                    </p>
                <?php endif; ?>
                
                <?php if($user['phone']): ?>
                    <p class="card-text">
                        <i class="fas fa-phone"></i> 
                        <?php echo htmlspecialchars($user['phone']); ?>
                    </p>
                <?php endif; ?>
                
                <p class="card-text">
                    <i class="fas fa-clock"></i> 
                    Timezone: <?php echo $timezones[$user['timezone']] ?? $user['timezone']; ?>
                </p>
                
                <div class="mt-3">
                    <small class="text-muted">
                        Member since: <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-chart-bar"></i> Account Statistics</h6>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Contacts</span>
                        <span class="badge bg-primary rounded-pill"><?php echo $user_stats['total_contacts']; ?></span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Templates</span>
                        <span class="badge bg-success rounded-pill"><?php echo $user_stats['total_templates']; ?></span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Messages Sent</span>
                        <span class="badge bg-warning rounded-pill"><?php echo $user_stats['sent_messages']; ?></span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Campaigns</span>
                        <span class="badge bg-info rounded-pill"><?php echo $user_stats['total_campaigns']; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Content - Settings Forms -->
    <div class="col-lg-8">
        <!-- Profile Information -->
        <div class="card shadow mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-user-edit"></i> Profile Information</h5>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                <small class="form-text text-muted">Email cannot be changed</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="company_name" class="form-label">Company Name</label>
                                <input type="text" class="form-control" id="company_name" name="company_name" 
                                       value="<?php echo htmlspecialchars($user['company_name'] ?? ''); ?>"
                                       placeholder="Your company or organization">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="Your contact number">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="timezone" class="form-label">Timezone *</label>
                        <select class="form-select" id="timezone" name="timezone" required>
                            <option value="">Select Timezone</option>
                            <?php foreach($timezones as $tz => $label): ?>
                                <option value="<?php echo $tz; ?>" 
                                    <?php echo ($user['timezone'] == $tz) ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">This affects all scheduled message times</small>
                    </div>
                    
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card shadow mb-4">
            <div class="card-header bg-warning text-white">
                <h5 class="mb-0"><i class="fas fa-lock"></i> Change Password</h5>
            </div>
            <div class="card-body">
                <?php if(isset($password_success)): ?>
                    <div class="alert alert-success"><?php echo $password_success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($password_error)): ?>
                    <div class="alert alert-danger"><?php echo $password_error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password *</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password *</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <small class="form-text text-muted">Minimum 6 characters</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </form>
            </div>
        </div>

        <!-- Account Preferences -->
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-cogs"></i> Account Preferences</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Notification Settings</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="email_notifications" checked>
                        <label class="form-check-label" for="email_notifications">
                            Email notifications for message delivery
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="campaign_notifications" checked>
                        <label class="form-check-label" for="campaign_notifications">
                            Campaign completion notifications
                        </label>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Message Preferences</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="auto_retry" checked>
                        <label class="form-check-label" for="auto_retry">
                            Automatically retry failed messages
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="message_preview" checked>
                        <label class="form-check-label" for="message_preview">
                            Show message preview before sending
                        </label>
                    </div>
                </div>
                
                <button type="button" class="btn btn-info" onclick="savePreferences()">
                    <i class="fas fa-save"></i> Save Preferences
                </button>
                
                <hr>
                
                <div class="alert alert-warning">
                    <h6><i class="fas fa-exclamation-triangle"></i> Account Actions</h6>
                    <div class="mt-2">
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="exportData()">
                            <i class="fas fa-download"></i> Export My Data
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm ms-2" onclick="showDeleteModal()">
                            <i class="fas fa-trash"></i> Delete Account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Delete Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Warning:</strong> This action cannot be undone!
                </div>
                <p>Are you sure you want to delete your account? This will:</p>
                <ul>
                    <li>Permanently delete all your data</li>
                    <li>Remove all contacts, templates, and messages</li>
                    <li>Cancel all scheduled campaigns</li>
                </ul>
                <p class="text-danger">This action is irreversible!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="deleteAccount()">
                    <i class="fas fa-trash"></i> Delete My Account
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function savePreferences() {
    // In a real application, you'd send this to the server
    alert('Preferences saved successfully!');
}

function exportData() {
    alert('Data export feature would download all your data in CSV format.');
}

function showDeleteModal() {
    const modal = new bootstrap.Modal(document.getElementById('deleteAccountModal'));
    modal.show();
}

function deleteAccount() {
    if(confirm('Are you absolutely sure? This cannot be undone!')) {
        alert('Account deletion would be processed. This is a demo feature.');
        // In real application: window.location.href = 'delete_account.php';
    }
}

// Password strength indicator
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strength = checkPasswordStrength(password);
    const strengthText = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'][strength];
    const strengthColor = ['danger', 'danger', 'warning', 'info', 'success'][strength];
    
    // Update strength indicator (you can add a visual indicator here)
    console.log('Password strength:', strengthText);
});

function checkPasswordStrength(password) {
    let strength = 0;
    if (password.length >= 6) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]+/)) strength++;
    return Math.min(strength, 4);
}
</script>

<?php include '../footer.php'; ?>