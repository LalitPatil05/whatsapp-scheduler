<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get contacts and contact groups
$contacts_sql = "SELECT * FROM contacts WHERE user_id = ? ORDER BY name";
$contacts_stmt = $pdo->prepare($contacts_sql);
$contacts_stmt->execute([$user_id]);
$contacts = $contacts_stmt->fetchAll();

$groups_sql = "SELECT * FROM contact_groups WHERE user_id = ? ORDER BY name";
$groups_stmt = $pdo->prepare($groups_sql);
$groups_stmt->execute([$user_id]);
$groups = $groups_stmt->fetchAll();

// Get templates
$templates_sql = "SELECT * FROM templates WHERE user_id = ? ORDER BY name";
$templates_stmt = $pdo->prepare($templates_sql);
$templates_stmt->execute([$user_id]);
$templates = $templates_stmt->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $message = $_POST['message'];
    $scheduled_time = $_POST['scheduled_time'];
    $selected_contacts = $_POST['contacts'] ?? [];
    $selected_groups = $_POST['groups'] ?? [];
    
    // Get all contacts from selected groups
    $group_contacts = [];
    if(!empty($selected_groups)) {
        $placeholders = str_repeat('?,', count($selected_groups) - 1) . '?';
        $group_sql = "SELECT c.* FROM contacts c 
                     INNER JOIN contact_group_relations cgr ON c.id = cgr.contact_id 
                     WHERE cgr.group_id IN ($placeholders) AND c.user_id = ?";
        $group_params = array_merge($selected_groups, [$user_id]);
        $group_stmt = $pdo->prepare($group_sql);
        $group_stmt->execute($group_params);
        $group_contacts = $group_stmt->fetchAll();
    }
    
    // Combine individual contacts and group contacts
    $all_contacts = [];
    
    // Add individual contacts
    foreach($selected_contacts as $contact_id) {
        $contact = array_filter($contacts, function($c) use ($contact_id) {
            return $c['id'] == $contact_id;
        });
        if(!empty($contact)) {
            $all_contacts[] = reset($contact);
        }
    }
    
    // Add group contacts (avoid duplicates)
    foreach($group_contacts as $group_contact) {
        $exists = array_filter($all_contacts, function($c) use ($group_contact) {
            return $c['id'] == $group_contact['id'];
        });
        if(empty($exists)) {
            $all_contacts[] = $group_contact;
        }
    }
    
    // Insert messages for all contacts
    $success_count = 0;
    $error_count = 0;
    
    try {
        $pdo->beginTransaction();
        
        foreach($all_contacts as $contact) {
            $sql = "INSERT INTO messages (user_id, contact_id, phone_number, message, scheduled_time, status, is_bulk) 
                    VALUES (?, ?, ?, ?, ?, 'pending', 1)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $contact['id'], $contact['phone'], $message, $scheduled_time]);
            $success_count++;
        }
        
        $pdo->commit();
        $success = "Bulk message scheduled successfully! {$success_count} messages will be sent.";
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        $error = "Error scheduling bulk messages: " . $e->getMessage();
    }
}
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Bulk Message Composer</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="../compose.php" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Single Message
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-users"></i> Send to Multiple Contacts</h5>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" id="bulkForm">
                    <!-- Contact Selection -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="fas fa-user-friends"></i> Select Individual Contacts</h6>
                                </div>
                                <div class="card-body" style="max-height: 200px; overflow-y: auto;">
                                    <?php if(count($contacts) > 0): ?>
                                        <?php foreach($contacts as $contact): ?>
                                            <div class="form-check">
                                                <input class="form-check-input contact-checkbox" type="checkbox" 
                                                       name="contacts[]" value="<?php echo $contact['id']; ?>" 
                                                       id="contact_<?php echo $contact['id']; ?>">
                                                <label class="form-check-label" for="contact_<?php echo $contact['id']; ?>">
                                                    <?php echo htmlspecialchars($contact['name']); ?> 
                                                    <small class="text-muted">(<?php echo $contact['phone']; ?>)</small>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted">No contacts found. <a href="../contacts.php">Add contacts first</a>.</p>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllContacts()">
                                        Select All
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllContacts()">
                                        Deselect All
                                    </button>
                                    <span class="badge bg-info float-end" id="selectedContactsCount">0 selected</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="fas fa-layer-group"></i> Select Contact Groups</h6>
                                </div>
                                <div class="card-body" style="max-height: 200px; overflow-y: auto;">
                                    <?php if(count($groups) > 0): ?>
                                        <?php foreach($groups as $group): ?>
                                            <div class="form-check">
                                                <input class="form-check-input group-checkbox" type="checkbox" 
                                                       name="groups[]" value="<?php echo $group['id']; ?>" 
                                                       id="group_<?php echo $group['id']; ?>">
                                                <label class="form-check-label" for="group_<?php echo $group['id']; ?>">
                                                    <?php echo htmlspecialchars($group['name']); ?>
                                                    <small class="text-muted">(Group)</small>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted">No groups found. <a href="../groups/">Create groups first</a>.</p>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer">
                                    <span class="badge bg-info float-end" id="selectedGroupsCount">0 selected</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Message Composition -->
                    <div class="mb-3">
                        <label for="template_id" class="form-label">Select Template (Optional)</label>
                        <select class="form-select" id="template_id" name="template_id" onchange="fillTemplate(this)">
                            <option value="">-- Select Template --</option>
                            <?php foreach($templates as $template): ?>
                                <option value="<?php echo $template['id']; ?>" data-message="<?php echo htmlspecialchars($template['message']); ?>">
                                    <?php echo htmlspecialchars($template['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="message" class="form-label">Message *</label>
                        <textarea class="form-control" id="message" name="message" rows="6" 
                                  placeholder="Type your message here..." oninput="updatePreview()" required></textarea>
                        <small class="form-text text-muted">Characters: <span id="charCount">0</span></small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="scheduled_time" class="form-label">Schedule Date & Time *</label>
                        <input type="datetime-local" class="form-control" id="scheduled_time" name="scheduled_time" 
                               min="<?php echo date('Y-m-d\TH:i'); ?>" required>
                    </div>
                    
                    <!-- Summary -->
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Summary:</strong>
                        <span id="totalRecipients">0 recipients</span> will receive this message.
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-paper-plane"></i> Schedule Bulk Message
                    </button>
                    
                    <button type="button" class="btn btn-warning btn-lg ms-2" onclick="sendBulkNow()">
                        <i class="fab fa-whatsapp"></i> Send Now via WhatsApp
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-eye"></i> Message Preview</h5>
            </div>
            <div class="card-body">
                <div class="bg-light p-3 rounded" style="min-height: 200px;">
                    <div id="messagePreview" class="text-muted">
                        Your message will appear here...
                    </div>
                </div>
                
                <div class="mt-4">
                    <h6>Bulk Messaging Tips:</h6>
                    <ul class="small text-muted">
                        <li>Select individual contacts or entire groups</li>
                        <li>Use templates for consistent messaging</li>
                        <li>Schedule during business hours for better response</li>
                        <li>Test with small groups first</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Update selected counts
function updateSelectionCounts() {
    const selectedContacts = document.querySelectorAll('.contact-checkbox:checked').length;
    const selectedGroups = document.querySelectorAll('.group-checkbox:checked').length;
    
    document.getElementById('selectedContactsCount').textContent = selectedContacts + ' selected';
    document.getElementById('selectedGroupsCount').textContent = selectedGroups + ' selected';
    
    // Calculate total recipients (this is approximate for groups)
    const totalRecipients = selectedContacts + (selectedGroups * 5); // Assuming 5 contacts per group avg
    document.getElementById('totalRecipients').textContent = totalRecipients + ' recipients';
}

// Select all contacts
function selectAllContacts() {
    document.querySelectorAll('.contact-checkbox').forEach(checkbox => {
        checkbox.checked = true;
    });
    updateSelectionCounts();
}

// Deselect all contacts
function deselectAllContacts() {
    document.querySelectorAll('.contact-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    updateSelectionCounts();
}

// Real-time message preview
function updatePreview() {
    const message = document.getElementById('message')?.value || '';
    document.getElementById('messagePreview').innerHTML = message.replace(/\n/g, '<br>');
    document.getElementById('charCount').textContent = message.length;
}

// Auto-fill message when template is selected
function fillTemplate(selectElement) {
    const messageInput = document.getElementById('message');
    if (messageInput && selectElement.value) {
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        messageInput.value = selectedOption.getAttribute('data-message');
        updatePreview();
    }
}

// Send bulk messages now via WhatsApp
function sendBulkNow() {
    const message = document.getElementById('message').value;
    const selectedContacts = Array.from(document.querySelectorAll('.contact-checkbox:checked'))
        .map(cb => cb.value);
    
    if(!message) {
        alert('Please enter a message first!');
        return;
    }
    
    if(selectedContacts.length === 0) {
        alert('Please select at least one contact!');
        return;
    }
    
    // For demo, open WhatsApp for first contact
    const firstContact = selectedContacts[0];
    // In real implementation, you'd get contact phone and open WhatsApp
    alert('Bulk WhatsApp sending would open for ' + selectedContacts.length + ' contacts. This is a demo feature.');
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.contact-checkbox, .group-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectionCounts);
    });
    
    updateSelectionCounts();
    updatePreview();
});

// Set minimum datetime to current time
document.getElementById('scheduled_time').min = new Date().toISOString().slice(0, 16);
</script>

<?php include '../footer.php'; ?>