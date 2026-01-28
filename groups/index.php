<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Create new group
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_group'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    
    try {
        $sql = "INSERT INTO contact_groups (user_id, name, description) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $name, $description]);
        
        $success = "Group created successfully!";
    } catch(PDOException $e) {
        $error = "Error creating group: " . $e->getMessage();
    }
}

// Delete group
if(isset($_GET['delete'])) {
    $group_id = $_GET['delete'];
    
    // Check if group belongs to user
    $sql = "SELECT * FROM contact_groups WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id, $user_id]);
    $group = $stmt->fetch();
    
    if($group) {
        try {
            $sql = "DELETE FROM contact_groups WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$group_id]);
            
            $success = "Group deleted successfully!";
        } catch(PDOException $e) {
            $error = "Error deleting group: " . $e->getMessage();
        }
    } else {
        $error = "Group not found!";
    }
}

// Get all groups with contact counts
$sql = "SELECT g.*, COUNT(cgr.contact_id) as contact_count 
        FROM contact_groups g 
        LEFT JOIN contact_group_relations cgr ON g.id = cgr.group_id 
        WHERE g.user_id = ? 
        GROUP BY g.id 
        ORDER BY g.name";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$groups = $stmt->fetchAll();

// Get total contacts count
$contacts_sql = "SELECT COUNT(*) as count FROM contacts WHERE user_id = ?";
$contacts_stmt = $pdo->prepare($contacts_sql);
$contacts_stmt->execute([$user_id]);
$total_contacts = $contacts_stmt->fetch()['count'];
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Contact Groups</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="../contacts.php" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-address-book"></i> Manage Contacts
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Create New Group</h5>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="add_group" value="1">
                    <div class="mb-3">
                        <label for="name" class="form-label">Group Name *</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               placeholder="e.g., VIP Customers, Family, Colleagues" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" 
                                  placeholder="Optional group description..." rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save"></i> Create Group
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-chart-pie"></i> Groups Overview</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-primary"><?php echo count($groups); ?></h4>
                        <small class="text-muted">Total Groups</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success"><?php echo $total_contacts; ?></h4>
                        <small class="text-muted">Total Contacts</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-layer-group"></i> My Groups (<?php echo count($groups); ?>)</h5>
            </div>
            <div class="card-body">
                <?php if(count($groups) > 0): ?>
                    <div class="row">
                        <?php foreach($groups as $group): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card group-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0"><?php echo htmlspecialchars($group['name']); ?></h6>
                                            <span class="badge bg-primary"><?php echo $group['contact_count']; ?> contacts</span>
                                        </div>
                                        
                                        <?php if($group['description']): ?>
                                            <p class="card-text small text-muted"><?php echo htmlspecialchars($group['description']); ?></p>
                                        <?php endif; ?>
                                        
                                        <div class="mt-3">
                                            <small class="text-muted">
                                                Created: <?php echo date('M j, Y', strtotime($group['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <div class="btn-group w-100" role="group">
                                            <a href="manage.php?group_id=<?php echo $group['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-users"></i> Manage
                                            </a>
                                            <a href="../bulk/compose.php?group_id=<?php echo $group['id']; ?>" 
                                               class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-paper-plane"></i> Message
                                            </a>
                                            <a href="?delete=<?php echo $group['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Are you sure you want to delete this group?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-layer-group fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Groups Created Yet</h5>
                        <p class="text-muted">Create your first group to organize contacts and send bulk messages.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.group-card {
    transition: transform 0.2s;
    border: 1px solid #e3f2fd;
}
.group-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
</style>

<?php include '../footer.php'; ?>