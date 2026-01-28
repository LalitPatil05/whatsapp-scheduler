<?php
include 'config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ AUTO UPDATE STATUS
autoUpdateMessageStatus($pdo);

// Get advanced stats for dashboard
$stats = [
    'total_contacts' => 0,
    'total_templates' => 0,
    'pending_messages' => 0,
    'sent_messages' => 0,
    'failed_messages' => 0,
    'delivery_rate' => 0,
    'response_rate' => 0
];

// Total contacts
$sql = "SELECT COUNT(*) as count FROM contacts WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$stats['total_contacts'] = $stmt->fetch()['count'];

// Total templates
$sql = "SELECT COUNT(*) as count FROM templates WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$stats['total_templates'] = $stmt->fetch()['count'];

// Message counts by status
$sql = "SELECT status, COUNT(*) as count FROM messages WHERE user_id = ? GROUP BY status";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$status_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$stats['pending_messages'] = $status_counts['pending'] ?? 0;
$stats['sent_messages'] = $status_counts['sent'] ?? 0;
$stats['failed_messages'] = $status_counts['failed'] ?? 0;

// Delivery and response rates (simulated analytics)
$total_sent = $stats['sent_messages'] + $stats['failed_messages'];
$stats['delivery_rate'] = $total_sent > 0 ? round(($stats['sent_messages'] / $total_sent) * 100) : 0;

$sql = "SELECT COUNT(*) as count FROM message_analytics WHERE user_id = ? AND response_received = 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$responses = $stmt->fetch()['count'];
$stats['response_rate'] = $stats['sent_messages'] > 0 ? round(($responses / $stats['sent_messages']) * 100) : 0;

// Recent messages (last 7 days)
$sql = "SELECT m.*, c.name as contact_name 
        FROM messages m 
        LEFT JOIN contacts c ON m.contact_id = c.id 
        WHERE m.user_id = ? AND m.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY m.created_at DESC 
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$recent_messages = $stmt->fetchAll();

// Message trends (last 7 days)
$sql = "SELECT DATE(created_at) as date, COUNT(*) as count, status 
        FROM messages 
        WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at), status 
        ORDER BY date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$message_trends = $stmt->fetchAll();

// Get due messages (next 24 hours)
$sql = "SELECT m.*, c.name as contact_name 
        FROM messages m 
        LEFT JOIN contacts c ON m.contact_id = c.id 
        WHERE m.user_id = ? AND m.status = 'pending' 
        AND m.scheduled_time BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)
        ORDER BY m.scheduled_time ASC 
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$due_messages = $stmt->fetchAll();
?>

<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Dashboard Overview</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="bulk/compose.php" class="btn btn-sm btn-outline-success">
                <i class="fas fa-users"></i> Bulk Message
            </a>
            <a href="campaigns/create.php" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-rocket"></i> New Campaign
            </a>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-xl-2 col-md-4 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Contacts</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_contacts']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-address-book fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Sent Messages</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['sent_messages']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-paper-plane fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Pending Messages</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pending_messages']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Delivery Rate</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['delivery_rate']; ?>%</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-percentage fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-4">
        <div class="card border-left-secondary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                            Response Rate</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['response_rate']; ?>%</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-reply fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 mb-4">
        <div class="card border-left-danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                            Failed Messages</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['failed_messages']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts and Quick Actions Row -->
<div class="row">
    <!-- Quick Actions -->
    <div class="col-xl-4 col-lg-5">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row no-gutters">
                    <div class="col-6 mb-3 text-center">
                        <a href="compose.php" class="btn btn-success btn-circle btn-lg">
                            <i class="fas fa-edit"></i>
                        </a>
                        <div class="mt-2 small">Compose</div>
                    </div>
                    <div class="col-6 mb-3 text-center">
                        <a href="bulk/compose.php" class="btn btn-info btn-circle btn-lg">
                            <i class="fas fa-users"></i>
                        </a>
                        <div class="mt-2 small">Bulk Message</div>
                    </div>
                    <div class="col-6 mb-3 text-center">
                        <a href="contacts.php" class="btn btn-warning btn-circle btn-lg">
                            <i class="fas fa-address-book"></i>
                        </a>
                        <div class="mt-2 small">Contacts</div>
                    </div>
                    <div class="col-6 mb-3 text-center">
                        <a href="campaigns/" class="btn btn-primary btn-circle btn-lg">
                            <i class="fas fa-rocket"></i>
                        </a>
                        <div class="mt-2 small">Campaigns</div>
                    </div>
                    <div class="col-6 mb-3 text-center">
                        <a href="templates.php" class="btn btn-secondary btn-circle btn-lg">
                            <i class="fas fa-sticky-note"></i>
                        </a>
                        <div class="mt-2 small">Templates</div>
                    </div>
                    <div class="col-6 mb-3 text-center">
                        <a href="analytics/" class="btn btn-dark btn-circle btn-lg">
                            <i class="fas fa-chart-bar"></i>
                        </a>
                        <div class="mt-2 small">Analytics</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Due Messages -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-warning">
                    <i class="fas fa-bell"></i> Due Today
                </h6>
            </div>
            <div class="card-body">
                <?php if(count($due_messages) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($due_messages as $message): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <small class="font-weight-bold"><?php echo $message['contact_name'] ?: $message['phone_number']; ?></small>
                                    <br>
                                    <small class="text-muted"><?php echo date('g:i A', strtotime($message['scheduled_time'])); ?></small>
                                </div>
                                <span class="badge bg-warning badge-pill">
                                    <i class="fas fa-clock"></i>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center mb-0">No messages due today</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Message Trends Chart -->
    <div class="col-xl-8 col-lg-7">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Message Trends (Last 7 Days)</h6>
            </div>
            <div class="card-body">
                <div class="chart-area">
                    <canvas id="messageTrendsChart" height="200"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Recent Messages</h6>
            </div>
            <div class="card-body">
                <?php if(count($recent_messages) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-borderless">
                            <thead>
                                <tr>
                                    <th>Contact</th>
                                    <th>Message</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_messages as $message): ?>
                                    <tr>
                                        <td>
                                            <small class="font-weight-bold"><?php echo $message['contact_name'] ?: 'N/A'; ?></small>
                                        </td>
                                        <td>
                                            <small class="text-truncate d-block" style="max-width: 150px;" title="<?php echo htmlspecialchars($message['message']); ?>">
                                                <?php echo htmlspecialchars(substr($message['message'], 0, 30)); ?>...
                                            </small>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo date('M j, g:i A', strtotime($message['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if($message['status'] == 'sent'): ?>
                                                <span class="badge bg-success">Sent</span>
                                            <?php elseif($message['status'] == 'pending'): ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Failed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No recent messages</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Message Trends Chart
const ctx = document.getElementById('messageTrendsChart').getContext('2d');
const messageTrendsChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['6 Days Ago', '5 Days Ago', '4 Days Ago', '3 Days Ago', '2 Days Ago', 'Yesterday', 'Today'],
        datasets: [{
            label: 'Messages Sent',
            data: [3, 5, 2, 8, 6, 4, 2], // Sample data - replace with actual data
            borderColor: '#4e73df',
            backgroundColor: 'rgba(78, 115, 223, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});
</script>

<?php include 'footer.php'; ?>