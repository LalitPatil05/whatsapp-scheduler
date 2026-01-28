<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

<a href="?delete=<?php echo $campaign['id']; ?>" 
   class="btn btn-outline-danger"
   onclick="return confirm('Are you sure you want to delete this campaign?')">
    <i class="fas fa-trash"></i>
</a>

$user_id = $_SESSION['user_id'];
$campaign_id = $_GET['id'] ?? '';

if(!$campaign_id) {
    header("Location: index.php");
    exit();
}

// Get campaign details
$campaign_sql = "SELECT * FROM campaigns WHERE id = ? AND user_id = ?";
$campaign_stmt = $pdo->prepare($campaign_sql);
$campaign_stmt->execute([$campaign_id, $user_id]);
$campaign = $campaign_stmt->fetch();

if(!$campaign) {
    header("Location: index.php");
    exit();
}

// Get campaign messages
$messages_sql = "SELECT * FROM campaign_messages WHERE campaign_id = ? ORDER BY message_order";
$messages_stmt = $pdo->prepare($messages_sql);
$messages_stmt->execute([$campaign_id]);
$campaign_messages = $messages_stmt->fetchAll();

// Get campaign contacts with status
$contacts_sql = "SELECT c.*, cc.status, cc.started_at, cc.completed_at 
                FROM contacts c 
                INNER JOIN campaign_contacts cc ON c.id = cc.contact_id 
                WHERE cc.campaign_id = ? 
                ORDER BY c.name";
$contacts_stmt = $pdo->prepare($contacts_sql);
$contacts_stmt->execute([$campaign_id]);
$campaign_contacts = $contacts_stmt->fetchAll();

// Calculate campaign statistics
$total_contacts = count($campaign_contacts);
$completed_contacts = array_filter($campaign_contacts, function($c) {
    return $c['status'] == 'completed';
});
$in_progress_contacts = array_filter($campaign_contacts, function($c) {
    return $c['status'] == 'in_progress';
});
$pending_contacts = array_filter($campaign_contacts, function($c) {
    return $c['status'] == 'pending';
});

$completion_rate = $total_contacts > 0 ? round((count($completed_contacts) / $total_contacts) * 100) : 0;
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Campaign: <?php echo htmlspecialchars($campaign['name']); ?></h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="index.php" class="btn btn-sm btn-outline-secondary me-2">
            <i class="fas fa-arrow-left"></i> Back to Campaigns
        </a>
        <?php if($campaign['status'] == 'draft'): ?>
            <a href="launch.php?id=<?php echo $campaign['id']; ?>" class="btn btn-sm btn-success">
                <i class="fas fa-play"></i> Launch Campaign
            </a>
        <?php elseif($campaign['status'] == 'active'): ?>
            <a href="index.php?campaign_id=<?php echo $campaign['id']; ?>&update_status=paused" 
               class="btn btn-sm btn-warning">
                <i class="fas fa-pause"></i> Pause Campaign
            </a>
        <?php elseif($campaign['status'] == 'paused'): ?>
            <a href="index.php?campaign_id=<?php echo $campaign['id']; ?>&update_status=active" 
               class="btn btn-sm btn-success">
                <i class="fas fa-play"></i> Resume Campaign
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>

<!-- Campaign Overview -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Status</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800 text-capitalize">
                            <?php echo $campaign['status']; ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-rocket fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Total Contacts</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_contacts; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Completion Rate</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $completion_rate; ?>%</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-percentage fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Total Messages</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($campaign_messages); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-envelope fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Message Sequence -->
    <div class="col-lg-6">
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-list-ol"></i> Message Sequence</h5>
            </div>
            <div class="card-body">
                <?php if(count($campaign_messages) > 0): ?>
                    <div class="timeline">
                        <?php foreach($campaign_messages as $index => $message): ?>
                            <div class="timeline-item mb-4">
                                <div class="timeline-marker bg-<?php echo $index == 0 ? 'success' : 'primary'; ?>"></div>
                                <div class="timeline-content">
                                    <div class="card">
                                        <div class="card-header bg-light">
                                            <strong>Message #<?php echo $message['message_order']; ?></strong>
                                            <span class="badge bg-<?php echo $index == 0 ? 'success' : 'primary'; ?> float-end">
                                                <?php echo $message['scheduled_delay']; ?> hours
                                            </span>
                                        </div>
                                        <div class="card-body">
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                            <small class="text-muted">
                                                <?php if($index == 0): ?>
                                                    Sent immediately when campaign starts
                                                <?php else: ?>
                                                    Sent <?php echo $message['scheduled_delay']; ?> hours after previous message
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No messages in this campaign.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Campaign Contacts -->
    <div class="col-lg-6">
        <div class="card shadow mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-users"></i> Campaign Contacts
                    <span class="badge bg-light text-dark"><?php echo $total_contacts; ?></span>
                </h5>
            </div>
            <div class="card-body">
                <!-- Progress Bars -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Campaign Progress</span>
                        <span class="text-muted"><?php echo $completion_rate; ?>%</span>
                    </div>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: <?php echo $completion_rate; ?>%" 
                             aria-valuenow="<?php echo $completion_rate; ?>" 
                             aria-valuemin="0" aria-valuemax="100">
                            <?php echo $completion_rate; ?>%
                        </div>
                    </div>
                </div>

                <!-- Status Breakdown -->
                <div class="row text-center mb-4">
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <h4 class="text-success mb-0"><?php echo count($completed_contacts); ?></h4>
                            <small class="text-muted">Completed</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <h4 class="text-warning mb-0"><?php echo count($in_progress_contacts); ?></h4>
                            <small class="text-muted">In Progress</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <h4 class="text-secondary mb-0"><?php echo count($pending_contacts); ?></h4>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                </div>

                <!-- Contacts List -->
                <?php if($total_contacts > 0): ?>
                    <div class="table-responsive" style="max-height: 300px;">
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($campaign_contacts as $contact): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($contact['name']); ?></td>
                                        <td><?php echo $contact['phone']; ?></td>
                                        <td>
                                            <?php 
                                            $status_badges = [
                                                'pending' => 'secondary',
                                                'in_progress' => 'warning',
                                                'completed' => 'success',
                                                'failed' => 'danger'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $status_badges[$contact['status']]; ?>">
                                                <?php echo str_replace('_', ' ', ucfirst($contact['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php if($contact['started_at']): ?>
                                                    Started: <?php echo date('M j, g:i A', strtotime($contact['started_at'])); ?>
                                                <?php else: ?>
                                                    Not started
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No contacts in this campaign.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Campaign Actions -->
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-cogs"></i> Campaign Actions</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <a href="../bulk/compose.php?campaign_id=<?php echo $campaign_id; ?>" 
                           class="btn btn-outline-primary w-100 mb-2">
                            <i class="fas fa-paper-plane"></i> Send Test
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="index.php?delete=<?php echo $campaign_id; ?>" 
                           class="btn btn-outline-danger w-100 mb-2"
                           onclick="return confirm('Are you sure you want to delete this campaign?')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}
.timeline-item {
    position: relative;
}
.timeline-marker {
    position: absolute;
    left: -30px;
    top: 15px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid #fff;
    box-shadow: 0 0 0 3px;
}
.timeline-content {
    margin-left: 0;
}
</style>

<?php include '../footer.php'; ?>