import json
import sys
import urllib.request
import urllib.error

BASE = sys.argv[1].rstrip('/') + '/LAMPAPI'
failures = 0


def call(method, endpoint, body=None, token=None, query='', headers=None):
    url = f'{BASE}/{endpoint}.php{query}'
    data = json.dumps(body).encode() if body is not None else None
    req = urllib.request.Request(url, data=data, method=method)
    if body is not None:
        req.add_header('Content-Type', 'application/json')
    if token:
        req.add_header('Authorization', f'Bearer {token}')
    for k, v in (headers or {}).items():
        req.add_header(k, v)
    try:
        with urllib.request.urlopen(req) as r:
            raw = r.read().decode()
            return r.status, (json.loads(raw) if raw else {}), dict(r.headers)
    except urllib.error.HTTPError as e:
        raw = e.read().decode()
        try:
            return e.code, json.loads(raw), dict(e.headers)
        except json.JSONDecodeError:
            return e.code, {'raw': raw}, dict(e.headers)


def check(name, cond, detail=''):
    global failures
    print(('PASS ' if cond else 'FAIL ') + name + ('' if cond else f'  -> {detail}'))
    if not cond:
        failures += 1


import random
suffix = random.randint(10000, 99999)
u1 = f'tester{suffix}'
u2 = f'other{suffix}'

s, d, _ = call('POST', 'Register', {'firstName': 'Test', 'lastName': 'User', 'login': u1, 'password': 'password123'})
check('register 201 + token', s == 201 and d.get('token') and d.get('error') == '', (s, d))
tok1 = d.get('token')

s, d, _ = call('POST', 'Register', {'firstName': 'Test', 'lastName': 'User', 'login': u1, 'password': 'password123'})
check('duplicate username 409', s == 409, (s, d))

s, d, _ = call('POST', 'Register', {'firstName': 'A', 'lastName': 'B', 'login': 'x', 'password': 'short'})
check('bad register input 400', s == 400, (s, d))

s, d, _ = call('POST', 'Login', {'login': u1, 'password': 'wrongpass'})
check('wrong password 401', s == 401 and d.get('error'), (s, d))

s, d, _ = call('POST', 'Login', {'login': 'nobody_' + u1, 'password': 'whatever1'})
check('unknown user 401', s == 401, (s, d))

s, d, _ = call('POST', 'Login', {'login': u1, 'password': 'password123'})
check('login 200 + token', s == 200 and d.get('token') and d.get('firstName') == 'Test', (s, d))
tok1 = d.get('token')

s, d, _ = call('POST', 'Register', {'firstName': 'Other', 'lastName': 'Person', 'login': u2, 'password': 'password456'})
tok2 = d.get('token')

people = [
    ('John', 'Smith', '(407) 555-1234', 'john.smith@example.com'),
    ('Johanna', 'Lee', '', 'jlee@example.org'),
    ('Maria', 'Garcia', '321-555-9876', ''),
    ('Percent', 'Test', '', 'weird%name@example.com'),
]
ids = []
for f, l, p, e in people:
    s, d, _ = call('POST', 'AddContact', {'firstName': f, 'lastName': l, 'phone': p, 'email': e}, tok1)
    check(f'add {f} 201', s == 201 and d.get('id'), (s, d))
    ids.append(d.get('id'))

s, d, _ = call('POST', 'AddContact', {'firstName': 'Secret', 'lastName': 'Contact', 'phone': '5551112222', 'email': ''}, tok2)
other_id = d.get('id')

s, d, _ = call('POST', 'AddContact', {'firstName': '', 'lastName': 'X', 'phone': '4075551234', 'email': ''}, tok1)
check('add without first name 400', s == 400, (s, d))
s, d, _ = call('POST', 'AddContact', {'firstName': 'NoInfo'}, tok1)
check('add without phone/email 400', s == 400, (s, d))
s, d, _ = call('POST', 'AddContact', {'firstName': 'Bad', 'email': 'not-an-email'}, tok1)
check('add bad email 400', s == 400, (s, d))

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=')
check('empty search lists all 4 own contacts', s == 200 and d['count'] == 4, (s, d))
check('other user contact not visible', all(r['firstName'] != 'Secret' for r in d.get('results', [])), d)

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=joh')
check('partial "joh" -> John + Johanna', s == 200 and sorted(r['firstName'] for r in d['results']) == ['Johanna', 'John'], d)

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=MITH')
check('case-insensitive last name "MITH"', d['count'] == 1 and d['results'][0]['lastName'] == 'Smith', d)

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=jo%20sm')
check('multi-word "jo sm" -> John Smith', d['count'] == 1 and d['results'][0]['firstName'] == 'John', d)

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=4075551')
check('digits match formatted phone', d['count'] == 1 and d['results'][0]['firstName'] == 'John', d)

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=example.org')
check('email partial', d['count'] == 1 and d['results'][0]['firstName'] == 'Johanna', d)

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=%25')
check('literal % only matches the % email', d['count'] == 1 and d['results'][0]['firstName'] == 'Percent', d)

