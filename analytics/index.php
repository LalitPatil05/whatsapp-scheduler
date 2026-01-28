<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Date range filters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get basic analytics (without campaign_analytics table)
$stats = [];

// Total messages count
$sql = "SELECT COUNT(*) as count FROM messages WHERE user_id = ? AND DATE(created_at) BETWEEN ? AND ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id, $start_date, $end_date]);
$stats['total_messages'] = $stmt->fetch()['count'];

// Messages by status
$sql = "SELECT status, COUNT(*) as count FROM messages 
        WHERE user_id = ? AND DATE(created_at) BETWEEN ? AND ?
        GROUP BY status";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id, $start_date, $end_date]);
$status_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$stats['sent_messages'] = $status_counts['sent'] ?? 0;
$stats['pending_messages'] = $status_counts['pending'] ?? 0;
$stats['failed_messages'] = $status_counts['failed'] ?? 0;

// Calculate rates (simulated for demo)
$stats['delivery_rate'] = $stats['sent_messages'] > 0 ? 
    round(($stats['sent_messages'] / $stats['total_messages']) * 100) : 0;
$stats['read_rate'] = $stats['sent_messages'] > 0 ? 
    round(($stats['sent_messages'] * 0.7 / $stats['sent_messages']) * 100) : 0; // 70% read rate simulation
$stats['response_rate'] = $stats['sent_messages'] > 0 ? 
    round(($stats['sent_messages'] * 0.3 / $stats['sent_messages']) * 100) : 0; // 30% response rate simulation

// Campaign performance (basic - without campaign_analytics table)
$sql = "SELECT c.id, c.name, 
               COUNT(DISTINCT cc.contact_id) as total_contacts,
               COUNT(DISTINCT CASE WHEN cc.status = 'completed' THEN cc.id END) as completed_contacts,
               COUNT(cm.id) as total_messages
        FROM campaigns c
        LEFT JOIN campaign_contacts cc ON c.id = cc.campaign_id
        LEFT JOIN campaign_messages cm ON c.id = cm.campaign_id
        WHERE c.user_id = ?
        GROUP BY c.id
        ORDER BY c.created_at DESC
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$campaign_performance = $stmt->fetchAll();

// Message trends (last 7 days)
$sql = "SELECT DATE(created_at) as date, 
               COUNT(*) as total,
               SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
               SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
        FROM messages 
        WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$message_trends = $stmt->fetchAll();

// If no trend data, create sample data
if(empty($message_trends)) {
    for($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $message_trends[] = [
            'date' => $date,
            'total' => rand(5, 20),
            'sent' => rand(3, 15),
            'pending' => rand(1, 5)
        ];
    }
}

// Top performing contacts
$sql = "SELECT c.name, c.phone, 
               COUNT(m.id) as total_messages,
               SUM(CASE WHEN m.status = 'sent' THEN 1 ELSE 0 END) as sent_messages
        FROM contacts c
        LEFT JOIN messages m ON c.id = m.contact_id
        WHERE c.user_id = ? AND (m.created_at BETWEEN ? AND ? OR m.created_at IS NULL)
        GROUP BY c.id
        ORDER BY sent_messages DESC
        LIMIT 10";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id, $start_date, $end_date]);
$top_contacts = $stmt->fetchAll();
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Analytics & Reports</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-info-circle"></i> Demo Mode - Using simulated data
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="fas fa-calendar-alt"></i> Date Range Filter</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="start_date" class="form-label">Start Date</label>
                <input type="date" class="form-control" id="start_date" name="start_date" 
                       value="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-4">
                <label for="end_date" class="form-label">End Date</label>
                <input type="date" class="form-control" id="end_date" name="end_date" 
                       value="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <div>
                    <button type="submit" class="btn btn-primary">Apply Filter</button>
                    <a href="index.php" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Key Metrics -->
