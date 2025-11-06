<?php
include 'config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Auto fill from template or contact
$prefill_contact_id = $_GET['contact_id'] ?? '';
$prefill_template_id = $_GET['template_id'] ?? '';

$prefill_phone = '';
$prefill_message = '';

// If contact_id is provided, get contact details
if($prefill_contact_id) {
    $sql = "SELECT * FROM contacts WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$prefill_contact_id, $user_id]);
    $contact = $stmt->fetch();
    
    if($contact) {
        $prefill_phone = $contact['phone'];
    }
}

// If template_id is provided, get template message
if($prefill_template_id) {
    $sql = "SELECT * FROM templates WHERE id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$prefill_template_id, $user_id]);
    $template = $stmt->fetch();
    
    if($template) {
        $prefill_message = $template['message'];
    }
}

// Get contacts and templates for dropdowns
$contacts_sql = "SELECT * FROM contacts WHERE user_id = ? ORDER BY name";
$contacts_stmt = $pdo->prepare($contacts_sql);
$contacts_stmt->execute([$user_id]);
$contacts = $contacts_stmt->fetchAll();

$templates_sql = "SELECT * FROM templates WHERE user_id = ? ORDER BY name";
$templates_stmt = $pdo->prepare($templates_sql);
$templates_stmt->execute([$user_id]);
$templates = $templates_stmt->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $phone_number = $_POST['phone_number'];
    $message = $_POST['message'];
    $scheduled_time = $_POST['scheduled_time'];
    $contact_id = $_POST['contact_id'] ?: null;
    
    try {
        $sql = "INSERT INTO messages (user_id, contact_id, phone_number, message, scheduled_time, status) 
                VALUES (?, ?, ?, ?, ?, 'pending')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $contact_id, $phone_number, $message, $scheduled_time]);
        
        $success = "Message scheduled successfully!";
        
        // Clear pre-filled values after successful submission
        $prefill_phone = '';
        $prefill_message = '';
    } catch(PDOException $e) {
        $error = "Error scheduling message: " . $e->getMessage();
    }
}
?>

<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Compose Message</h1>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-edit"></i> Compose New Message</h5>
            </div>
            <div class="card-body">
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="contact_id" class="form-label">Select Contact (Optional)</label>
                                <select class="form-select" id="contact_id" name="contact_id" onchange="fillPhoneNumber(this)">
                                    <option value="">-- Select Contact --</option>
                                    <?php foreach($contacts as $contact): ?>
                                        <option value="<?php echo $contact['id']; ?>" 
                                                data-phone="<?php echo $contact['phone']; ?>"
                                                <?php echo ($prefill_contact_id == $contact['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($contact['name']); ?> (<?php echo $contact['phone']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone_number" class="form-label">Phone Number *</label>
                                <input type="text" class="form-control" id="phone_number" name="phone_number" 
                                       placeholder="e.g., 919876543210" value="<?php echo htmlspecialchars($prefill_phone); ?>" required>
                                <small class="form-text text-muted">Include country code without +</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="template_id" class="form-label">Select Template (Optional)</label>
                        <select class="form-select" id="template_id" name="template_id" onchange="fillTemplate(this)">
                            <option value="">-- Select Template --</option>
                            <?php foreach($templates as $template): ?>
                                <option value="<?php echo $template['id']; ?>" 
                                        data-message="<?php echo htmlspecialchars($template['message']); ?>"
                                        <?php echo ($prefill_template_id == $template['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($template['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="message" class="form-label">Message *</label>
                        <textarea class="form-control" id="message" name="message" rows="6" 
                                  placeholder="Type your message here..." oninput="updatePreview()" required><?php echo htmlspecialchars($prefill_message); ?></textarea>
                        <small class="form-text text-muted">Characters: <span id="charCount"><?php echo strlen($prefill_message); ?></span></small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="scheduled_time" class="form-label">Schedule Date & Time *</label>
                        <input type="datetime-local" class="form-control" id="scheduled_time" name="scheduled_time" 
                               min="<?php echo date('Y-m-d\TH:i'); ?>" required>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-paper-plane"></i> Schedule Message
                    </button>
                    
                    <a href="compose.php" class="btn btn-secondary btn-lg ms-2">
                        <i class="fas fa-times"></i> Clear Form
                    </a>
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
                        <?php if(!empty($prefill_message)): ?>
                            <?php echo nl2br(htmlspecialchars($prefill_message)); ?>
                        <?php else: ?>
                            Your message will appear here...
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="mt-4">
                    <h6>Quick Tips:</h6>
                    <ul class="small text-muted">
                        <li>Use contacts for quick phone number filling</li>
                        <li>Save common messages as templates</li>
                        <li>Include country code in phone number</li>
                        <li>Schedule at least 5 minutes ahead</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Real-time message preview
function updatePreview() {
    const message = document.getElementById('message')?.value || '';
    document.getElementById('messagePreview').innerHTML = message.replace(/\n/g, '<br>');
    document.getElementById('charCount').textContent = message.length;
}

// Auto-fill phone number when contact is selected
function fillPhoneNumber(selectElement) {
    const phoneInput = document.getElementById('phone_number');
    if (phoneInput && selectElement.value) {
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        phoneInput.value = selectedOption.getAttribute('data-phone');
    }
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

// Auto update preview when page loads with pre-filled data
document.addEventListener('DOMContentLoaded', function() {
    updatePreview();
    
    // Auto-select dropdowns if pre-filled from URL
    <?php if($prefill_contact_id): ?>
        document.getElementById('contact_id').value = '<?php echo $prefill_contact_id; ?>';
    <?php endif; ?>
    
    <?php if($prefill_template_id): ?>
        document.getElementById('template_id').value = '<?php echo $prefill_template_id; ?>';
    <?php endif; ?>
});

// Set minimum datetime to current time
document.getElementById('scheduled_time').min = new Date().toISOString().slice(0, 16);
</script>

<?php include 'footer.php'; ?>