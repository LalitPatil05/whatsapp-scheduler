<?php if(isset($_SESSION['user_id'])): ?>
            </main>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Real-time message preview
function updatePreview() {
    const message = document.getElementById('message')?.value || '';
    document.getElementById('messagePreview')?.innerHTML = message.replace(/\n/g, '<br>');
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
</script>
</body>
</html>