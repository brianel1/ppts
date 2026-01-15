<!-- Confirmation Modal -->
<div class="modal-overlay" id="confirmModal">
    <div class="modal" style="max-width: 400px;">
        <div class="modal-header">
            <h3 id="confirmTitle">Confirm Action</h3>
            <button class="modal-close" onclick="closeConfirmModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="confirm-icon" id="confirmIcon">
                <ion-icon name="alert-circle-outline"></ion-icon>
            </div>
            <p id="confirmMessage" style="text-align: center; color: #64748b; margin-top: 16px;">Are you sure?</p>
        </div>
        <div class="modal-footer" style="justify-content: center;">
            <button type="button" class="btn btn-outline" onclick="closeConfirmModal()">Cancel</button>
            <button type="button" class="btn" id="confirmBtn" onclick="executeConfirmedAction()">Confirm</button>
        </div>
    </div>
</div>

<style>
.confirm-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}
.confirm-icon ion-icon {
    font-size: 32px;
}
.confirm-icon.warning { background: #fef3c7; color: #f59e0b; }
.confirm-icon.danger { background: #fee2e2; color: #ef4444; }
.confirm-icon.success { background: #dcfce7; color: #22c55e; }
.confirm-icon.info { background: #dbeafe; color: #3b82f6; }

.validation-error {
    color: #ef4444;
    font-size: 12px;
    margin-top: 4px;
    display: none;
}
.form-group.error input,
.form-group.error select,
.form-group.error textarea {
    border-color: #ef4444 !important;
}
.form-group.error .validation-error {
    display: block;
}
</style>

<script>
let confirmCallback = null;

function showConfirmModal(title, message, type, btnText, btnClass, callback) {
    document.getElementById('confirmTitle').textContent = title;
    document.getElementById('confirmMessage').textContent = message;
    document.getElementById('confirmIcon').className = 'confirm-icon ' + type;
    
    const iconMap = {
        'warning': 'alert-circle-outline',
        'danger': 'trash-outline',
        'success': 'checkmark-circle-outline',
        'info': 'information-circle-outline'
    };
    document.getElementById('confirmIcon').innerHTML = '<ion-icon name="' + iconMap[type] + '"></ion-icon>';
    
    const btn = document.getElementById('confirmBtn');
    btn.textContent = btnText;
    btn.className = 'btn ' + btnClass;
    
    confirmCallback = callback;
    document.getElementById('confirmModal').classList.add('active');
}

function closeConfirmModal() {
    document.getElementById('confirmModal').classList.remove('active');
    confirmCallback = null;
}

function executeConfirmedAction() {
    if (confirmCallback) {
        confirmCallback();
    }
    closeConfirmModal();
}

// Confirmation helpers
function confirmDelete(formId, itemName) {
    showConfirmModal(
        'Delete ' + itemName + '?',
        'This action cannot be undone. Are you sure you want to delete this ' + itemName.toLowerCase() + '?',
        'danger',
        'Delete',
        'btn-danger',
        function() { document.getElementById(formId).submit(); }
    );
}

function confirmAction(formId, title, message, type) {
    showConfirmModal(title, message, type || 'warning', 'Confirm', 'btn-primary', function() {
        document.getElementById(formId).submit();
    });
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    let isValid = true;
    
    // Clear previous errors
    form.querySelectorAll('.form-group').forEach(g => g.classList.remove('error'));
    
    // Required fields
    form.querySelectorAll('[required]').forEach(field => {
        if (!field.value.trim()) {
            field.closest('.form-group').classList.add('error');
            isValid = false;
        }
    });
    
    // Email validation
    form.querySelectorAll('input[type="email"]').forEach(field => {
        if (field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
            field.closest('.form-group').classList.add('error');
            isValid = false;
        }
    });
    
    // Phone validation
    form.querySelectorAll('input[type="tel"]').forEach(field => {
        if (field.value && !/^[\d\s\-\+\(\)]{8,}$/.test(field.value)) {
            field.closest('.form-group').classList.add('error');
            isValid = false;
        }
    });
    
    return isValid;
}

function validateAndSubmit(formId, title, message) {
    if (validateForm(formId)) {
        if (title) {
            showConfirmModal(title, message, 'info', 'Confirm', 'btn-primary', function() {
                document.getElementById(formId).submit();
            });
        } else {
            document.getElementById(formId).submit();
        }
    }
    return false;
}
</script>
