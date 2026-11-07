# The test copy of GRMS (staging)

A full copy to test everything on this computer, without touching the real hotels. Not for production.

| What | Where |
|---|---|
| Server (API) | http://127.0.0.1:8000, database `grms_staging` (never `grms`) |
| Hotel | code `staging`, node `staging` in the Firebase database of the project |
| Reception | http://localhost:4203 (a build of `GRMS Front`, config in `www/reception/assets/config.json`) |
| Guest app | http://localhost:4204 (a build of `GRMS Guest Front`) |
| Dashboard of the operators | http://localhost:4205 (a build of `GRMS Admin`, config in `www/admin/browser/config.json`) |
| Android apps | `apk/installer-debug.apk`, `apk/controller-debug.apk`, `apk/housekeeping-debug.apk` (they point to `http://localhost:8000`; run `adb reverse tcp:8000 tcp:8000`) |

The three Android apps have the same application id (`com.ratco.checkin`): one device runs one of them at a time (install the one to test with `adb install -r`; to change the role uninstall first when the signature differs).

## Commands (PowerShell, in this folder)

    .\staging.ps1 setup     once: database, hotel, administrator, operator, rooms, suite, employees, restaurant, central installer
    .\staging.ps1 start     start the server and the two static sites (the server of port 8000 is stopped first)
    .\staging.ps1 stop      stop the server
    .\staging.ps1 status
    python smoke_staging.py a walk through the API: booking of a room and of the whole suite, guest login, Firebase token

No text message goes out of the test copy: the text (the password of a reservation) is written in `storage/logs/laravel.log` as `SMS (not sent) to ...`.

## The accounts

In `secrets.txt` (this folder, local only). Hotel code `staging`; administrator 9001; Reception 8001, Cleanup 5001, Service 5002, Laundry 5003, Restaurant 6001, Installer 7001 (one password); the operator of the dashboard; the central installer `stagingins` (the first login sets up the authenticator app); the enrollment secret for tablets and control devices.

## The hotel

Building "Main Tower" with 4 floors and the rooms 101-104, 201-204, 301-304, 401-404; the suite 450 is made of the rooms 401 and 402; a restaurant with a menu and a meal; the guest app is on.

## What cannot be tested here

The smart devices: the hotel has no Tuya account and there are no devices, so the installer app stops at "the smart home account is not set up" (it still shows the control devices, the audit and the dashboard), and the control device cannot start the devices. To test them, add the Tuya account of a test hotel in the dashboard (Accounts of the smart devices) and put real devices in it.

## A first round of tests

1. Dashboard: log in as the operator, open the hotel, see the numbers, the installers page (`stagingins`) and the audit.
2. Reception (4203): log in 8001 (or 9001), book the room 102 and the suite 450, read the text of the code in the log, check out.
3. Guest (4204): log in with the mobile and the code; for the suite see the tabs of the suite and of the rooms 401 and 402.
4. Installer app: log in as `stagingins` (user name + password + the code of an authenticator app), choose the hotel; or as the hotel employee 7001 with the hotel code. See the rooms and the suite card.
5. Control device app: pair it with the enrollment secret; see the heartbeat in the monitoring page of the reception.
6. Housekeeping app: log in 5001, see the rooms to clean after a check-out, finish a cleaning.
7. The check-in mood: turn it on for the hotel in the dashboard, book a room, read the steps in the events log of the control device.
