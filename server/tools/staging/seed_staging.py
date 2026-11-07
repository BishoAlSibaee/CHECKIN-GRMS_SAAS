"""Fills the hotel "staging" of the test copy through the API of the server (so the seeding is a test of the API too). Run by  staging.ps1 setup."""
import sys

import requests

BASE = 'http://127.0.0.1:8000/api/'
PASSWORD = 'Staging-12345'
H = {'X-Hotel': 'staging', 'Accept': 'application/json'}
s = requests.Session()
problems = 0
PNG = bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d49444154789c6360000002000001e221bc330000000049454e44ae426082')


def call(verb, path, data=None, files=None, headers=None):
    r = s.request(verb, BASE + path, data=data or {}, files=files, headers=headers or H, timeout=120)
    try:
        return r.status_code, r.json()
    except Exception:
        return r.status_code, r.text[:200]


def ok(label, res, key='result'):
    global problems
    code, body = res
    good = code == 200 and isinstance(body, dict) and body.get(key) in ('success', 1, True)
    print(('  ok   ' if good else '  FAIL ') + label + ('' if good else '   ' + str(body)[:300]))
    if not good:
        problems += 1
    return body


code, login = call('POST', 'users/login', {'job_number': 9001, 'password': PASSWORD})
if code != 200 or login.get('result') != 'success':
    sys.exit('the administrator could not log in: ' + str(login))
H['Authorization'] = 'Bearer ' + login['my_token']

ok('building with 4 floors', call('POST', 'roomsManagement/addbuilding', {'building_number': 1, 'building_name': 'Main Tower', 'floors_number': 4}))
building = call('GET', 'roomsManagement/getbuildings')[1][0]
for f in building['floors']:
    ok('rooms of floor %s' % f['floorNumber'], call('POST', 'roomsManagement/addfloorrooms', {'BuildingId': building['id'], 'FloorId': f['id'], 'Rooms': 4, 'start': f['floorNumber'] * 100 + 1}))
for t in ('Standard', 'Deluxe', 'Suite'):
    ok('room type ' + t, call('POST', 'roomsManagement/addRoomType', {'room_type': t}))

# a suite (the rooms 401 and 402 together; the number of the suite, 450, is not the number of a room)
rooms = {r['RoomNumber']: r for r in call('GET', 'roomsManagement/getRooms')[1]}
floor4 = [f for f in building['floors'] if f['floorNumber'] == 4][0]
ok('suite 450 (rooms 401 and 402)', call('POST', 'roomsManagement/addSuite', {'suite_number': 450, 'building_id': building['id'], 'floor_id': floor4['id'], 'room_ids': '%d-%d' % (rooms[401]['id'], rooms[402]['id'])}))

# the guest app is on (the guest gets the code of his reservation by text message; in the test copy the text is written in storage/logs/laravel.log, not sent)
ok('guest app on', call('POST', 'reservations/setGuestAppActive', {'new_status': 1}), 'result')

# the employees of every department (the same password)
for name, job, dep in (('Reception One', 8001, 'Reception'), ('Cleaner One', 5001, 'Cleanup'), ('Service One', 5002, 'Service'), ('Laundry One', 5003, 'Laundry'),
                       ('Restaurant One', 6001, 'Restaurant'), ('Installer One', 7001, 'Installer')):
    ok('employee %s (%s)' % (name, dep), call('POST', 'users/addUser', {'name': name, 'job_number': job, 'password': PASSWORD, 'department': dep, 'mobile': '5000%05d' % job}))

# a restaurant with a menu and a meal
for n in ('Restaurant', 'CoffeeShop', 'Laundry'):
    call('POST', 'facilitys/addfacilitytype', {'name': n})
types = {t['Name']: t['id'] for t in call('GET', 'facilitys/getfacilitytypes')[1]}
ok('facility Main Restaurant', call('POST', 'facilitys/addfacility', {'type_id': types['Restaurant'], 'type_name': 'Restaurant', 'name': 'Main Restaurant', 'control': 0}, files={'photo': ('r.png', PNG, 'image/png')}))
facs = {f['Name']: f['id'] for f in call('GET', 'facilitys/getfacilitys')[1]}
ok('menu Breakfast', call('POST', 'facilitys/addRestaurantMenu', {'english_name': 'Breakfast', 'arabic_name': 'breakfast', 'facility_id': facs['Main Restaurant']}, files={'image': ('b.png', PNG, 'image/png')}))
menu = call('POST', 'facilitys/getRestaurantMenues', {'facility_id': facs['Main Restaurant']})[1]['menues'][0]
ok('meal Omelette', call('POST', 'facilitys/addRestaurantMenuMeal', {'facility_id': facs['Main Restaurant'], 'menue_id': menu['id'], 'name': 'Omelette', 'description': 'Eggs', 'price': 12}, files={'image': ('o.png', PNG, 'image/png')}))

# the dashboard: a central installer who has the hotel
code, op = call('POST', 'admin/login', {'email': 'staging@example.test', 'password': 'Staging-Operator-12345'}, headers={'Accept': 'application/json'})
if code == 200 and op.get('token'):
    A = {'Accept': 'application/json', 'Authorization': 'Bearer ' + op['token']}
    made = ok('central installer "stagingins"', call('POST', 'admin/installers', {'name': 'Staging Installer', 'username': 'stagingins'}, headers=A))
    hotels = call('GET', 'admin/hotels', headers=A)[1]['hotels']
    hid = [h['id'] for h in hotels if h['slug'] == 'staging'][0]
    ok('the hotel is given to him', call('POST', 'admin/installers/%d/hotels' % made['installer']['id'], {'hotel_ids[]': [hid]}, headers=A))
    print('  password of stagingins (shown once): ' + made['password'])
else:
    print('  FAIL the operator could not log in: ' + str(op)[:200])
    problems += 1

print('\nREADY' if not problems else '\nPROBLEMS: %d' % problems)
print('hotel code: staging   administrator 9001 / %s   other staff: 8001 Reception, 5001 Cleanup, 5002 Service, 5003 Laundry, 6001 Restaurant, 7001 Installer (same password)' % PASSWORD)
print('operator: staging@example.test / Staging-Operator-12345 (dashboard)')
