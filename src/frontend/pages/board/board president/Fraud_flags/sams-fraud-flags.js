function openFraudModal(btn){
  document.getElementById('fraudName').textContent = btn.dataset.name;
  document.getElementById('fraudRef').textContent = btn.dataset.ref;
  document.getElementById('fraudSchool').textContent = btn.dataset.school;
  document.getElementById('fraudField').textContent = btn.dataset.field;
  document.getElementById('fraudMember').textContent = btn.dataset.member;
  document.getElementById('fraudReason').textContent = '"' + btn.dataset.reason + '"';
  document.getElementById('fraudAttrib').textContent = '— ' + btn.dataset.member + ', Board member';
  document.getElementById('fraudConfirmInput').value = '';
  document.getElementById('fraudConfirmBtn').disabled = true;
  document.getElementById('fraudModal').classList.add('show');
}

function closeFraudModal(){
  document.getElementById('fraudModal').classList.remove('show');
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