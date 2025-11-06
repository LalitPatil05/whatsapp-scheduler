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

// Delete scheduled message
if(isset($_GET['delete'])) {
    $message_id = $_GET['delete'];
    
    // Check if message belongs to user
    $sql = "SELECT * FROM messages WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$message_id, $user_id]);
    $message = $stmt->fetch();
    
    if($message) {
        try {
            $sql = "DELETE FROM messages WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$message_id]);
            
            $success = "Scheduled message deleted successfully!";
        } catch(PDOException $e) {
            $error = "Error deleting message: " . $e->getMessage();
        }
    } else {
        $error = "Message not found!";
    }
}

// Get scheduled messages (pending and future)
$sql = "SELECT m.*, c.name as contact_name 
        FROM messages m 
        LEFT JOIN contacts c ON m.contact_id = c.id 
        WHERE m.user_id = ? AND m.status = 'pending' AND m.scheduled_time > NOW()
        ORDER BY m.scheduled_time ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$scheduled_messages = $stmt->fetchAll();
?>

<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Scheduled Messages</h1>
</div>

<div class="card">
    <div class="card-header bg-warning text-white">
        <h5 class="mb-0"><i class="fas fa-clock"></i> Upcoming Messages</h5>
    </div>
    <div class="card-body">
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if(count($scheduled_messages) > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Contact</th>
                            <th>Phone Number</th>
                            <th>Message</th>
                            <th>Scheduled Time</th>
                            <th>Time Left</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($scheduled_messages as $message): ?>
                            <tr>
                                <td><?php echo $message['contact_name'] ?: 'N/A'; ?></td>
                                <td><?php echo $message['phone_number']; ?></td>
                                <td class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($message['message']); ?>">
                                    <?php echo htmlspecialchars(substr($message['message'], 0, 50)); ?>...
                                </td>
                                <td><?php echo date('M j, Y g:i A', strtotime($message['scheduled_time'])); ?></td>
                                <<td>
                                <?php
                                // Set timezone to Indian time
                                $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
                                $scheduled = new DateTime($message['scheduled_time'], new DateTimeZone('Asia/Kolkata'));
                                $interval = $now->diff($scheduled);
                                
                                if($scheduled > $now) {
                                    $totalMinutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;
                                    
                                    if($interval->days > 0) {
                                        echo $interval->days . ' days, ' . $interval->h . ' hours';
                                    } else if($interval->h > 0) {
                                        echo $interval->h . ' hours, ' . $interval->i . ' minutes';
                                    } else if($interval->i > 0) {
                                        echo $interval->i . ' minutes';
                                    } else {
                                        echo 'Less than 1 minute';
                                    }
                                } else {
                                    echo '<span class="text-danger">Overdue</span>';
                                }
                                ?>
                            </td>
                                <td>
                                    <a href="?delete=<?php echo $message['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this scheduled message?')">
                                        <i class="fas fa-trash"></i> Cancel
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                <p class="text-muted">No scheduled messages found.</p>
                <a href="compose.php" class="btn btn-success">Schedule Your First Message</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Statistics -->
<div class="row mt-4">
    <div class="col-md-4">
        <div class="card text-white bg-primary">
            <div class="card-body text-center">
                <h4><?php echo count($scheduled_messages); ?></h4>
                <p>Total Scheduled</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-info">
            <div class="card-body text-center">
                <h4>
                    <?php
                    $today_count = 0;
                    foreach($scheduled_messages as $msg) {
                        if(date('Y-m-d') == date('Y-m-d', strtotime($msg['scheduled_time']))) {
                            $today_count++;
                        }
                    }
                    echo $today_count;
                    ?>
                </h4>
                <p>Due Today</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-success">
            <div class="card-body text-center">
                <h4>
                    <?php
                    $tomorrow_count = 0;
                    $tomorrow = date('Y-m-d', strtotime('+1 day'));
                    foreach($scheduled_messages as $msg) {
                        if($tomorrow == date('Y-m-d', strtotime($msg['scheduled_time']))) {
                            $tomorrow_count++;
                        }
                    }
                    echo $tomorrow_count;
                    ?>
                </h4>
                <p>Due Tomorrow</p>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>