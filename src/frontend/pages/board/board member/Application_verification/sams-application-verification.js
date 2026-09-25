document.addEventListener('DOMContentLoaded', () => {
    
  window.switchTab = function(e, id) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    e.currentTarget.classList.add('active');
    document.getElementById('tab-' + id).classList.add('active');
  };

  window.selectToggle = function(e, group, kind) {
    const wrap = document.querySelector('.verify-toggle[data-group="' + group + '"]');
    wrap.querySelectorAll('.toggle-btn').forEach(b => b.classList.remove('selected'));
    e.currentTarget.classList.add('selected');

    const reasonWrap = document.getElementById('reason-' + group);
    if (kind === 'rejected' || kind === 'fraud') {
      reasonWrap.innerHTML =
        '<label class="reason-label">Reason <span class="req">*</span> (required)</label>' +
        '<textarea class="reason-textarea" placeholder="Explain the decision..." oninput="this.classList.toggle(\'filled\', this.value.trim().length>0)"></textarea>';
      reasonWrap.classList.add('show');
    } else {
      reasonWrap.innerHTML = '';
      reasonWrap.classList.remove('show');
    }
  };

  window.handleSave = function() {
    const toast = document.getElementById('toast');
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 3200);
  };
});