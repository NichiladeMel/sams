function toggleAll(source){
  document.querySelectorAll('.row-check').forEach(cb => cb.checked = source.checked);
  updateBulk();
}

function updateBulk(){
  const checked = document.querySelectorAll('.row-check:checked').length;
  const bar = document.getElementById('bulkBar');
  document.getElementById('bulkCount').textContent = checked + ' selected';
  bar.classList.toggle('show', checked > 0);
}

function toggleReason(e, link){
  e.preventDefault();
  const full = link.parentElement.nextElementSibling;
  full.classList.toggle('show');
  link.textContent = full.classList.contains('show') ? 'Hide full reason' : 'View full reason';
}

function openModal(id){
  document.getElementById(id).classList.add('show');
}

function closeModal(id){
  document.getElementById(id).classList.remove('show');
}

function handleFraudCheck(cb){
  if(cb.checked){
    openModal('fraudModal');
  }
  updateBulk();
}

function checkFraudInput(){
  const val = document.getElementById('fraudConfirmInput').value;
  document.getElementById('fraudConfirmBtn').disabled = (val !== 'CONFIRM');
}

document.addEventListener("DOMContentLoaded", () => {
  // Filter chips active state toggle
  const filterButtons = document.querySelectorAll('.chip-btn');
  filterButtons.forEach(btn => {
    btn.addEventListener('click', (e) => {
      filterButtons.forEach(b => b.classList.remove('active'));
      e.currentTarget.classList.add('active');
    });
  });
});