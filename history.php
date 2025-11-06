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


// Filter parameters
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';

// Build query with filters
$sql = "SELECT m.*, c.name as contact_name 
        FROM messages m 
        LEFT JOIN contacts c ON m.contact_id = c.id 
        WHERE m.user_id = ?";
        
$params = [$user_id];

if($status_filter) {
    $sql .= " AND m.status = ?";
    $params[] = $status_filter;
}

if($date_filter) {
    $sql .= " AND DATE(m.scheduled_time) = ?";
    $params[] = $date_filter;
}

$sql .= " ORDER BY m.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$messages = $stmt->fetchAll();

// Get stats for history
$stats_sql = "SELECT status, COUNT(*) as count FROM messages WHERE user_id = ? GROUP BY status";
$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute([$user_id]);
$status_stats = $stats_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Message History</h1>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Filter by Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Status</option>
                    <option value="sent" <?php echo ($status_filter == 'sent') ? 'selected' : ''; ?>>Sent</option>
                    <option value="pending" <?php echo ($status_filter == 'pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="failed" <?php echo ($status_filter == 'failed') ? 'selected' : ''; ?>>Failed</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="date" class="form-label">Filter by Date</label>
                <input type="date" class="form-control" id="date" name="date" value="<?php echo $date_filter; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <div>
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="history.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body text-center">
                <h4><?php echo $status_stats['sent'] ?? 0; ?></h4>
                <p>Sent Messages</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body text-center">
                <h4><?php echo $status_stats['pending'] ?? 0; ?></h4>
                <p>Pending Messages</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-danger">
            <div class="card-body text-center">
                <h4><?php echo $status_stats['failed'] ?? 0; ?></h4>
                <p>Failed Messages</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body text-center">
                <h4><?php echo count($messages); ?></h4>
                <p>Total Messages</p>
            </div>
        </div>
    </div>
</div>

<!-- Messages Table -->
<div class="card">
    <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="fas fa-history"></i> Message History</h5>
    </div>
    <div class="card-body">
        <?php if(count($messages) > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Contact</th>
                            <th>Phone Number</th>
                            <th>Message</th>
                            <th>Scheduled Time</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($messages as $message): ?>
                            <tr>
                                <td><?php echo $message['contact_name'] ?: 'N/A'; ?></td>
                                <td><?php echo $message['phone_number']; ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                            data-bs-toggle="modal" data-bs-target="#messageModal<?php echo $message['id']; ?>">
                                        View Message
                                    </button>
                                </td>
                                <td><?php echo date('M j, Y g:i A', strtotime($message['scheduled_time'])); ?></td>
                                <td>
                                    <?php if($message['status'] == 'sent'): ?>
                                        <span class="badge bg-success">Sent</span>
                                    <?php elseif($message['status'] == 'pending'): ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Failed</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($message['created_at'])); ?></td>
                            </tr>
                            
                            <!-- Message Modal -->
                            <div class="modal fade" id="messageModal<?php echo $message['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Message Details</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p><strong>To:</strong> <?php echo $message['phone_number']; ?></p>
                                            <p><strong>Scheduled:</strong> <?php echo date('M j, Y g:i A', strtotime($message['scheduled_time'])); ?></p>
                                            <p><strong>Status:</strong> 
                                                <?php if($message['status'] == 'sent'): ?>
                                                    <span class="badge bg-success">Sent</span>
                                                <?php elseif($message['status'] == 'pending'): ?>
                                                    <span class="badge bg-warning">Pending</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Failed</span>
                                                <?php endif; ?>
                                            </p>
                                            <hr>
                                            <p><strong>Message:</strong></p>
                                            <div class="bg-light p-3 rounded">
                                                <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-history fa-3x text-muted mb-3"></i>
                <p class="text-muted">No message history found.</p>
                <a href="compose.php" class="btn btn-success">Send Your First Message</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>