s, d, _ = call('GET', 'SearchContacts', token=tok1, query="?search=%27%20OR%201%3D1%20--%20")
check("SQL injection text returns 0", s == 200 and d['count'] == 0, d)

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=zzzz')
check('no match -> 200 with empty results', s == 200 and d['count'] == 0 and d['results'] == [], d)

s, d, _ = call('PUT', 'UpdateContact', {'id': ids[2], 'firstName': 'Maria', 'lastName': 'Garcia-Lopez', 'phone': '321-555-9876', 'email': 'maria@example.com'}, tok1)
check('update own contact 200', s == 200 and d.get('lastName') == 'Garcia-Lopez', (s, d))

s, d, _ = call('PUT', 'UpdateContact', {'id': ids[2], 'firstName': 'Maria', 'lastName': 'Garcia-Lopez', 'phone': '321-555-9876', 'email': 'maria@example.com'}, tok1)
check('update with unchanged values still 200', s == 200, (s, d))

s, d, _ = call('GET', 'SearchContacts', token=tok1, query='?search=lopez')
check('search sees updated value', d['count'] == 1, d)

s, d, _ = call('PUT', 'UpdateContact', {'id': other_id, 'firstName': 'Hacked', 'phone': '4075550000'}, tok1)
check("update someone else's contact 404", s == 404, (s, d))

s, d, _ = call('DELETE', 'DeleteContact', token=tok1, query=f'?id={other_id}')
check("delete someone else's contact 404", s == 404, (s, d))

s, d, _ = call('GET', 'SearchContacts', token=tok2, query='?search=secret')
check("other user's contact untouched", d['count'] == 1 and d['results'][0]['firstName'] == 'Secret', d)

s, d, _ = call('DELETE', 'DeleteContact', token=tok1, query=f'?id={ids[3]}')
check('delete own contact 200', s == 200, (s, d))
s, d, _ = call('DELETE', 'DeleteContact', token=tok1, query=f'?id={ids[3]}')
check('delete again 404', s == 404, (s, d))
s, d, _ = call('DELETE', 'DeleteContact', token=tok1, query='?id=abc')
check('delete bad id 400', s == 400, (s, d))

s, d, _ = call('GET', 'SearchContacts', query='?search=')
check('no token 401', s == 401, (s, d))

parts = tok1.split('.')
forged = parts[0] + '.' + parts[1][:-2] + ('AA' if parts[1][-2:] != 'AA' else 'BB') + '.' + parts[2]
s, d, _ = call('GET', 'SearchContacts', token=forged, query='?search=')
check('tampered token 401', s == 401, (s, d))

s, d, _ = call('GET', 'Login')
check('wrong method 405', s == 405, (s, d))

s, d, _ = call('POST', 'Login', None, headers={'Content-Type': 'application/json'})
check('empty body 400', s == 400, (s, d))

s, d, h = call('OPTIONS', 'SearchContacts', headers={'Origin': 'https://app.swaggerhub.com', 'Access-Control-Request-Method': 'GET'})
check('CORS preflight for SwaggerHub', s == 204 and h.get('Access-Control-Allow-Origin') == 'https://app.swaggerhub.com', (s, h))

s, d, h = call('OPTIONS', 'SearchContacts', headers={'Origin': 'https://evil.example', 'Access-Control-Request-Method': 'GET'})
check('CORS denies unknown origin', 'Access-Control-Allow-Origin' not in h, h)

print(f'\n{failures} failure(s)')
sys.exit(1 if failures else 0)
