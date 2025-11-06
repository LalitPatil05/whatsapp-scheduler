<?php
// Set timezone at the very beginning
if(!ini_get('date.timezone')) {
    date_default_timezone_set('Asia/Kolkata');
}
include 'config/database.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get advanced stats
$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
        SUM(CASE WHEN status = 'due' THEN 1 ELSE 0 END) as due,
        SUM(CASE WHEN status = 'sending' THEN 1 ELSE 0 END) as sending
    FROM scheduled_messages 
    WHERE user_id = $user_id
")->fetch();

// Get today's messages
$today_start = date('Y-m-d 00:00:00');
$today_end = date('Y-m-d 23:59:59');
$today_stats = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent
    FROM scheduled_messages 
    WHERE user_id = ? AND scheduled_time BETWEEN ? AND ?
");
$today_stats->execute([$user_id, $today_start, $today_end]);
$today = $today_stats->fetch();

// Get recent activity
$recent = $conn->prepare("
    SELECT m.* 
    FROM scheduled_messages m 
    WHERE m.user_id = ? 
    ORDER BY m.created_at DESC 
    LIMIT 5
");
$recent->execute([$user_id]);
$recent_activity = $recent->fetchAll();
?>

<div class="row">
    <div class="col-md-12">
        <h2>🚀 Advanced Dashboard</h2>
        <p class="text-muted">Real-time monitoring & analytics</p>
    </div>
</div>

<!-- Real-time Stats -->
<div class="row mt-4">
    <div class="col-md-2">
        <div class="card text-white bg-primary">
            <div class="card-body text-center">
                <h6>Total</h6>
                <h3><?php echo $stats['total']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-success">
            <div class="card-body text-center">
                <h6>Sent</h6>
                <h3><?php echo $stats['sent']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-warning">
            <div class="card-body text-center">
                <h6>Pending</h6>
                <h3><?php echo $stats['pending']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-info">
            <div class="card-body text-center">
                <h6>Due</h6>
                <h3><?php echo $stats['due']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-secondary">
            <div class="card-body text-center">
                <h6>Sending</h6>
                <h3><?php echo $stats['sending']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card text-white bg-danger">
            <div class="card-body text-center">
                <h6>Failed</h6>
                <h3><?php echo $stats['failed']; ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Today's Overview -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">📊 Today's Overview</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4><?php echo $today['total']; ?></h4>
                        <small class="text-muted">Scheduled Today</small>
                    </div>
                    <div class="col-6">
                        <h4><?php echo $today['sent']; ?></h4>
                        <small class="text-muted">Sent Today</small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">⚡ Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <button class="btn btn-success" onclick="runCronManually()">
                        🔄 Run Scheduler Now
                    </button>
                    <button class="btn btn-info" onclick="checkDueMessages()">
                        📋 Check Due Messages
                    </button>
                    <a href="compose.php" class="btn btn-primary">
                        ✏️ Compose New Message
                    </a>
                    <a href="schedule.php" class="btn btn-warning">
                        📅 View All Messages
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">✅ System Status</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2 p-2 border-bottom">
                    <span>Automatic Scheduler:</span>
                    <span class="badge bg-success">Active</span>
                </div>
                <div class="d-flex justify-content-between mb-2 p-2 border-bottom">
                    <span>Database:</span>
                    <span class="badge bg-success">Connected</span>
                </div>
                <div class="d-flex justify-content-between mb-2 p-2 border-bottom">
                    <span>Messages in Queue:</span>
                    <span class="badge bg-warning"><?php echo $stats['due'] + $stats['pending']; ?></span>
                </div>
                <div class="d-flex justify-content-between p-2">
                    <span>Last Check:</span>
                    <span class="text-muted small"><?php echo date('h:i:s A'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Upcoming Messages -->
<div class="card mt-3">
    <div class="card-header">
        <h5 class="mb-0">⏰ Upcoming Messages</h5>
    </div>
    <div class="card-body">
        <?php
        $upcoming = $conn->prepare("
            SELECT * FROM scheduled_messages 
            WHERE user_id = ? AND status = 'pending' 
            AND scheduled_time > ?
            ORDER BY scheduled_time ASC 
            LIMIT 3
        ");
        $upcoming->execute([$user_id, date('Y-m-d H:i:s')]);
        $upcoming_messages = $upcoming->fetchAll();
        
        if(empty($upcoming_messages)): ?>
            <div class="text-center text-muted py-2">
                <small>No upcoming messages</small>
            </div>
        <?php else: ?>
            <?php foreach($upcoming_messages as $msg): ?>
            <div class="border-bottom pb-2 mb-2">
                <div class="d-flex justify-content-between">
                    <small class="text-truncate" style="max-width: 120px;">
                        <?php echo $msg['phone_number']; ?>
                    </small>
                    <small class="text-muted">
                        <?php echo date('h:i A', strtotime($msg['scheduled_time'])); ?>
                    </small>
                </div>
                <small class="text-muted d-block text-truncate">
                    <?php echo substr($msg['message'], 0, 30) . '...'; ?>
                </small>
                <small class="text-info">
                    <?php 
                    $time_remaining = strtotime($msg['scheduled_time']) - time();
                    $hours = floor($time_remaining / 3600);
                    $minutes = floor(($time_remaining % 3600) / 60);
                    
                    if($hours > 0) {
                        echo "In $hours hr $minutes min";
                    } else {
                        echo "In $minutes min";
                    }
                    ?>
                </small>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">📋 Recent Activity</h5>
            </div>
            <div class="card-body">
                <?php if(empty($recent_activity)): ?>
                    <div class="text-center text-muted py-4">
                        <p>No recent activity</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Time</th>
                                    <th>Phone</th>
                                    <th>Message</th>
                                    <th>Status</th>
                                    <th>Scheduled For</th>
                                    <th>Sent At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_activity as $activity): ?>
                                <tr>
                                    <td>
                                        <small><?php 
                                        // Created time (local)
                                        echo date('M j, h:i A', strtotime($activity['created_at'])); 
                                        ?></small>
                                    </td>
                                    <td>
                                        <small><?php echo $activity['phone_number']; ?></small>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="alert('<?php echo addslashes($activity['message']); ?>')">
                                            👀 View
                                        </button>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            switch($activity['status']) {
                                                case 'sent': echo 'success'; break;
                                                case 'pending': echo 'warning'; break;
                                                case 'failed': echo 'danger'; break;
                                                case 'due': echo 'info'; break;
                                                case 'sending': echo 'secondary'; break;
                                                default: echo 'light';
                                            }
                                        ?>">
                                            <?php 
                                            switch($activity['status']) {
                                                case 'sent': echo '✅ Sent'; break;
                                                case 'pending': echo '⏳ Pending'; break;
                                                case 'failed': echo '❌ Failed'; break;
                                                case 'due': echo '🚨 Due'; break;
                                                case 'sending': echo '🔄 Sending'; break;
                                                default: echo $activity['status'];
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php 
                                        // Scheduled time (local)
                                        echo date('M j, h:i A', strtotime($activity['scheduled_time'])); 
                                        ?></small>
                                    </td>
                                    <td>
                                        <small><?php 
                                        // Sent time (local)
                                        if($activity['sent_at']) {
                                            echo date('M j, h:i A', strtotime($activity['sent_at']));
                                        } else {
                                            echo '-';
                                        }
                                        ?></small>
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
</div>

<script>
// Auto-refresh dashboard every 30 seconds
setInterval(() => {
    location.reload();
}, 30000);

function runCronManually() {
    if(confirm('Run scheduler manually? This will process all due messages.')) {
        // Show loading state
        const btn = event.target;
        const originalText = btn.innerHTML;
        btn.innerHTML = '🔄 Running...';
        btn.disabled = true;
        
        fetch('cron_job.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(result => {
                alert('Scheduler completed!\nCheck the results below:\n\n' + result);
                location.reload();
            })
            .catch(error => {
                alert('Error running scheduler: ' + error);
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
    }
}

function checkDueMessages() {
    if(confirm('Check for due messages?')) {
        // Show loading state
        const btn = event.target;
        const originalText = btn.innerHTML;
        btn.innerHTML = '🔍 Checking...';
        btn.disabled = true;
        
        fetch('check_messages.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(result => {
                // Create a new window to show results
                const newWindow = window.open('', '_blank');
                newWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Due Messages Check</title>
                        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
                        <style>
                            body { padding: 20px; background: #f8f9fa; }
                            .terminal { background: #000; color: #0f0; padding: 20px; border-radius: 10px; }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <h3 class="mb-3">📋 Due Messages Check Results</h3>
                            <div class="terminal">${result}</div>
                            <div class="mt-3">
                                <button class="btn btn-primary" onclick="window.close()">Close</button>
                                <a href="check_messages.php" class="btn btn-success">Open Full Check</a>
                            </div>
                        </div>
                    </body>
                    </html>
                `);
                newWindow.document.close();
                
                // Restore button
                btn.innerHTML = originalText;
                btn.disabled = false;
            })
            .catch(error => {
                alert('Error checking due messages: ' + error);
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
    }
}


</script>

<?php include 'includes/footer.php'; ?>