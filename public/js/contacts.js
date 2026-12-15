(function () {
  const session = getSession();
  if (!session) {
    window.location.replace('index.html');
    return;
  }

  const userName = document.getElementById('user-name');
  const searchForm = document.getElementById('search-form');
  const searchInput = document.getElementById('search-input');
  const statusEl = document.getElementById('status');
  const table = document.getElementById('contacts-table');
  const tbody = document.getElementById('contacts-body');
  const emptyState = document.getElementById('empty-state');
  const emptyText = document.getElementById('empty-text');

  const contactDialog = document.getElementById('contact-dialog');
  const contactForm = document.getElementById('contact-form');
  const contactTitle = document.getElementById('contact-dialog-title');
  const contactMessage = document.getElementById('contact-message');
  const fields = {
    id: document.getElementById('contact-id'),
    firstName: document.getElementById('contact-first'),
    lastName: document.getElementById('contact-last'),
    phone: document.getElementById('contact-phone'),
    email: document.getElementById('contact-email')
  };

  const deleteDialog = document.getElementById('delete-dialog');
  const deleteText = document.getElementById('delete-text');
  const deleteMessage = document.getElementById('delete-message');
  const deleteConfirm = document.getElementById('delete-confirm');

  let pendingDelete = null;
  let lastOpener = null;
  let searchTimer = null;
  let searchSeq = 0;

  userName.textContent = `Signed in as ${session.firstName} ${session.lastName}`;

  function handleAuthError(err) {
    if (err.status === 401) {
      clearSession();
      window.location.replace('index.html');
      return true;
    }
    return false;
  }

  function fullName(c) {
    return `${c.firstName} ${c.lastName}`.trim();
  }

  function renderContacts(results, searchText) {
    tbody.replaceChildren();

    results.forEach((c) => {
      const row = document.createElement('tr');

      const nameCell = document.createElement('th');
      nameCell.scope = 'row';
      nameCell.textContent = fullName(c);

      const phoneCell = document.createElement('td');
      phoneCell.dataset.label = 'Phone';
      if (c.phone) {
        const link = document.createElement('a');
        link.href = `tel:${c.phone.replace(/[^0-9+]/g, '')}`;
        link.textContent = c.phone;
        phoneCell.append(link);
      } else {
        phoneCell.textContent = '—';
      }

      const emailCell = document.createElement('td');
      emailCell.dataset.label = 'Email';
      if (c.email) {
        const link = document.createElement('a');
        link.href = `mailto:${c.email}`;
        link.textContent = c.email;
        emailCell.append(link);
      } else {
        emailCell.textContent = '—';
      }

      const actionsCell = document.createElement('td');
      actionsCell.className = 'actions';
      const editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.className = 'btn btn-small btn-secondary';
      editBtn.textContent = 'Edit';
      editBtn.setAttribute('aria-label', `Edit ${fullName(c)}`);
      editBtn.addEventListener('click', () => openContactDialog(c, editBtn));

      const deleteBtn = document.createElement('button');
      deleteBtn.type = 'button';
      deleteBtn.className = 'btn btn-small btn-danger-outline';
      deleteBtn.textContent = 'Delete';
      deleteBtn.setAttribute('aria-label', `Delete ${fullName(c)}`);
      deleteBtn.addEventListener('click', () => openDeleteDialog(c, deleteBtn));

      actionsCell.append(editBtn, deleteBtn);
      row.append(nameCell, phoneCell, emailCell, actionsCell);
      tbody.append(row);
    });

    const none = results.length === 0;
    table.hidden = none;
    emptyState.hidden = !none;
    if (none) {
      emptyText.textContent = searchText
        ? `No contacts match "${searchText}".`
        : 'You have no contacts yet. Select "Add contact" to create your first one.';
    }
  }

  async function runSearch() {
    const text = searchInput.value.trim();
    const seq = ++searchSeq;
    statusEl.textContent = 'Searching…';

    try {
      const data = await apiRequest('GET', 'SearchContacts', { query: { search: text } });
      // Ignore responses that come back after a newer search already started.
      if (seq !== searchSeq) {
        return;
      }
      renderContacts(data.results, text);
      const noun = data.count === 1 ? 'contact' : 'contacts';
      statusEl.textContent = text ? `${data.count} ${noun} found for "${text}".` : `${data.count} ${noun}.`;
    } catch (err) {
      if (seq !== searchSeq || handleAuthError(err)) {
        return;
      }
      statusEl.textContent = err.message;
    }
  }

  searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(runSearch, 300);
  });

  searchForm.addEventListener('submit', (e) => {
    e.preventDefault();
    clearTimeout(searchTimer);
    runSearch();
  });

  function openContactDialog(contact, opener) {
    lastOpener = opener;
    contactForm.reset();
    contactMessage.textContent = '';
    Object.values(fields).forEach((f) => f.removeAttribute('aria-invalid'));

    if (contact) {
      contactTitle.textContent = `Edit ${fullName(contact)}`;
      fields.id.value = contact.id;
      fields.firstName.value = contact.firstName;
      fields.lastName.value = contact.lastName;
      fields.phone.value = contact.phone;
      fields.email.value = contact.email;
    } else {
      contactTitle.textContent = 'Add contact';
      fields.id.value = '';
    }
    contactDialog.showModal();
    fields.firstName.focus();
  }

  function closeDialog(dialog) {
    dialog.close();
    if (lastOpener && document.body.contains(lastOpener)) {
      lastOpener.focus();
    } else {
      document.getElementById('add-btn').focus();
    }
  }

  document.querySelectorAll('[data-close]').forEach((btn) => {
    btn.addEventListener('click', () => closeDialog(btn.closest('dialog')));
  });

  document.getElementById('add-btn').addEventListener('click', (e) => openContactDialog(null, e.currentTarget));

  contactForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    contactMessage.textContent = '';
    Object.values(fields).forEach((f) => f.removeAttribute('aria-invalid'));

    const contact = {
      firstName: fields.firstName.value.trim(),
      lastName: fields.lastName.value.trim(),
      phone: fields.phone.value.trim(),
      email: fields.email.value.trim()
    };

    let problem = null;
    if (contact.firstName === '') {
      problem = [fields.firstName, 'Enter a first name.'];
    } else if (contact.phone === '' && contact.email === '') {
      problem = [fields.phone, 'Enter a phone number or an email address.'];
    } else if (contact.phone !== '' && !/^\+?[0-9 ()\-.]{7,20}$/.test(contact.phone)) {
      problem = [fields.phone, 'Phone number can only contain digits, spaces, and ( ) - . +'];
    } else if (contact.email !== '' && !fields.email.checkValidity()) {
      problem = [fields.email, 'Enter a valid email address, like name@example.com.'];
    }
    if (problem) {
      problem[0].setAttribute('aria-invalid', 'true');
      contactMessage.textContent = problem[1];
      problem[0].focus();
      return;
    }

    const saveBtn = document.getElementById('contact-save');
    saveBtn.disabled = true;
    const editing = fields.id.value !== '';

    try {
      if (editing) {
        await apiRequest('PUT', 'UpdateContact', { body: { id: Number(fields.id.value), ...contact } });
      } else {
        await apiRequest('POST', 'AddContact', { body: contact });
      }
      closeDialog(contactDialog);
      await runSearch();
      statusEl.textContent = `${fullName(contact)} ${editing ? 'updated' : 'added'}.`;
    } catch (err) {
      if (!handleAuthError(err)) {
        contactMessage.textContent = err.message;
      }
    } finally {
      saveBtn.disabled = false;
    }
  });

  function openDeleteDialog(contact, opener) {
    lastOpener = opener;
    pendingDelete = contact;
    deleteMessage.textContent = '';
    deleteText.textContent = `${fullName(contact)} will be permanently removed from your contacts.`;
    deleteDialog.showModal();
    deleteDialog.querySelector('[data-close]').focus();
  }

  deleteConfirm.addEventListener('click', async () => {
    if (!pendingDelete) {
      return;
    }
    deleteConfirm.disabled = true;
    try {
      await apiRequest('DELETE', 'DeleteContact', { query: { id: pendingDelete.id } });
      const name = fullName(pendingDelete);
      pendingDelete = null;
      lastOpener = null;
      closeDialog(deleteDialog);
      await runSearch();
      statusEl.textContent = `${name} deleted.`;
    } catch (err) {
      if (!handleAuthError(err)) {
        deleteMessage.textContent = err.message;
      }
    } finally {
      deleteConfirm.disabled = false;
    }
  });

  document.getElementById('logout-btn').addEventListener('click', () => {
    clearSession();
    window.location.href = 'index.html';
  });

  runSearch();
})();
