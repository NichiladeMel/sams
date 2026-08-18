zdocument.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Sidebar Toggle
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // 2. Drag and Drop Functionality for School List
    const schoolList = document.getElementById('schoolList');
    
    if (schoolList) {
        let draggedItem = null;

        // Initialize drag events on list items
        const listItems = schoolList.querySelectorAll('.school-list-item');
        
        listItems.forEach(item => {
            item.addEventListener('dragstart', function(e) {
                draggedItem = this;
                // Add class after a brief timeout to allow visual drag ghost to render normally
                setTimeout(() => this.classList.add('dragging'), 0);
            });

            item.addEventListener('dragend', function() {
                this.classList.remove('dragging');
                draggedItem = null;
            });
        });

        // Handle the drop zone (the list container)
        schoolList.addEventListener('dragover', function(e) {
            e.preventDefault(); // Necessary to allow dropping
            
            const afterElement = getDragAfterElement(schoolList, e.clientY);
            const currentDraggable = document.querySelector('.dragging');
            
            if (currentDraggable) {
                if (afterElement == null) {
                    // Append to end if we're below all items
                    schoolList.appendChild(currentDraggable);
                } else {
                    // Insert before the element we are hovering over
                    schoolList.insertBefore(currentDraggable, afterElement);
                }
            }
        });

        // Helper function to determine where to place the dragged element
        function getDragAfterElement(container, y) {
            // Get all items that are NOT currently being dragged
            const draggableElements = [...container.querySelectorAll('.school-list-item:not(.dragging)')];

            return draggableElements.reduce((closest, child) => {
                const box = child.getBoundingClientRect();
                // Find vertical center of the box
                const offset = y - box.top - box.height / 2;
                
                // If we are above the center (offset < 0) and it's closer than previous closest
                if (offset < 0 && offset > closest.offset) {
                    return { offset: offset, element: child };
                } else {
                    return closest;
                }
            }, { offset: Number.NEGATIVE_INFINITY }).element;
        }
    }
});