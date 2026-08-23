document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // 2. State Management for File Upload Simulation
    // Track total required vs uploaded documents
    let totalRequired = 5; // Hardcoded for this UI prototype
    let currentUploaded = 3; 

    const uploadedCountEl = document.getElementById('uploadedCount');
    const progressBarEl = document.getElementById('uploadProgressBar');
    const remainingTextEl = document.getElementById('remainingText');

    function updateProgressUI() {
        if(!uploadedCountEl) return;
        
        // Update numbers
        uploadedCountEl.textContent = currentUploaded;
        
        // Update bar width
        const percentage = Math.round((currentUploaded / totalRequired) * 100);
        progressBarEl.style.width = `${percentage}%`;
        
        // Update text
        const remaining = totalRequired - currentUploaded;
        remainingTextEl.textContent = `${percentage}% complete — ${remaining} required documents remaining`;
    }

    // 3. File Upload Simulation Logic (Dropzone -> Uploaded Card)
    const dropzones = document.querySelectorAll('.dropzone-area');
    
    dropzones.forEach(zone => {
        zone.addEventListener('click', function() {
            const docId = this.getAttribute('data-doc-id');
            
            // Simulate file selection delay
            setTimeout(() => {
                // 1. Update the DOM element from Empty State to Uploaded State
                const parentBlock = this.parentElement;
                
                // Construct the uploaded card HTML
                const uploadedHTML = `
                    <div class="uploaded-file-card" data-doc-id="${docId}">
                        <div class="d-flex align-center gap-3">
                            <div class="file-icon text-primary bg-primary-light">📄</div>
                            <div class="d-flex flex-col">
                                <span class="text-sm fw-bold text-dark">new_upload_${docId}.pdf</span>
                                <span class="text-xs text-muted">2.1 MB · Uploaded just now</span>
                            </div>
                        </div>
                        <div class="d-flex align-center gap-3">
                            <div class="success-circle">✓</div>
                            <button class="btn-text text-danger text-sm fw-bold p-0 btn-remove">Remove</button>
                        </div>
                    </div>
                `;
                
                // Replace the dropzone with the uploaded card
                this.outerHTML = uploadedHTML;
                
                // 2. Attach the remove listener to the newly created button
                attachRemoveListeners(parentBlock);
                
                // 3. Update the Checklist Widget
                updateChecklistWidget(docId, true);
                
                // 4. Update Progress Bar
                // Only increment if it's one of the required documents (for prototype logic simplicity, assuming all are required here)
                if(currentUploaded < totalRequired) {
                    currentUploaded++;
                    updateProgressUI();
                }
                
            }, 500); // 500ms fake delay
        });
    });

    // 4. File Removal Simulation Logic (Uploaded Card -> Dropzone)
    function attachRemoveListeners(container = document) {
        const removeBtns = container.querySelectorAll('.btn-remove');
        
        removeBtns.forEach(btn => {
            // Ensure we don't attach multiple listeners to existing buttons
            btn.removeEventListener('click', handleRemove);
            btn.addEventListener('click', handleRemove);
        });
    }

    function handleRemove(e) {
        const uploadedCard = e.target.closest('.uploaded-file-card');
        const docId = uploadedCard.getAttribute('data-doc-id');
        const parentBlock = uploadedCard.parentElement;

        if(confirm('Are you sure you want to remove this document?')) {
            
            // Construct the empty dropzone HTML
            const dropzoneHTML = `
                <div class="dropzone-area" data-doc-id="${docId}">
                    <div class="d-flex align-center gap-3">
                        <div class="cloud-icon text-primary bg-primary-light">☁️</div>
                        <div class="d-flex flex-col align-start">
                            <span class="text-sm fw-bold text-primary">Click to upload or drag and drop</span>
                            <span class="text-xs text-muted">PDF, JPG, PNG — max 5 MB</span>
                        </div>
                    </div>
                </div>
            `;
            
            // Replace
            uploadedCard.outerHTML = dropzoneHTML;
            
            // Re-attach upload listener to new dropzone
            const newDropzone = parentBlock.querySelector('.dropzone-area');
            newDropzone.addEventListener('click', function() {
                 // Trigger the same logic as the initial dropzones
                 alert('Re-uploading simulated. (Page reload recommended for full prototype reset).');
            });
            
            // Update Checklist Widget
            updateChecklistWidget(docId, false);
            
            // Update Progress Bar
            if(currentUploaded > 0) {
                currentUploaded--;
                updateProgressUI();
            }
        }
    }

    // 5. Checklist Widget Syncing
    function updateChecklistWidget(docId, isUploaded) {
        const checkItem = document.getElementById(`check-${docId}`);
        if(checkItem) {
            const circle = checkItem.querySelector('.checklist-circle');
            const textSpan = checkItem.querySelector('span:nth-child(2)'); // The text label
            
            if (isUploaded) {
                circle.className = 'checklist-circle done';
                circle.textContent = '✓';
                textSpan.className = 'text-success fw-bold';
            } else {
                circle.className = 'checklist-circle pending';
                circle.textContent = '';
                textSpan.className = 'text-muted';
            }
        }
    }

    // Initialize remove listeners on pre-existing uploaded cards
    attachRemoveListeners();

    // 6. Form Submission Simulation (Next Button)
    const btnNext = document.getElementById('btnNext');
    if (btnNext) {
        btnNext.addEventListener('click', (e) => {
            e.preventDefault();
            
            if (currentUploaded >= totalRequired) {
                alert('All required documents uploaded. Proceeding to Declaration.');
                // window.location.href = 'step6.html';
            } else {
                alert(`Please upload the remaining ${totalRequired - currentUploaded} required documents before proceeding.`);
            }
        });
    }
});