<?php
include 'config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ AUTO UPDATE STATUS - Add this line
autoUpdateMessageStatus($pdo);

// Get stats for dashboard
$stats = [
    'total_contacts' => 0,
    'total_templates' => 0,
    'pending_messages' => 0,
    'sent_messages' => 0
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

// Pending messages
$sql = "SELECT COUNT(*) as count FROM messages WHERE user_id = ? AND status = 'pending' AND scheduled_time > NOW()";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$stats['pending_messages'] = $stmt->fetch()['count'];

// Sent messages
$sql = "SELECT COUNT(*) as count FROM messages WHERE user_id = ? AND status = 'sent'";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$stats['sent_messages'] = $stmt->fetch()['count'];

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
    <h1 class="h2">Dashboard</h1>
</div>

<!-- Stats Cards -->
<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $stats['total_contacts']; ?></h4>
                        <p>Total Contacts</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-address-book fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-success">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $stats['total_templates']; ?></h4>
                        <p>Message Templates</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-sticky-note fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $stats['pending_messages']; ?></h4>
                        <p>Pending Messages</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-info">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $stats['sent_messages']; ?></h4>
                        <p>Sent Messages</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-check-circle fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Due Messages Section -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bell"></i> Due Messages (Next 24 Hours)
                </h5>
            </div>
            <div class="card-body">
                <?php if(count($due_messages) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Contact</th>
                                    <th>Phone</th>
                                    <th>Message</th>
                                    <th>Scheduled Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($due_messages as $message): ?>
                                    <tr>
                                        <td><?php echo $message['contact_name'] ?: 'N/A'; ?></td>
                                        <td><?php echo $message['phone_number']; ?></td>
                                        <td class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($message['message']); ?>">
                                            <?php echo htmlspecialchars(substr($message['message'], 0, 50)); ?>...
                                        </td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($message['scheduled_time'])); ?></td>
                                        <td>
                                            <span class="badge bg-warning">Pending</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No messages due in next 24 hours</p>
                        <a href="compose.php" class="btn btn-success">Schedule Your First Message</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center mb-3">
                        <a href="compose.php" class="btn btn-success btn-lg w-100">
                            <i class="fas fa-edit fa-2x mb-2"></i><br>
                            Compose Message
                        </a>
                    </div>
                    <div class="col-md-3 text-center mb-3">
                        <a href="contacts.php" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-address-book fa-2x mb-2"></i><br>
                            Manage Contacts
                        </a>
                    </div>
                    <div class="col-md-3 text-center mb-3">
                        <a href="templates.php" class="btn btn-info btn-lg w-100">
                            <i class="fas fa-sticky-note fa-2x mb-2"></i><br>
                            Templates
                        </a>
                    </div>
                    <div class="col-md-3 text-center mb-3">
                        <a href="schedule.php" class="btn btn-warning btn-lg w-100">
                            <i class="fas fa-clock fa-2x mb-2"></i><br>
                            View Scheduled
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>