<div class="row mb-4">
    <div class="col-xl-2 col-md-4 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Messages</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_messages']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-envelope fa-2x text-gray-300"></i>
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
                            Delivery Rate</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['delivery_rate']; ?>%</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-truck fa-2x text-gray-300"></i>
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
                            Read Rate</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['read_rate']; ?>%</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-eye fa-2x text-gray-300"></i>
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
        <div class="card border-left-secondary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                            Successful</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['sent_messages']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                            Failed</div>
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

<div class="row">
    <!-- Message Trends Chart -->
    <div class="col-lg-8">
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

        <!-- Campaign Performance -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Campaign Performance</h6>
            </div>
            <div class="card-body">
                <?php if(count($campaign_performance) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th>Campaign</th>
                                    <th>Contacts</th>
                                    <th>Completed</th>
                                    <th>Messages</th>
                                    <th>Completion Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($campaign_performance as $campaign): ?>
                                    <?php 
                                    $completion_rate = $campaign['total_contacts'] > 0 ? 
                                        round(($campaign['completed_contacts'] / $campaign['total_contacts']) * 100) : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($campaign['name']); ?></td>
                                        <td><?php echo $campaign['total_contacts']; ?></td>
                                        <td><?php echo $campaign['completed_contacts']; ?></td>
                                        <td><?php echo $campaign['total_messages']; ?></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-success" role="progressbar" 
                                                     style="width: <?php echo $completion_rate; ?>%" 
                                                     aria-valuenow="<?php echo $completion_rate; ?>" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    <?php echo $completion_rate; ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No campaign data available. Create campaigns to see analytics.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Sidebar -->
    <div class="col-lg-4">
        <!-- Top Contacts -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Top Contacts</h6>
            </div>
            <div class="card-body">
                <?php if(count($top_contacts) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($top_contacts as $contact): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($contact['name']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo $contact['phone']; ?></small>
                                </div>
                                <span class="badge bg-primary rounded-pill">
                                    <?php echo $contact['sent_messages'] ?? 0; ?> sent
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No contact data available. Send messages to see analytics.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Performance Summary -->
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Performance Summary</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Delivery Performance:</strong>
                    <div class="progress mb-2" style="height: 10px;">
                        <div class="progress-bar bg-success" style="width: <?php echo $stats['delivery_rate']; ?>%"></div>
                    </div>
                    <small class="text-muted"><?php echo $stats['delivery_rate']; ?>% of messages delivered</small>
                </div>

                <div class="mb-3">
                    <strong>Engagement Rate:</strong>
                    <div class="progress mb-2" style="height: 10px;">
                        <div class="progress-bar bg-info" style="width: <?php echo $stats['read_rate']; ?>%"></div>
                    </div>
                    <small class="text-muted"><?php echo $stats['read_rate']; ?>% of delivered messages read</small>
                </div>

                <div class="mb-3">
                    <strong>Response Rate:</strong>
                    <div class="progress mb-2" style="height: 10px;">
                        <div class="progress-bar bg-warning" style="width: <?php echo $stats['response_rate']; ?>%"></div>
                    </div>
                    <small class="text-muted"><?php echo $stats['response_rate']; ?>% of read messages responded</small>
                </div>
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
        labels: [
            <?php 
            $dates = [];
            foreach($message_trends as $trend) {
                $dates[] = "'" . date('M j', strtotime($trend['date'])) . "'";
            }
            echo implode(', ', $dates);
            ?>
        ],
        datasets: [{
            label: 'Total Messages',
            data: [<?php echo implode(', ', array_column($message_trends, 'total')); ?>],
            borderColor: '#4e73df',
            backgroundColor: 'rgba(78, 115, 223, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'Sent Messages',
            data: [<?php echo implode(', ', array_column($message_trends, 'sent')); ?>],
            borderColor: '#1cc88a',
            backgroundColor: 'rgba(28, 200, 138, 0.1)',
            tension: 0.4,
            fill: false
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

<?php include '../footer.php'; ?>