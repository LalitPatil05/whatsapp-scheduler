<?php
include '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}


$user_id = $_SESSION['user_id'];

// Get contacts and groups for selection
$contacts_sql = "SELECT * FROM contacts WHERE user_id = ? ORDER BY name";
$contacts_stmt = $pdo->prepare($contacts_sql);
$contacts_stmt->execute([$user_id]);
$contacts = $contacts_stmt->fetchAll();

$groups_sql = "SELECT * FROM contact_groups WHERE user_id = ? ORDER BY name";
$groups_stmt = $pdo->prepare($groups_sql);
$groups_stmt->execute([$user_id]);
$groups = $groups_stmt->fetchAll();

$templates_sql = "SELECT * FROM templates WHERE user_id = ? ORDER BY name";
$templates_stmt = $pdo->prepare($templates_sql);
$templates_stmt->execute([$user_id]);
$templates = $templates_stmt->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $selected_contacts = $_POST['contacts'] ?? [];
    $selected_groups = $_POST['groups'] ?? [];
    $messages = $_POST['messages'] ?? [];
    
    try {
        $pdo->beginTransaction();
        
        // Create campaign
        $campaign_sql = "INSERT INTO campaigns (user_id, name, description, status) VALUES (?, ?, ?, 'draft')";
        $campaign_stmt = $pdo->prepare($campaign_sql);
        $campaign_stmt->execute([$user_id, $name, $description]);
        $campaign_id = $pdo->lastInsertId();
        
        // Add campaign messages
        $message_order = 1;
        foreach($messages as $message_data) {
            if(!empty($message_data['content'])) {
                $message_sql = "INSERT INTO campaign_messages (campaign_id, message, scheduled_delay, message_order) 
                               VALUES (?, ?, ?, ?)";
                $message_stmt = $pdo->prepare($message_sql);
                $message_stmt->execute([
                    $campaign_id, 
                    $message_data['content'], 
                    $message_data['delay'], 
                    $message_order
                ]);
                $message_order++;
            }
        }
        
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
        
        // Add contacts to campaign
        foreach($all_contacts as $contact) {
            $contact_sql = "INSERT INTO campaign_contacts (campaign_id, contact_id) VALUES (?, ?)";
            $contact_stmt = $pdo->prepare($contact_sql);
            $contact_stmt->execute([$campaign_id, $contact['id']]);
        }
        
        // Update campaign stats
        $update_sql = "UPDATE campaigns SET total_contacts = ?, total_messages = ? WHERE id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([count($all_contacts), ($message_order - 1), $campaign_id]);
        
        $pdo->commit();
        
        $_SESSION['success'] = "Campaign created successfully! You can now launch it from the campaigns list.";
        header("Location: view.php?id=" . $campaign_id);
        exit();
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        $error = "Error creating campaign: " . $e->getMessage();
    }
}
?>

