/* admin.js — admin panel helpers */
var _modalActions = {
  approve: { action:'approve_item.php', title:'Approve Item?',  icon:'fa-check-circle', color:'blue', label:'Approve',
    msg: function(n){ return 'Approve "' + n + '"? It will be visible to all users.'; } },
  reject:  { action:'reject_item.php',  title:'Reject Item?',   icon:'fa-times-circle', color:'red',  label:'Reject',
    msg: function(n){ return 'Reject "' + n + '"? The user will be notified.'; } },
  del:     { action:'delete_item.php',  title:'Delete Item?',   icon:'fa-trash-alt',    color:'red',  label:'Delete',
    msg: function(n){ return 'Permanently delete "' + n + '"? This cannot be undone.'; } },
  appr_edit:{ action:'approve_edit.php',title:'Approve Edit?',  icon:'fa-check-circle', color:'blue', label:'Approve',
    msg: function(n){ return 'Apply the pending edit for "' + n + '"?'; } },
  rej_edit: { action:'reject_edit.php', title:'Reject Edit?',   icon:'fa-times-circle', color:'red',  label:'Reject',
    msg: function(n){ return 'Reject the pending edit for "' + n + '"?'; } },
  appr_del: { action:'approve_delete.php',title:'Approve Deletion?',icon:'fa-trash-alt',color:'red', label:'Approve Delete',
    msg: function(n){ return 'Permanently delete "' + n + '" as requested? This cannot be undone.'; } },
  rej_del:  { action:'reject_delete.php',title:'Reject Deletion?', icon:'fa-times-circle',color:'blue',label:'Reject',
    msg: function(n){ return 'Reject the deletion request for "' + n + '"?'; } },
  del_edit_req: { action:'delete_edit_request.php', title:'Remove Request?', icon:'fa-trash-alt', color:'red', label:'Remove',
    msg: function(n){ return 'Remove the edit request for "' + n + '" from the list? This deletes only the request, not the item.'; } },
  del_del_req:  { action:'delete_delete_request.php', title:'Remove Request?', icon:'fa-trash-alt', color:'red', label:'Remove',
    msg: function(n){ return 'Remove the deletion request for "' + n + '" from the list? This deletes only the request, not the item.'; } },
  del_user: { action:'delete_user.php', title:'Delete User?',   icon:'fa-user-times',   color:'red',  label:'Delete',
    msg: function(n){ return 'Delete user "' + n + '" and all their items? Cannot be undone.'; } }
};

function openModal(type, id, name) {
  var a = _modalActions[type];
  if (!a) return;
  document.getElementById('micon').className    = 'fas ' + a.icon + ' modal-icon';
  document.getElementById('micon').style.color  = a.color === 'blue' ? 'var(--b1)' : 'var(--danger)';
  document.getElementById('mtitle').textContent = a.title;
  document.getElementById('mmsg').textContent   = a.msg(name);
  document.getElementById('mform').action       = a.action;
  document.getElementById('mid').value          = id;
  var okbtn = document.getElementById('mokbtn');
  okbtn.className   = 'modal-confirm ' + a.color;
  okbtn.textContent = a.label;
  document.getElementById('adminModal').classList.add('active');
}
function closeModal() {
  document.getElementById('adminModal').classList.remove('active');
}

// Item filter
function initFilter() {
  document.querySelectorAll('.fb').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.fb').forEach(function (b) { b.classList.remove('active'); });
      this.classList.add('active');
      var f = this.dataset.f;
      document.querySelectorAll('[data-status]').forEach(function (c) {
        c.style.display = (f === 'all' || c.dataset.status === f) ? '' : 'none';
      });
    });
  });
}

// User search
function initUserSearch() {
  var inp = document.getElementById('userSearch');
  if (!inp) return;
  inp.addEventListener('input', function () {
    var q = this.value.toLowerCase();
    document.querySelectorAll('[data-user-row]').forEach(function (row) {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

document.addEventListener('DOMContentLoaded', function () {
  initFilter();
  initUserSearch();
  var modal = document.getElementById('adminModal');
  if (modal) {
    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
  }
});
