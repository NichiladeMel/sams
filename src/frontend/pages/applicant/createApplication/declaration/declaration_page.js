document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // 2. Form Validation & Widget Sync Logic
    const chkAgreement = document.getElementById('chkAgreement');
    const inpFullName = document.getElementById('inpFullName');
    const inpNIC = document.getElementById('inpNIC');
    const btnNext = document.getElementById('btnNext');
    
    // Widget items
    const checkAgreementNode = document.getElementById('check-agreement');
    const checkNameNode = document.getElementById('check-name');
    const checkNicNode = document.getElementById('check-nic');
    
    const warningRemainingBox = document.getElementById('warningRemaining');
    const itemCountSpan = document.getElementById('itemCount');
    const btnHelperText = document.getElementById('btnHelperText');

    function validateForm() {
        // Track state
        let isAgreed = chkAgreement.checked;
        let isNameValid = inpFullName.value.trim().length > 2; // Basic validation
        let isNicValid = inpNIC.value.trim().length > 5; // Basic validation for NIC prototype
        
        let pendingCount = 0;

        // Sync Agreement Checkbox
        if (isAgreed) {
            setChecklistItemState(checkAgreementNode, true);
        } else {
            setChecklistItemState(checkAgreementNode, false);
            pendingCount++;
        }

        // Sync Name Input
        if (isNameValid) {
            setChecklistItemState(checkNameNode, true);
        } else {
            setChecklistItemState(checkNameNode, false);
            pendingCount++;
        }

        // Sync NIC Input
        if (isNicValid) {
            setChecklistItemState(checkNicNode, true);
        } else {
            setChecklistItemState(checkNicNode, false);
            pendingCount++;
        }

        // Update UI based on pending items
        if (pendingCount === 0) {
            // Enable Button, Hide Warning
            btnNext.disabled = false;
            warningRemainingBox.style.display = 'none';
            btnHelperText.innerHTML = '<span class="text-success">✓ Ready to submit</span>';
        } else {
            // Disable Button, Show Warning
            btnNext.disabled = true;
            warningRemainingBox.style.display = 'block';
            itemCountSpan.textContent = `${pendingCount} item${pendingCount > 1 ? 's' : ''} remaining`;
            btnHelperText.innerHTML = '🔓 Complete the declaration to continue';
        }
    }

    // Helper to toggle CSS classes for the checklist widget
    function setChecklistItemState(node, isDone) {
        const circle = node.querySelector('.checklist-circle');
        const textSpan = node.querySelector('span:nth-child(2)');
        
        if (isDone) {
            circle.className = 'checklist-circle done';
            circle.textContent = '✓';
            textSpan.className = 'text-success fw-bold';
        } else {
            circle.className = 'checklist-circle pending';
            circle.textContent = '';
            textSpan.className = 'text-muted fw-bold';
        }
    }

    // Attach Event Listeners to Inputs
    if (chkAgreement && inpFullName && inpNIC) {
        chkAgreement.addEventListener('change', validateForm);
        inpFullName.addEventListener('input', validateForm);
        inpNIC.addEventListener('input', validateForm);
        
        // Initial run to set initial widget state
        validateForm();
    }

    // 3. Next Button Action (Prototype Demo)
    if (btnNext) {
        btnNext.addEventListener('click', () => {
            alert('Declaration Confirmed! Proceeding to Final Review & Submit.');
            // window.location.href = 'step7.html';
        });
    }
});