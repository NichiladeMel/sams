document.addEventListener("DOMContentLoaded", () => {
    const boards = getBoards();
    const current = getCurrentBoard();
    const list = document.getElementById("boardsList");
    const template = document.getElementById("boardCardTemplate");

    boards.forEach(board => {
        const card = template.content.firstElementChild.cloneNode(true);
        const isActive = current && current.boardId === board.boardId;
        const isPresident = board.role === "president";

        card.querySelector('[data-field="boardName"]').textContent = board.boardName;
        card.querySelector('[data-field="roleBadge"]').textContent = isPresident ? "President" : "Member";
        card.querySelector('[data-field="activeBadge"]').style.display = isActive ? "" : "none";
        card.querySelector('[data-field="presidentNote"]').style.display = isPresident ? "" : "none";

        const switchBtn = card.querySelector('[data-action="switch"]');
        if (isActive) {
            switchBtn.disabled = true;
            switchBtn.textContent = "Currently active";
        } else {
            switchBtn.addEventListener("click", () => {
                setCurrentBoard(board);
                window.location.href = "../Dashboard/sams-dashboard-v2.html";
            });
        }

        card.querySelector('[data-action="session"]').addEventListener("click", () => {
            window.location.href = "../Session_management/sams-session-management.html";
        });
        card.querySelector('[data-action="signoff"]').addEventListener("click", () => {
            window.location.href = "../Sign_off_queue/sams-sign-off-queue.html";
        });

        list.appendChild(card);
    });

    console.log("SAMS My Boards page loaded successfully.");
});
