document.addEventListener("DOMContentLoaded", () => {
    console.log("SAMS Session Management page loaded successfully.");


    const API_URL = '/api/controllers/sessionController.php';
    let currentSessionId = null;
    let currentBoardId = 1;

    function loadBoardMembers() {
        fetch(`${API_URL}?action=boardMembers&board_id=${currentBoardId}`)
            .then(response => response.json())
            .then(data => {
                const selectDropdown = document.querySelector('.select-input');
                if (!selectDropdown) return;
                selectDropdown.innerHTML = '';
                if (data.success && data.data && data.data.length > 0) {
                    data.data.forEach(member => {
                        const option = document.createElement('option');
                        option.value = member.id;
                        option.textContent = member.name;
                        selectDropdown.appendChild(option);
                    });
                } else {
                    selectDropdown.innerHTML = '<option value="">No board members found</option>';
                }
            })
            .catch(error => console.error("Error fetching board members:", error));
    }


    function loadRealData() {
        fetch(`${API_URL}?action=list`)
            .then(response => response.json())
            .then(data => {
                const tbody = document.querySelector('.members-table tbody');
                const statusTitle = document.querySelector('.status-title');
                const statusDot = document.querySelector('.status-dot-lg');
                const statusSub = document.querySelector('.status-sub');
                const actionCardBtn = document.querySelector('.status-card button') || document.querySelector('.btn-outline-red, .btn-primary-sm');

                if (data.success && data.data && data.data.length > 0) {
                    currentSessionId = data.data[0].session_id;
                    currentBoardId = data.data[0].board_id || currentBoardId;

                    const writerNameBox = document.querySelector('.writer-name');
                    const writerAvatarBox = document.querySelector('.writer-avatar');
                    const writerName = data.data[0].writer_name;
                    if (writerNameBox) {
                        writerNameBox.textContent = writerName || 'No writer assigned yet';
                    }
                    if (writerAvatarBox) {
                        writerAvatarBox.textContent = writerName
                            ? writerName.trim().split(' ').map(p => p[0]).slice(0, 2).join('').toUpperCase()
                            : '—';
                    }

                    if (statusTitle) {
                        statusTitle.textContent = "Session open";
                        statusTitle.style.color = ""; 
                    }
                    if (statusDot) {
                        statusDot.style.backgroundColor = ""; 
                    }
                    if (statusSub) {
                        statusSub.textContent = "Active verification session is running (ID: " + currentSessionId + ").";
                    }
                    if (actionCardBtn) {
                        actionCardBtn.textContent = "Close session";
                        actionCardBtn.className = "btn-outline-red";
                        actionCardBtn.onclick = (e) => {
                            e.preventDefault();
                            const modal = document.getElementById('closeModal');
                            if(modal) { modal.classList.add('show'); }
                        };
                    }

                    if (tbody) {
                        tbody.innerHTML = '';
                        data.data.forEach(session => {
                            let initial = session.opened_by_name ? session.opened_by_name.charAt(0).toUpperCase() : 'S';
                            tbody.innerHTML += `
                                <tr>
                                  <td>
                                    <div class="m-cell"><div class="m-avatar">${initial}</div><span class="m-name">${session.opened_by_name || 'System'}</span></div>
                                  </td>
                                  <td><span class="role-chip reviewer">Opened By</span></td>
                                  <td>${session.board_name || 'Verification Board'}</td>
                                  <td class="muted-cell">${session.opened_at || 'Just now'}</td>
                                </tr>
                            `;
                        });
                    }
                } else { 
                    currentSessionId = null;
                    if (statusTitle) {
                        statusTitle.textContent = "Session closed";
                        statusTitle.style.color = "#dc2626"; 
                    }
                    if (statusDot) {
                        statusDot.style.backgroundColor = "#dc2626"; 
                    }
                    if (statusSub) {
                        statusSub.textContent = "This session has been safely closed and archived.";
                    }
                    if (actionCardBtn) {
                        actionCardBtn.textContent = "Create session";
                        actionCardBtn.className = "btn-primary-sm";
                        actionCardBtn.onclick = createNewSession;
                    }

                    if (tbody) {
                        tbody.innerHTML = `<tr><td colspan="4" style="text-align: center; color: #64748b; padding: 20px;">No active sessions found. Click 'Create session' above to start a new one.</td></tr>`;
                    }

                    const writerNameBox = document.querySelector('.writer-name');
                    const writerAvatarBox = document.querySelector('.writer-avatar');
                    if (writerNameBox) writerNameBox.textContent = 'No active session';
                    if (writerAvatarBox) writerAvatarBox.textContent = '—';
                }

                loadBoardMembers();
            })
            .catch(error => console.error("Error fetching data:", error));
    }


    function createNewSession(e) {
        if(e) e.preventDefault();
        fetch(`${API_URL}?action=create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ board_id: 1, evaluation_level_id: 1 })
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                alert("New session successfully created and opened!");
                loadRealData(); 
            } else {
                alert("Error creating session: " + result.message);
            }
        })
        .catch(err => console.error("Error:", err));
    }

    loadRealData();


    document.body.addEventListener('click', (e) => {
        const setWriterBtn = e.target.closest('.writer-form .btn-primary-sm');
        if (setWriterBtn) {
            e.preventDefault();
            
            if (!currentSessionId) {
                 alert("No active session found to assign a writer."); 
                 return;
            }

            const selectDropdown = document.querySelector('.select-input'); 
            if (selectDropdown) {
                const selectedWriterId = selectDropdown.value;
                const selectedWriterName = selectDropdown.options[selectDropdown.selectedIndex].text;
                
                if (selectedWriterId) {
                    fetch(`${API_URL}?action=setWriter`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ session_id: currentSessionId, writer_id: parseInt(selectedWriterId) }) 
                    })
                    .then(res => res.json())
                    .then(result => {
                        if (result.success) {
                            alert("Session writer updated successfully to " + selectedWriterName + "!");
                            
                            const nameBox = document.querySelector('.writer-name');
                            if(nameBox) nameBox.textContent = selectedWriterName;
                            
                            const avatarBox = document.querySelector('.writer-avatar');
                            if(avatarBox) {
                                const nameParts = selectedWriterName.trim().split(' ');
                                let initials = nameParts.length > 1 ? nameParts[0][0] + nameParts[nameParts.length - 1][0] : nameParts[0].substring(0, 2);
                                avatarBox.textContent = initials.toUpperCase();
                            }
                        } else {
                            alert(result.message);
                        }
                    })
                    .catch(err => console.error("Error setting writer:", err));
                }
            }
        }
    });


    const confirmCloseBtn = document.querySelector('.btn-confirm-red');
    if (confirmCloseBtn) {
        confirmCloseBtn.addEventListener('click', (e) => {
            e.preventDefault();
            
            if (!currentSessionId) {
                alert("No active session found to close.");
                return;
            }

            fetch(`${API_URL}?action=close`, { 
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ session_id: currentSessionId })
            })
            .then(response => response.json())
            .then(result => {
                if(result.success) {
                    alert("Session closed successfully!");
                    
                    const modal = document.getElementById('closeModal');
                    if(modal) { modal.classList.remove('show'); }
                    
                    loadRealData(); 
                } else {
                    alert("Error: " + result.message);
                }
            })
            .catch(error => {
                alert("System Error: " + error.message);
                console.error("Error closing session:", error);
            });
        });
    }


    const cancelBtn = document.querySelector('.btn-cancel');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const modal = document.getElementById('closeModal');
            if(modal) { modal.classList.remove('show'); }
        });
    }
});