"""Books a free room of the test copy for a guest and prints the mobile and the code to log in to the guest app (the code is read from the log: no text message is sent)."""
import re
import time

import requests

H = {'X-Hotel': 'staging', 'Accept': 'application/json'}
B = 'http://127.0.0.1:8000/api/'
t = requests.post(B + 'users/login', data={'job_number': 8001, 'password': 'Staging-12345'}, headers=H).json()['my_token']
A = dict(H, Authorization='Bearer ' + t)
rooms = {r['RoomNumber']: r for r in requests.get(B + 'roomsManagement/getRooms', headers=A).json()}
free = [n for n, r in sorted(rooms.items()) if r['roomStatus'] == 1 and not r['ReservationNumber'] and not r['SuiteNumber']]
n = free[0]
mob = '05044' + str(int(time.time()))[-5:]
c = requests.post(B + 'reservations/addClient', data={'first_name': 'Owner', 'last_name': 'Test', 'mobile': mob, 'email': 'o@example.test', 'id_type': 'ID', 'id_number': '66' + mob}, headers=A).json()
r = requests.post(B + 'reservations/addRoomReservation', data={'room_id': rooms[n]['id'], 'first_name': 'Owner', 'last_name': 'Test', 'mobile': mob, 'email': 'o@example.test', 'id_type': 'ID',
                  'id_number': '66' + mob, 'start_date': time.strftime('%Y-%m-%d'), 'nights': 3, 'multi_rooms': 0, 'add_rooms_ids': 0, 'client_id': c['insertedRow']['id'], 'guest_control': 1}, headers=A).json()
time.sleep(1)
log = open('D:/CheckinBooking/GRMS Back/storage/logs/laravel.log', encoding='utf-8', errors='ignore').read()
code = re.findall(r'SMS \(not sent\) to ' + mob + r'[^\n]*?(\d{6})', log)[-1]
print('room', n, r.get('result'), '| guest mobile', mob, '| code', code)
