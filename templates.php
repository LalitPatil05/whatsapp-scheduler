<?php
include 'config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Add new template
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_template'])) {
    $name = $_POST['name'];
    $message = $_POST['message'];
    
    try {
        $sql = "INSERT INTO templates (user_id, name, message) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $name, $message]);
        
        $success = "Template added successfully!";
    } catch(PDOException $e) {
        $error = "Error adding template: " . $e->getMessage();
    }
}

// Delete template
if(isset($_GET['delete'])) {
    $template_id = $_GET['delete'];
    
    // Check if template belongs to user
    $sql = "SELECT * FROM templates WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$template_id, $user_id]);
    $template = $stmt->fetch();
    
    if($template) {
        try {
            $sql = "DELETE FROM templates WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$template_id]);
            
            $success = "Template deleted successfully!";
        } catch(PDOException $e) {
            $error = "Error deleting template: " . $e->getMessage();
        }
    } else {
        $error = "Template not found!";
    }
}

// Get all templates
$sql = "SELECT * FROM templates WHERE user_id = ? ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$templates = $stmt->fetchAll();
?>

<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Message Templates</h1>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-plus"></i> Create New Template</h5>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="add_template" value="1">
                    <div class="mb-3">
                        <label for="name" class="form-label">Template Name *</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               placeholder="e.g., Birthday Wish, Meeting Reminder" required>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">Message Template *</label>
                        <textarea class="form-control" id="message" name="message" rows="6" 
                                  placeholder="Type your template message here..." required></textarea>
                        <small class="form-text text-muted">You can use variables like {name}, {date} etc.</small>
                    </div>
                    <button type="submit" class="btn btn-info w-100">
                        <i class="fas fa-save"></i> Save Template
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-sticky-note"></i> My Templates (<?php echo count($templates); ?>)</h5>
            </div>
            <div class="card-body">
                <?php if(count($templates) > 0): ?>
                    <div class="row">
                        <?php foreach($templates as $template): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card h-100">
                                    <div class="card-header bg-light">
                                        <div class="d-flex justify-content-between align-items-center">
                                        <strong><?php echo htmlspecialchars($template['name']); ?></strong>
                                        <div>
                                            <a href="compose.php?template_id=<?php echo $template['id']; ?>" 
                                            class="btn btn-sm btn-success me-1" 
                                            title="Use this template">
                                                <i class="fas fa-play"></i> Use
                                            </a>
                                            <a href="?delete=<?php echo $template['id']; ?>" 
                                            class="btn btn-sm btn-danger" 
                                            onclick="return confirm('Are you sure you want to delete this template?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                    </div>
                                    <div class="card-body">
                                        <p class="card-text"><?php echo nl2br(htmlspecialchars($template['message'])); ?></p>
                                    </div>
                                    <div class="card-footer text-muted small">
                                        Created: <?php echo date('M j, Y', strtotime($template['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-sticky-note fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No templates found. Create your first template!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>