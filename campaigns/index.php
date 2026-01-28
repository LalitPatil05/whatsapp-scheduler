<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}


$user_id = $_SESSION['user_id'];

// Delete campaign
if(isset($_GET['delete'])) {
    $campaign_id = $_GET['delete'];
    
    // Check if campaign belongs to user
    $sql = "SELECT * FROM campaigns WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$campaign_id, $user_id]);
    $campaign = $stmt->fetch();
    
    if($campaign) {
        try {
            $sql = "DELETE FROM campaigns WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$campaign_id]);
            
            $success = "Campaign deleted successfully!";
        } catch(PDOException $e) {
            $error = "Error deleting campaign: " . $e->getMessage();
        }
    } else {
        $error = "Campaign not found!";
    }
}

// Update campaign status
if(isset($_GET['update_status'])) {
    $campaign_id = $_GET['campaign_id'];
    $new_status = $_GET['status'];
    
    // Check if campaign belongs to user
    $sql = "SELECT * FROM campaigns WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$campaign_id, $user_id]);
    $campaign = $stmt->fetch();
    
    if($campaign) {
        try {
            $sql = "UPDATE campaigns SET status = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$new_status, $campaign_id]);
            
            $success = "Campaign status updated to " . ucfirst($new_status) . "!";
        } catch(PDOException $e) {
            $error = "Error updating campaign: " . $e->getMessage();
        }
    } else {
        $error = "Campaign not found!";
    }
}

// Get all campaigns with stats
$sql = "SELECT c.*, 
               COUNT(DISTINCT cc.contact_id) as total_contacts,
               COUNT(DISTINCT cm.id) as total_messages,
               COUNT(DISTINCT CASE WHEN cc.status = 'completed' THEN cc.id END) as completed_contacts
        FROM campaigns c 
        LEFT JOIN campaign_contacts cc ON c.id = cc.campaign_id
        LEFT JOIN campaign_messages cm ON c.id = cm.campaign_id
        WHERE c.user_id = ? 
        GROUP BY c.id 
        ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$campaigns = $stmt->fetchAll();

// Get campaign statistics
$stats_sql = "SELECT status, COUNT(*) as count FROM campaigns WHERE user_id = ? GROUP BY status";
$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute([$user_id]);
$campaign_stats = $stats_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Message Campaigns</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Create Campaign
        </a>
    </div>
</div>

<?php if(isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if(isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Campaign Statistics -->
<div class="row mb-4">
    <div class="col-xl-2 col-md-4 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Campaigns</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($campaigns); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-rocket fa-2x text-gray-300"></i>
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
                            Active</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $campaign_stats['active'] ?? 0; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-play-circle fa-2x text-gray-300"></i>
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
                            Draft</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $campaign_stats['draft'] ?? 0; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-edit fa-2x text-gray-300"></i>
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
                            Paused</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $campaign_stats['paused'] ?? 0; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-pause-circle fa-2x text-gray-300"></i>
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
                            Completed</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $campaign_stats['completed'] ?? 0; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Campaigns List -->
<div class="card shadow">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-list"></i> All Campaigns</h5>
    </div>
    <div class="card-body">
        <?php if(count($campaigns) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>Campaign Name</th>
                            <th>Status</th>
                            <th>Contacts</th>
                            <th>Messages</th>
                            <th>Progress</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($campaigns as $campaign): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($campaign['name']); ?></strong>
                                    <?php if($campaign['description']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($campaign['description']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $status_badges = [
                                        'draft' => 'secondary',
                                        'active' => 'success', 
                                        'paused' => 'warning',
                                        'completed' => 'info'
                                    ];
                                    ?>
                                    <span class="badge bg-<?php echo $status_badges[$campaign['status']]; ?>">
                                        <?php echo ucfirst($campaign['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="font-weight-bold"><?php echo $campaign['total_contacts']; ?></span>
                                </td>
                                <td>
                                    <span class="font-weight-bold"><?php echo $campaign['total_messages']; ?></span>
                                </td>
                                <td>
                                    <?php if($campaign['total_contacts'] > 0): ?>
                                        <?php $progress = round(($campaign['completed_contacts'] / $campaign['total_contacts']) * 100); ?>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-success" role="progressbar" 
                                                 style="width: <?php echo $progress; ?>%" 
                                                 aria-valuenow="<?php echo $progress; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100">
                                                <?php echo $progress; ?>%
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">No contacts</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo date('M j, Y', strtotime($campaign['created_at'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="view.php?id=<?php echo $campaign['id']; ?>" 
                                           class="btn btn-outline-primary" title="View Campaign">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <?php if($campaign['status'] == 'draft'): ?>
                                            <a href="launch.php?id=<?php echo $campaign['id']; ?>" 
                                               class="btn btn-outline-success" title="Launch Campaign">
                                                <i class="fas fa-play"></i>
                                            </a>
                                        <?php elseif($campaign['status'] == 'active'): ?>
                                            <a href="?campaign_id=<?php echo $campaign['id']; ?>&update_status=paused" 
                                               class="btn btn-outline-warning" title="Pause Campaign">
                                                <i class="fas fa-pause"></i>
                                            </a>
                                        <?php elseif($campaign['status'] == 'paused'): ?>
                                            <a href="?campaign_id=<?php echo $campaign['id']; ?>&update_status=active" 
                                               class="btn btn-outline-success" title="Resume Campaign">
                                                <i class="fas fa-play"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="?delete=<?php echo $campaign['id']; ?>" 
                                           class="btn btn-outline-danger"
                                           onclick="return confirm('Are you sure you want to delete this campaign?')"
                                           title="Delete Campaign">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-rocket fa-4x text-muted mb-3"></i>
                <h3 class="text-muted">No Campaigns Yet</h3>
                <p class="text-muted mb-4">Create your first campaign to start automated message sequences.</p>
                <a href="create.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-plus-circle"></i> Create Your First Campaign
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../footer.php'; ?>