import { Component, OnDestroy } from '@angular/core';
import { Router } from '@angular/router';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import firebase from 'firebase/compat/app';
import 'firebase/compat/database';
import { Subscription } from 'rxjs';
import { AppComponent } from '../app.component';

interface MonitorRow {
  time: number
  room: number
  device: string
  kind: string
  category: string
  scenario: string
  message: string
  result: string
}

// The page of the monitoring: the reception chooses the devices or the scenarios to follow and for how long; the control device copies their events to the database
// only while it is on (it always keeps all of them on itself). The copies are read here.
@Component({
  selector: 'app-device-monitor',
  templateUrl: './device-monitor.component.html',
  styleUrls: ['./device-monitor.component.css']
})
export class DeviceMonitorComponent implements OnDestroy {

  DarkColor: string
  hotelPath: string

  kindOptions = [
    { key: 'door', label: 'Door sensor', checked: false },
    { key: 'window', label: 'Window sensor', checked: false },
    { key: 'motion', label: 'Motion sensor', checked: false },
    { key: 'lock', label: 'Door lock', checked: false },
    { key: 'power', label: 'Power module', checked: false },
    { key: 'ac', label: 'Air conditioner', checked: false },
    { key: 'light', label: 'Light switches', checked: false },
    { key: 'service', label: 'Service switches', checked: false },
    { key: 'curtain', label: 'Curtains / shutters', checked: false },
    { key: 'connection', label: 'Connection (online / offline)', checked: false },
  ]
  scenarioOptions = [
    { key: 'power', label: 'Power scenario (door, motion, power module)', checked: false },
    { key: 'ac', label: 'AC scenario (door, motion, air conditioner)', checked: false },
    { key: 'presence', label: 'Presence check (door, motion)', checked: false },
  ]
  system = false
  roomsText = ''
  minutes = 60
  durations = [
    { value: 15, label: '15 minutes' },
    { value: 60, label: '1 hour' },
    { value: 360, label: '6 hours' },
    { value: 1440, label: '24 hours' },
  ]

  active = false
  remaining = ''
  private until = 0

  rows: MonitorRow[] = []
  view: MonitorRow[] = []
  filter = { room: '', kind: '', scenario: '', failed: false, text: '' }

  // the control devices and what the reception can ask of them
  controllers: any[] = []
  commands = [
    { type: 'run_test', label: 'Run the test of the events now', confirm: false },
    { type: 'reregister_listeners', label: 'Register the listeners again', confirm: false },
    { type: 'renew_login', label: 'Renew the smart home login', confirm: false },
    { type: 'reload_devices', label: 'Load the devices again', confirm: true },
    { type: 'restart_app', label: 'Restart the app', confirm: true },
  ]

  private subs: Subscription[] = []
  private timer: any = null

  constructor(private db: AngularFireDatabase, private router: Router) {
    this.DarkColor = AppComponent.DarkColor
    this.hotelPath = '/' + localStorage.getItem('Hotel')
    this.subs.push(this.db.object<any>(this.hotelPath + '/Monitoring').valueChanges().subscribe(config => this.showConfig(config)))
    this.subs.push(this.db.list<MonitorRow>(this.hotelPath + '/EventLog', ref => ref.orderByChild('time').limitToLast(500)).valueChanges().subscribe(rows => {
      this.rows = rows.slice().sort((a, b) => b.time - a.time)
      this.applyFilter()
    }))
    this.subs.push(this.db.list<any>(this.hotelPath + '/ServerDevices').valueChanges().subscribe(list => {
      this.controllers = (list || []).filter(c => c && c.name)
    }))
    this.timer = setInterval(() => this.updateRemaining(), 15 * 1000)
  }

  ngOnDestroy() {
    this.subs.forEach(s => s.unsubscribe())
    if (this.timer != null) {
      clearInterval(this.timer)
    }
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  // what the control device was asked for is shown (the boxes follow it while it is on)
  private showConfig(config: any) {
    if (config != null && config.enabled && config.startedAt && config.minutes) {
      this.until = config.startedAt + config.minutes * 60 * 1000
      this.kindOptions.forEach(k => k.checked = !!(config.kinds && config.kinds[k.key]))
      this.scenarioOptions.forEach(s => s.checked = !!(config.scenarios && config.scenarios[s.key]))
      this.system = !!config.system
      this.roomsText = config.rooms && config.rooms != 'all' ? config.rooms : ''
      this.minutes = config.minutes
    }
    else {
      this.until = 0
    }
    this.updateRemaining()
  }

  private updateRemaining() {
    let left = this.until - Date.now()
    this.active = this.until > 0 && left > 0
    if (this.active) {
      let minutes = Math.ceil(left / 60000)
      this.remaining = minutes >= 60 ? Math.floor(minutes / 60) + ' h ' + (minutes % 60) + ' min' : minutes + ' min'
    }
    else {
      this.remaining = ''
    }
  }

  get nothingChosen(): boolean {
    return !this.kindOptions.some(k => k.checked) && !this.scenarioOptions.some(s => s.checked) && !this.system
  }

  start() {
    let kinds: any = {}
    this.kindOptions.filter(k => k.checked).forEach(k => kinds[k.key] = true)
    let scenarios: any = {}
    this.scenarioOptions.filter(s => s.checked).forEach(s => scenarios[s.key] = true)
    this.db.object(this.hotelPath + '/Monitoring').set({
      enabled: true,
      minutes: Number(this.minutes),
      startedAt: firebase.database.ServerValue.TIMESTAMP,
      kinds: kinds,
      scenarios: scenarios,
      system: this.system,
      rooms: this.roomsText.trim() == '' ? 'all' : this.roomsText.trim()
    })
  }

  stop() {
    this.db.object(this.hotelPath + '/Monitoring').update({ enabled: false })
  }

  isRunning(c: any): boolean {
    return c && c.working && (Date.now() - c.working) < 2 * 60 * 1000
  }

  sendCommand(c: any, cmd: any) {
    if (cmd.confirm && !window.confirm(cmd.label + ' on ' + c.name + '?')) {
      return
    }
    let u = AppComponent.theUser
    this.db.object(this.hotelPath + '/ServerDevices/' + c.name + '/command').set({
      type: cmd.type,
      at: firebase.database.ServerValue.TIMESTAMP,
      by: 'reception:' + (u && u.name ? u.name : '')
    })
  }

  clearEvents() {
    this.db.object(this.hotelPath + '/EventLog').remove()
  }

  applyFilter() {
    let f = this.filter
    let text = f.text.trim().toLowerCase()
    let room = f.room.trim()
    this.view = this.rows.filter(r =>
      (room == '' || String(r.room) == room) &&
      (f.kind == '' || r.kind == f.kind || r.category == f.kind) &&
      (f.scenario == '' || r.scenario == f.scenario) &&
      (!f.failed || r.result == 'failed') &&
      (text == '' || (r.message + ' ' + r.device).toLowerCase().includes(text)))
  }

  resultColor(r: MonitorRow) {
    return r.result == 'failed' ? '#c0392b' : (r.result == 'ok' ? '#2e8b57' : 'inherit')
  }
}
