<?php
include 'config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Add new contact
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_contact'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    
    try {
        $sql = "INSERT INTO contacts (user_id, name, phone) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $name, $phone]);
        
        $success = "Contact added successfully!";
    } catch(PDOException $e) {
        $error = "Error adding contact: " . $e->getMessage();
    }
}

// Delete contact
if(isset($_GET['delete'])) {
    $contact_id = $_GET['delete'];
    
    // Check if contact belongs to user
    $sql = "SELECT * FROM contacts WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$contact_id, $user_id]);
    $contact = $stmt->fetch();
    
    if($contact) {
        try {
            $sql = "DELETE FROM contacts WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$contact_id]);
            
            $success = "Contact deleted successfully!";
        } catch(PDOException $e) {
            $error = "Error deleting contact: " . $e->getMessage();
        }
    } else {
        $error = "Contact not found!";
    }
}

// Get all contacts
$sql = "SELECT * FROM contacts WHERE user_id = ? ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$contacts = $stmt->fetchAll();
?>

<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Contact Management</h1>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus"></i> Add New Contact</h5>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="add_contact" value="1">
                    <div class="mb-3">
                        <label for="name" class="form-label">Contact Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number *</label>
                        <input type="text" class="form-control" id="phone" name="phone" 
                               placeholder="e.g., 919876543210" required>
                        <small class="form-text text-muted">Include country code without +</small>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save"></i> Save Contact
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-address-book"></i> My Contacts (<?php echo count($contacts); ?>)</h5>
            </div>
            <div class="card-body">
                <?php if(count($contacts) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone Number</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($contacts as $contact): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($contact['name']); ?></td>
                                        <td><?php echo $contact['phone']; ?></td>
                                        <td><?php echo date('M j, Y', strtotime($contact['created_at'])); ?></td>
                                        <td>
                                        <a href="compose.php?contact_id=<?php echo $contact['id']; ?>" 
                                        class="btn btn-sm btn-success me-1" 
                                        title="Use this contact">
                                            <i class="fas fa-play"></i> Use
                                        </a>
                                        <a href="?delete=<?php echo $contact['id']; ?>" 
                                        class="btn btn-sm btn-danger" 
                                        onclick="return confirm('Are you sure you want to delete this contact?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-address-book fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No contacts found. Add your first contact!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>