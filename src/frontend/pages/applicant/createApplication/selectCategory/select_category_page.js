document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // 2. Interactive Row Selection and Checkbox toggling
    const categoryRows = document.querySelectorAll('.category-row');
    
    categoryRows.forEach(row => {
        const checkbox = row.querySelector('input[type="checkbox"]');
        
        // Listen to the click on the label/row
        row.addEventListener('click', (e) => {
            // Prevent double toggling if the user clicks directly on the hidden input
            if (e.target.tagName !== 'INPUT') {
                checkbox.checked = !checkbox.checked;
            }
            
            // Toggle the visual selected state
            if (checkbox.checked) {
                row.classList.add('selected');
            } else {
                row.classList.remove('selected');
            }
            
            // Trigger dynamic widget update
            updateSelectedWidget();
        });
    });

    // 3. Dynamic 'Selected Categories' Widget Updater
    function updateSelectedWidget() {
        const container = document.getElementById('dynamicSelectedCategories');
        if (!container) return;
        
        container.innerHTML = ''; // Clear current content
        
        // Define the schools we are tracking based on the data attributes in the HTML
        const schools = ['Royal College', 'Mahanama College']; 
        
        schools.forEach(schoolName => {
            // Query all checked inputs for this specific school
            const checkedInputs = document.querySelectorAll(`input[type="checkbox"][data-school="${schoolName}"]:checked`);
            
            if (checkedInputs.length > 0) {
                // Create school summary block
                const block = document.createElement('div');
                block.className = 'school-summary';
                
                const title = document.createElement('div');
                title.className = 'school-summary-title';
                title.textContent = schoolName;
                
                const pillContainer = document.createElement('div');
                pillContainer.className = 'pill-container';
                
                // Add a pill for each checked category
                checkedInputs.forEach(input => {
                    const pill = document.createElement('span');
                    pill.className = 'badge badge-pill-outline';
                    // Combine the icon and the value from data attributes
                    pill.innerHTML = `<span style="margin-right:2px">${input.getAttribute('data-icon')}</span> ${input.value}`;
                    pillContainer.appendChild(pill);
                });
                
                block.appendChild(title);
                block.appendChild(pillContainer);
                container.appendChild(block);
            }
        });
        
        // Handle Empty State
        if(container.innerHTML === '') {
            container.innerHTML = '<span class="text-xs text-muted">No categories selected.</span>';
        }
    }

    // Initialize widget on page load to reflect any hardcoded checked states
    updateSelectedWidget();

    // 4. Next Button Action (Prototype Demo)
    const btnNext = document.getElementById('btnNext');
    if (btnNext) {
        btnNext.addEventListener('click', () => {
            // Check if at least one category is selected across all schools
            const anyChecked = document.querySelector('input[type="checkbox"]:checked');
            if (anyChecked) {
                alert('Success! Moving to Step 4: Application Details.');
                // In production: window.location.href = 'step4.html';
            } else {
                alert('Please select at least one eligible category to continue.');
            }
        });
    }
});