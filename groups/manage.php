<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$group_id = $_GET['group_id'] ?? '';

if(!$group_id) {
    header("Location: index.php");
    exit();
}

// Get group details
$group_sql = "SELECT * FROM contact_groups WHERE id = ? AND user_id = ?";
$group_stmt = $pdo->prepare($group_sql);
$group_stmt->execute([$group_id, $user_id]);
$group = $group_stmt->fetch();

if(!$group) {
    header("Location: index.php");
    exit();
}

// Add contacts to group
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_contacts'])) {
    $selected_contacts = $_POST['contacts'] ?? [];
    $added_count = 0;
    
    try {
        $pdo->beginTransaction();
        
        foreach($selected_contacts as $contact_id) {
            // Check if contact belongs to user
            $contact_sql = "SELECT * FROM contacts WHERE id = ? AND user_id = ?";
            $contact_stmt = $pdo->prepare($contact_sql);
            $contact_stmt->execute([$contact_id, $user_id]);
            $contact = $contact_stmt->fetch();
            
            if($contact) {
                // Check if already in group
                $check_sql = "SELECT * FROM contact_group_relations WHERE contact_id = ? AND group_id = ?";
                $check_stmt = $pdo->prepare($check_sql);
                $check_stmt->execute([$contact_id, $group_id]);
                
                if(!$check_stmt->fetch()) {
                    // Add to group
                    $insert_sql = "INSERT INTO contact_group_relations (contact_id, group_id) VALUES (?, ?)";
                    $insert_stmt = $pdo->prepare($insert_sql);
                    $insert_stmt->execute([$contact_id, $group_id]);
                    $added_count++;
                }
            }
        }
        
        $pdo->commit();
        $success = "{$added_count} contacts added to group successfully!";
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        $error = "Error adding contacts to group: " . $e->getMessage();
    }
}

// Remove contact from group
if(isset($_GET['remove_contact'])) {
    $contact_id = $_GET['remove_contact'];
    
    try {
        $sql = "DELETE FROM contact_group_relations WHERE contact_id = ? AND group_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$contact_id, $group_id]);
        
        $success = "Contact removed from group successfully!";
    } catch(PDOException $e) {
        $error = "Error removing contact from group: " . $e->getMessage();
    }
}

// Get all contacts (for adding to group)
$contacts_sql = "SELECT * FROM contacts WHERE user_id = ? ORDER BY name";
$contacts_stmt = $pdo->prepare($contacts_sql);
$contacts_stmt->execute([$user_id]);
$all_contacts = $contacts_stmt->fetchAll();

// Get contacts in this group
$group_contacts_sql = "SELECT c.* FROM contacts c 
                      INNER JOIN contact_group_relations cgr ON c.id = cgr.contact_id 
                      WHERE cgr.group_id = ? AND c.user_id = ?
                      ORDER BY c.name";
$group_contacts_stmt = $pdo->prepare($group_contacts_sql);
$group_contacts_stmt->execute([$group_id, $user_id]);
$group_contacts = $group_contacts_stmt->fetchAll();
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">
        Manage Group: <?php echo htmlspecialchars($group['name']); ?>
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="index.php" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Groups
        </a>
    </div>
</div>

<div class="row">
    <!-- Add Contacts to Group -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-user-plus"></i> Add Contacts to Group</h5>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if(count($all_contacts) > 0): ?>
                    <form method="POST">
                        <input type="hidden" name="add_contacts" value="1">
                        <div class="mb-3">
                            <label class="form-label">Select Contacts to Add:</label>
                            <div style="max-height: 300px; overflow-y: auto;" class="border rounded p-2">
                                <?php foreach($all_contacts as $contact): ?>
                                    <?php 
                                    // Check if contact is already in group
                                    $in_group = false;
                                    foreach($group_contacts as $group_contact) {
                                        if($group_contact['id'] == $contact['id']) {
                                            $in_group = true;
                                            break;
                                        }
                                    }
                                    ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" 
                                               name="contacts[]" value="<?php echo $contact['id']; ?>" 
                                               id="contact_<?php echo $contact['id']; ?>"
                                               <?php echo $in_group ? 'disabled' : ''; ?>>
                                        <label class="form-check-label <?php echo $in_group ? 'text-muted' : ''; ?>" 
                                               for="contact_<?php echo $contact['id']; ?>">
                                            <?php echo htmlspecialchars($contact['name']); ?>
                                            <small class="text-muted">(<?php echo $contact['phone']; ?>)</small>
                                            <?php if($in_group): ?>
                                                <span class="badge bg-success ms-1">Already in group</span>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-plus"></i> Add Selected Contacts
                        </button>
                    </form>
                <?php else: ?>
                    <div class="text-center py-3">
                        <i class="fas fa-address-book fa-2x text-muted mb-2"></i>
                        <p class="text-muted">No contacts found.</p>
                        <a href="../contacts.php" class="btn btn-sm btn-primary">Add Contacts First</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Group Members -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-users"></i> Group Members 
                    <span class="badge bg-light text-dark"><?php echo count($group_contacts); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if(count($group_contacts) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($group_contacts as $contact): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($contact['name']); ?></td>
                                        <td><?php echo $contact['phone']; ?></td>
                                        <td>
                                            <a href="?group_id=<?php echo $group_id; ?>&remove_contact=<?php echo $contact['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Remove <?php echo htmlspecialchars($contact['name']); ?> from group?')">
                                                <i class="fas fa-times"></i> Remove
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-user-friends fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Contacts in Group</h5>
                        <p class="text-muted">Add contacts to this group using the form on the left.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Group Actions -->
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <a href="../bulk/compose.php?group_id=<?php echo $group_id; ?>" 
                           class="btn btn-success w-100 mb-2">
                            <i class="fas fa-paper-plane"></i> Message Group
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="index.php" class="btn btn-outline-primary w-100 mb-2">
                            <i class="fas fa-layer-group"></i> All Groups
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>