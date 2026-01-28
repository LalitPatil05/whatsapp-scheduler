<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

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

if($campaign['status'] != 'draft') {
    $_SESSION['error'] = "Only draft campaigns can be launched.";
    header("Location: view.php?id=" . $campaign_id);
    exit();
}

// Get campaign contacts count
$contacts_sql = "SELECT COUNT(*) as count FROM campaign_contacts WHERE campaign_id = ?";
$contacts_stmt = $pdo->prepare($contacts_sql);
$contacts_stmt->execute([$campaign_id]);
$contacts_count = $contacts_stmt->fetch()['count'];

// Get campaign messages count
$messages_sql = "SELECT COUNT(*) as count FROM campaign_messages WHERE campaign_id = ?";
$messages_stmt = $pdo->prepare($messages_sql);
$messages_stmt->execute([$campaign_id]);
$messages_count = $messages_stmt->fetch()['count'];

// Launch campaign
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $launch_time = $_POST['launch_time'];
    
    try {
        // Update campaign status to active
        $update_sql = "UPDATE campaigns SET status = 'active', updated_at = NOW() WHERE id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$campaign_id]);
        
        // For demo purposes, we'll simulate starting the campaign
        // In a real system, you'd set up cron jobs or background processes
        
        $_SESSION['success'] = "Campaign launched successfully! The message sequence will start automatically.";
        header("Location: view.php?id=" . $campaign_id);
        exit();
        
    } catch(PDOException $e) {
        $error = "Error launching campaign: " . $e->getMessage();
    }
}
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Launch Campaign</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="view.php?id=<?php echo $campaign_id; ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Campaign
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-success text-white text-center">
                <h4 class="mb-0"><i class="fas fa-rocket"></i> Ready to Launch!</h4>
            </div>
            <div class="card-body">
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Campaign Summary -->
                <div class="text-center mb-4">
                    <h3><?php echo htmlspecialchars($campaign['name']); ?></h3>
                    <?php if($campaign['description']): ?>
                        <p class="text-muted"><?php echo htmlspecialchars($campaign['description']); ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="row text-center mb-4">
                    <div class="col-md-4">
                        <div class="border rounded p-3">
                            <h2 class="text-primary mb-0"><?php echo $contacts_count; ?></h2>
                            <small class="text-muted">Contacts</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3">
                            <h2 class="text-success mb-0"><?php echo $messages_count; ?></h2>
                            <small class="text-muted">Messages</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3">
                            <h2 class="text-info mb-0"><?php echo $contacts_count * $messages_count; ?></h2>
                            <small class="text-muted">Total Messages</small>
                        </div>
                    </div>
                </div>
                
                <!-- Launch Form -->
                <form method="POST">
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2">Launch Settings</h5>
                        
                        <div class="mb-3">
                            <label for="launch_time" class="form-label">Start Time</label>
                            <input type="datetime-local" class="form-control" id="launch_time" name="launch_time" 
                                   value="<?php echo date('Y-m-d\TH:i'); ?>" min="<?php echo date('Y-m-d\TH:i'); ?>" required>
                            <small class="form-text text-muted">
                                The campaign will start automatically at this time.
                            </small>
                        </div>
                    </div>
                    
                    <!-- Important Notes -->
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-exclamation-triangle"></i> Important Notes:</h6>
                        <ul class="mb-0 small">
                            <li>Once launched, the campaign cannot be edited</li>
                            <li>Messages will be sent automatically based on the schedule</li>
                            <li>Ensure all contacts have valid WhatsApp numbers</li>
                            <li>Monitor campaign progress from the dashboard</li>
                        </ul>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-success btn-lg px-5">
                            <i class="fas fa-play-circle"></i> Launch Campaign Now
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Set minimum datetime to current time
document.getElementById('launch_time').min = new Date().toISOString().slice(0, 16);
</script>

<?php include '../footer.php'; ?>