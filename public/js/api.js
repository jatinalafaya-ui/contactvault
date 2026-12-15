const API_BASE = '/LAMPAPI';
const SESSION_KEY = 'contactvault.session';

function saveSession(data) {
  sessionStorage.setItem(SESSION_KEY, JSON.stringify({
    token: data.token,
    firstName: data.firstName,
    lastName: data.lastName
  }));
}

function getSession() {
  try {
    const session = JSON.parse(sessionStorage.getItem(SESSION_KEY));
    return session && session.token ? session : null;
  } catch (err) {
    return null;
  }
}

function clearSession() {
  sessionStorage.removeItem(SESSION_KEY);
}

async function apiRequest(method, endpoint, { body, query } = {}) {
  let url = `${API_BASE}/${endpoint}.php`;
  if (query) {
    url += '?' + new URLSearchParams(query).toString();
  }

  const headers = { 'Accept': 'application/json' };
  if (body !== undefined) {
    headers['Content-Type'] = 'application/json; charset=utf-8';
  }
  const session = getSession();
  if (session) {
    headers['Authorization'] = `Bearer ${session.token}`;
  }

  let response;
  try {
    response = await fetch(url, {
      method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined
    });
  } catch (err) {
    throw new Error('Could not reach the server. Check your connection and try again.');
  }

  let data = {};
  try {
    data = await response.json();
  } catch (err) {
    data = {};
  }

  if (!response.ok) {
    const error = new Error(data.error || `Request failed (${response.status})`);
    error.status = response.status;
    throw error;
  }
  return data;
}
