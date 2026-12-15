(function () {
  if (getSession()) {
    window.location.replace('contacts.html');
    return;
  }

  const tabs = [document.getElementById('tab-login'), document.getElementById('tab-register')];

  function selectTab(tab) {
    tabs.forEach((t) => {
      const selected = t === tab;
      t.setAttribute('aria-selected', String(selected));
      t.tabIndex = selected ? 0 : -1;
      document.getElementById(t.getAttribute('aria-controls')).hidden = !selected;
    });
    const panel = document.getElementById(tab.getAttribute('aria-controls'));
    panel.querySelector('input').focus();
  }

  tabs.forEach((tab, i) => {
    tab.addEventListener('click', () => selectTab(tab));
    tab.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        const next = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
        next.focus();
        selectTab(next);
      }
    });
  });

  function setBusy(form, busy) {
    const button = form.querySelector('button[type="submit"]');
    button.disabled = busy;
    form.setAttribute('aria-busy', String(busy));
  }

  function markInvalid(input, invalid) {
    input.setAttribute('aria-invalid', String(invalid));
  }

  const loginForm = document.getElementById('login-form');
  const loginMessage = document.getElementById('login-message');

  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const username = document.getElementById('login-username');
    const password = document.getElementById('login-password');
    loginMessage.textContent = '';

    markInvalid(username, username.value.trim() === '');
    markInvalid(password, password.value === '');
    if (username.value.trim() === '' || password.value === '') {
      loginMessage.textContent = 'Enter your username and password.';
      (username.value.trim() === '' ? username : password).focus();
      return;
    }

    setBusy(loginForm, true);
    try {
      const data = await apiRequest('POST', 'Login', {
        body: { login: username.value.trim(), password: password.value }
      });
      saveSession(data);
      window.location.href = 'contacts.html';
    } catch (err) {
      loginMessage.textContent = err.message;
      password.value = '';
      password.focus();
    } finally {
      setBusy(loginForm, false);
    }
  });

  const registerForm = document.getElementById('register-form');
  const registerMessage = document.getElementById('register-message');

  registerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    registerMessage.textContent = '';

    const first = document.getElementById('reg-first');
    const last = document.getElementById('reg-last');
    const username = document.getElementById('reg-username');
    const password = document.getElementById('reg-password');
    const confirm = document.getElementById('reg-confirm');
    [first, last, username, password, confirm].forEach((input) => markInvalid(input, false));

    let problem = null;
    if (first.value.trim() === '') {
      problem = [first, 'Enter your first name.'];
    } else if (last.value.trim() === '') {
      problem = [last, 'Enter your last name.'];
    } else if (!/^[A-Za-z0-9._-]{3,50}$/.test(username.value.trim())) {
      problem = [username, 'Username must be 3 to 50 characters: letters, numbers, dot, dash, or underscore.'];
    } else if (password.value.length < 8) {
      problem = [password, 'Password must be at least 8 characters.'];
    } else if (password.value !== confirm.value) {
      problem = [confirm, 'Passwords do not match.'];
    }

    if (problem) {
      markInvalid(problem[0], true);
      registerMessage.textContent = problem[1];
      problem[0].focus();
      return;
    }

    setBusy(registerForm, true);
    try {
      const data = await apiRequest('POST', 'Register', {
        body: {
          firstName: first.value.trim(),
          lastName: last.value.trim(),
          login: username.value.trim(),
          password: password.value
        }
      });
      saveSession(data);
      window.location.href = 'contacts.html';
    } catch (err) {
      registerMessage.textContent = err.message;
      if (err.status === 409) {
        markInvalid(username, true);
        username.focus();
      }
    } finally {
      setBusy(registerForm, false);
    }
  });
})();
