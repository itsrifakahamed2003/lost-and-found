/* notifications.js — contact modal, notification helpers */
function showContact(contact, itemName, location, finderName, description) {
  var existing = document.getElementById('contactModal');
  if (existing) existing.remove();
  var modal = document.createElement('div');
  modal.className = 'contact-modal'; modal.id = 'contactModal';
  modal.innerHTML =
    '<div class="contact-modal-content">' +
    '  <button class="modal-close-btn" onclick="document.getElementById(\'contactModal\').remove()"><i class="fas fa-times"></i></button>' +
    '  <div class="contact-modal-icon"><i class="fas fa-address-card"></i></div>' +
    '  <div class="contact-modal-label">Contact details for:<strong>' + escHtml(itemName) + '</strong></div>' +
    '  <div class="contact-details">' +
    '    <div class="contact-row"><div class="contact-row-icon"><i class="fas fa-phone-alt"></i></div><div class="contact-row-info"><div class="contact-row-label">Phone</div><div class="contact-row-value">' + escHtml(contact) + '</div></div></div>' +
    '    <div class="contact-row"><div class="contact-row-icon"><i class="fas fa-user"></i></div><div class="contact-row-info"><div class="contact-row-label">Found By</div><div class="contact-row-value">' + escHtml(finderName) + '</div></div></div>' +
    '    <div class="contact-row"><div class="contact-row-icon"><i class="fas fa-map-marker-alt"></i></div><div class="contact-row-info"><div class="contact-row-label">Location</div><div class="contact-row-value">' + escHtml(location) + '</div></div></div>' +
    '    <div class="contact-row"><div class="contact-row-icon"><i class="fas fa-align-left"></i></div><div class="contact-row-info"><div class="contact-row-label">Description</div><div class="contact-row-value" style="font-weight:400;font-size:.88rem;line-height:1.5">' + escHtml(description) + '</div></div></div>' +
    '  </div>' +
    '  <a class="call-btn" href="tel:' + escHtml(contact) + '"><i class="fas fa-phone-alt"></i> Call ' + escHtml(contact) + '</a>' +
    '</div>';
  document.body.appendChild(modal);
  modal.addEventListener('click', function (e) { if (e.target === modal) modal.remove(); });
}

function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