<?php include '../header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Create New Campaign</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="index.php" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Campaigns
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-rocket"></i> Campaign Setup</h5>
            </div>
            <div class="card-body">
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" id="campaignForm">
                    <!-- Campaign Basic Info -->
                    <div class="mb-4">
                        <h6 class="border-bottom pb-2">1. Campaign Information</h6>
                        <div class="mb-3">
                            <label for="name" class="form-label">Campaign Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   placeholder="e.g., Welcome Series, Product Launch, Follow-up" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" 
                                      placeholder="Describe the purpose of this campaign..." rows="2"></textarea>
                        </div>
                    </div>
                    
                    <!-- Contact Selection -->
                    <div class="mb-4">
                        <h6 class="border-bottom pb-2">2. Select Audience</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0"><i class="fas fa-user-friends"></i> Individual Contacts</h6>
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
                                            <p class="text-muted small">No contacts found. <a href="../contacts.php">Add contacts first</a>.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0"><i class="fas fa-layer-group"></i> Contact Groups</h6>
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
                                            <p class="text-muted small">No groups found. <a href="../groups/">Create groups first</a>.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-info" id="selectedAudienceCount">0 contacts selected</span>
                        </div>
                    </div>
                    
                    <!-- Message Sequence -->
                    <div class="mb-4">
                        <h6 class="border-bottom pb-2">3. Message Sequence</h6>
                        <p class="text-muted small">Create a sequence of messages that will be sent automatically.</p>
                        
                        <div id="messageSequence">
                            <!-- Message 1 -->
                            <div class="card mb-3 message-card">
                                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                    <span>Message #1</span>
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-message" disabled>
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="mb-3">
                                                <label class="form-label">Message Content *</label>
                                                <textarea class="form-control message-content" name="messages[0][content]" 
                                                          rows="3" placeholder="Type your message here..." required></textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Send After (Hours) *</label>
                                                <input type="number" class="form-control message-delay" 
                                                       name="messages[0][delay]" value="0" min="0" step="1" required>
                                                <small class="form-text text-muted">Hours after campaign starts</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <button type="button" class="btn btn-outline-primary btn-sm" id="addMessage">
                            <i class="fas fa-plus"></i> Add Another Message
                        </button>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Campaign Summary:</strong>
                        <span id="campaignSummary">0 contacts will receive 1 message sequence</span>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Create Campaign
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <!-- Template Suggestions -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-sticky-note"></i> Template Suggestions</h6>
            </div>
            <div class="card-body">
                <?php if(count($templates) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($templates as $template): ?>
                            <button type="button" class="list-group-item list-group-item-action template-suggestion" 
                                    data-message="<?php echo htmlspecialchars($template['message']); ?>">
                                <strong><?php echo htmlspecialchars($template['name']); ?></strong>
                                <br>
                                <small class="text-muted"><?php echo substr($template['message'], 0, 50); ?>...</small>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small">No templates available. <a href="../templates.php">Create templates first</a>.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Campaign Tips -->
        <div class="card mt-4">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0"><i class="fas fa-lightbulb"></i> Campaign Tips</h6>
            </div>
            <div class="card-body">
                <ul class="small text-muted">
                    <li>Start with a welcome message (0 hours delay)</li>
                    <li>Space messages 24-48 hours apart</li>
                    <li>Keep messages personalized and engaging</li>
                    <li>Test with small groups first</li>
                    <li>Monitor campaign performance regularly</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
let messageCount = 1;

// Update audience count
function updateAudienceCount() {
    const selectedContacts = document.querySelectorAll('.contact-checkbox:checked').length;
    const selectedGroups = document.querySelectorAll('.group-checkbox:checked').length;
    
    // For demo, assume 3 contacts per group on average
    const totalContacts = selectedContacts + (selectedGroups * 3);
    document.getElementById('selectedAudienceCount').textContent = totalContacts + ' contacts selected';
    updateCampaignSummary();
}

// Update campaign summary
function updateCampaignSummary() {
    const selectedContacts = document.querySelectorAll('.contact-checkbox:checked').length;
    const selectedGroups = document.querySelectorAll('.group-checkbox:checked').length;
    const totalContacts = selectedContacts + (selectedGroups * 3);
    const totalMessages = document.querySelectorAll('.message-card').length;
    
    document.getElementById('campaignSummary').textContent = 
        totalContacts + ' contacts will receive ' + totalMessages + ' message sequence';
}

// Add new message
document.getElementById('addMessage').addEventListener('click', function() {
    const messageSequence = document.getElementById('messageSequence');
    const newMessage = document.createElement('div');
    newMessage.className = 'card mb-3 message-card';
    newMessage.innerHTML = `
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <span>Message #${messageCount + 1}</span>
            <button type="button" class="btn btn-sm btn-outline-danger remove-message">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Message Content *</label>
                        <textarea class="form-control message-content" name="messages[${messageCount}][content]" 
                                  rows="3" placeholder="Type your message here..." required></textarea>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Send After (Hours) *</label>
                        <input type="number" class="form-control message-delay" 
                               name="messages[${messageCount}][delay]" value="24" min="0" step="1" required>
                        <small class="form-text text-muted">Hours after campaign starts</small>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    messageSequence.appendChild(newMessage);
    messageCount++;
    updateCampaignSummary();
    
    // Add remove event listener
    newMessage.querySelector('.remove-message').addEventListener('click', function() {
        if(document.querySelectorAll('.message-card').length > 1) {
            newMessage.remove();
            messageCount--;
            updateCampaignSummary();
        }
    });
});

// Template suggestion click
document.querySelectorAll('.template-suggestion').forEach(button => {
    button.addEventListener('click', function() {
        const message = this.getAttribute('data-message');
        const lastMessageCard = document.querySelector('.message-card:last-child');
        const textarea = lastMessageCard.querySelector('.message-content');
        textarea.value = message;
    });
});

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.contact-checkbox, .group-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', updateAudienceCount);
    });
    
    // Enable remove button for first message if multiple messages exist
    document.querySelector('.remove-message').addEventListener('click', function() {
        if(document.querySelectorAll('.message-card').length > 1) {
            document.querySelector('.message-card').remove();
            messageCount--;
            updateCampaignSummary();
        }
    });
    
    updateAudienceCount();
});
</script>

<?php include '../footer.php'; ?>