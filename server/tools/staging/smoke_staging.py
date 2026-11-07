"""A quick walk through the test copy: a booking of a room and of a whole suite by the reception, the guest login with the code that the (not sent) text message carries,
the Firebase token of the guest, then the check-out. Run it with the server of the test copy up (staging.ps1 start)."""
import base64
import json
import re
import sys
import time
from datetime import date

import requests

BASE = 'http://127.0.0.1:8000/api/'
LOG = 'D:/CheckinBooking/GRMS Back/storage/logs/laravel.log'
H = {'X-Hotel': 'staging', 'Accept': 'application/json'}
problems = 0


def call(verb, path, data=None, token=None):
    headers = dict(H)
    if token:
        headers['Authorization'] = 'Bearer ' + token
    r = requests.request(verb, BASE + path, data=data or {}, headers=headers, timeout=120)
    try:
        return r.status_code, r.json()
    except Exception:
        return r.status_code, r.text[:200]


def check(label, good, extra=''):
    global problems
    print(('  ok   ' if good else '  FAIL ') + label + ('' if good else '   ' + str(extra)[:300]))
    if not good:
        problems += 1


def last_code(mobile):
    time.sleep(1)
    text = open(LOG, encoding='utf-8', errors='ignore').read()
    found = re.findall(r'SMS \(not sent\) to ' + re.escape(mobile) + r'[^\n]*', text)
    if not found:
        return None
    digits = re.findall(r'\b(\d{6})\b', found[-1])
    return digits[-1] if digits else None


def claims(jwt):
    payload = jwt.split('.')[1]
    payload += '=' * (-len(payload) % 4)
    return json.loads(base64.urlsafe_b64decode(payload))['claims']


code, login = call('POST', 'users/login', {'job_number': 8001, 'password': 'Staging-12345'})
check('reception logs in', login.get('result') == 'success', login)
reception = login['my_token']
rooms = {r['RoomNumber']: r for r in call('GET', 'roomsManagement/getRooms', token=reception)[1]}
# what a run before left in the rooms 101, 401 and 402 is checked out first, so that the walk can be done again
for number in (101, 401, 402):
    if rooms[number]['ReservationNumber']:
        call('POST', 'reservations/checkoutReservation', {'reservation_id': rooms[number]['ReservationNumber']}, reception)
rooms = {r['RoomNumber']: r for r in call('GET', 'roomsManagement/getRooms', token=reception)[1]}
# a room that was checked out waits for the cleaning: the reception marks it ready
for number in (101, 401, 402):
    if rooms[number]['roomStatus'] == 3:
        call('POST', 'reservations/prepareRoom', {'room_id': rooms[number]['id'], 'job_number': 5001}, reception)
rooms = {r['RoomNumber']: r for r in call('GET', 'roomsManagement/getRooms', token=reception)[1]}
suites = call('GET', 'roomsManagement/getSuites', token=reception)[1]
check('the suite 450 is there (rooms 401 and 402)', len(suites) == 1 and suites[0]['SuiteNumber'] == 450, suites)


def book(path, data, mobile):
    code, c = call('POST', 'reservations/addClient', {'first_name': 'Guest', 'last_name': mobile[-4:], 'mobile': mobile, 'email': 'g@example.test', 'id_type': 'ID', 'id_number': '77' + mobile}, reception)
    client_id = (c.get('insertedRow') or {}).get('id')
    data.update({'first_name': 'Guest', 'last_name': mobile[-4:], 'mobile': mobile, 'email': 'g@example.test', 'id_type': 'ID', 'id_number': '77' + mobile,
                 'start_date': date.today().isoformat(), 'nights': 2, 'multi_rooms': 0, 'add_rooms_ids': 0, 'client_id': client_id, 'guest_control': 1})
    return call('POST', path, data, reception)


# a room
stamp = str(int(time.time()))[-6:]
mobile1, mobile2 = '05011' + stamp[:5], '05022' + stamp[:5]
code, res = book('reservations/addRoomReservation', {'room_id': rooms[101]['id']}, mobile1)
check('room 101 is booked', res.get('result') == 'success', res)
pwd = last_code(mobile1)
check('the text message of the code is in the log', pwd is not None)
if pwd:
    code, g = call('POST', 'reservations/login', {'mobile': mobile1, 'password': pwd})
    check('the guest logs in (room 101)', g.get('code') == 1, g)
    if g.get('token'):
        code, t = call('POST', 'reservations/guestFirebaseToken', {}, g['token'])
        check('the guest gets a Firebase token', t.get('result') == 'success', t)
        if t.get('token'):
            rooms_claim = [str(k) for k in claims(t['token'])['rooms']]
            check('the token names room 101 only', rooms_claim == ['101', 'R101', 'S101'], rooms_claim)

# the whole suite
code, res = book('reservations/addSuiteReservation', {'suite_id': suites[0]['id']}, mobile2)
check('suite 450 is booked as a whole', res.get('result') == 'success', res)
pwd = last_code(mobile2)
if pwd:
    code, g = call('POST', 'reservations/login', {'mobile': mobile2, 'password': pwd})
    check('the guest of the suite logs in', g.get('code') == 1, g)
    check('he has the rooms 401 and 402 and the suite', sorted(r['RoomNumber'] for r in g.get('rooms', [])) == [401, 402] and (g.get('suite') or {}).get('SuiteNumber') == 450, g.get('rooms'))
    if g.get('token'):
        code, t = call('POST', 'reservations/guestFirebaseToken', {}, g['token'])
        if t.get('token'):
            rooms_claim = [str(k) for k in claims(t['token'])['rooms']]
            check('the token has Suite450 and S450 and the rooms, but not 450 alone', 'Suite450' in rooms_claim and 'S450' in rooms_claim and '401' in rooms_claim and '450' not in rooms_claim, rooms_claim)
else:
    check('the text message of the suite guest is in the log', False)

print('\nPROBLEMS: %d' % problems if problems else '\nALL GOOD')
sys.exit(1 if problems else 0)
