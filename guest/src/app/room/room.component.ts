import { Component, Input, OnDestroy, ViewChild } from '@angular/core';
import { AppComponent } from '../app.component';
import { HttpClient } from '@angular/common/http';
import { ROOMCLASS } from '../ROOMCLASS';
import { Dialog } from '@angular/cdk/dialog';
import { MessageDialogComponent } from '../message-dialog/message-dialog.component';
import { ZigbeeLock } from '../ZigbeeLock';
import { AngularFireModule } from '@angular/fire/compat';
import { AngularFireDatabase, AngularFireObject } from '@angular/fire/compat/database';
import { MatDialog, MatDialogConfig, MatDialogRef } from '@angular/material/dialog';
import { SWITCH } from '../SWITCH';
import { TmplAstRecursiveVisitor } from '@angular/compiler';
import { ThemePalette } from '@angular/material/core';
import { SERVICE_SWITCH } from '../SERVICE_SWITCH';
import { RoomPageComponent } from '../room-page/room-page.component';
import { FACILITY } from '../FACILITY';
import { Route, Router } from '@angular/router';
import { ConfermationDialogComponent } from '../confermation-dialog/confermation-dialog.component';
import { RoomServiceDialogComponent } from '../room-service-dialog/room-service-dialog.component';
import { fromEvent, Subscription } from 'rxjs';
import { NavService, Section } from '../nav.service';
import { MatTab, MatTabChangeEvent, MatTabGroup } from '@angular/material/tabs';
import { MatIcon } from '@angular/material/icon'
import { Texts } from '../Texts';
import { ClientMessageDialogComponent } from '../client-message-dialog/client-message-dialog.component';
import { environment } from '../../enviroments/environment.prod';
import { CommonModule } from '@angular/common';
import { initializeApp, provideFirebaseApp } from '@angular/fire/app';
import { MatTabsModule } from '@angular/material/tabs';
import { ORDER_ITEM } from '../ORDER_ITEM';
import { AssistantDialogComponent, AssistantDevice } from '../assistant-dialog/assistant-dialog.component';



@Component({
  selector: 'app-room',
  templateUrl: './room.component.html',
  styleUrls: ['./room.component.css'],
  standalone: true,
  exportAs: 'RoomComponent',
  imports: [MatTabGroup, MatTab, MatIcon, CommonModule, MatTabsModule],
})

export class RoomComponent implements OnDestroy {

  @Input() data: any
  ROOM: ROOMCLASS | any
  LockImage: string = "lock"
  ParkingImage: string = "parking"
  lockBgHidden = true
  lightsVisible = false
  ShutterVisible = false
  acVisible = false
  Switch1: SWITCH = new SWITCH("Switch1")
  Switch2: SWITCH = new SWITCH("Switch2")
  Switch3: SWITCH = new SWITCH("Switch3")
  Switch4: SWITCH = new SWITCH("Switch4")
  Switch5: SWITCH = new SWITCH("Switch5")
  Switch6: SWITCH = new SWITCH("Switch6")
  Switch7: SWITCH = new SWITCH("Switch7")
  Switch8: SWITCH = new SWITCH("Switch8")
  serviceLight: SWITCH = new SWITCH("ServiceSwitch")
  SwitchShutter: SWITCH = new SWITCH("Shutter1")
  SWITCHEs: SWITCH[] = [this.Switch1, this.Switch2, this.Switch3, this.Switch4]
  ButtonOn = "linear-gradient(-30deg, rgb(216, 216, 216),rgb(255, 240, 240),rgb(216, 216, 216))"
  ButtonOff = "linear-gradient(-30deg,#001e3d,#8397ac,#001e3d)"
  ButtonStatus = this.ButtonOff
  PowerACOn = "ac_on.png"
  PowerACOff = "ac_off.png"
  PowerACStatus = this.PowerACOff
  FanACLow = "low_fan.png"
  FanACMed = "med_fan.png"
  FanACHigh = "high_fan.png"
  FanACAuto = "auto_fan.png"
  FanACStatus = this.FanACLow
  CleanupRef: any
  CleanupValue: number = 0
  LaundryRef: any
  LaundryValue: number = 0
  DNDRef: any
  DNDValue: number = 0
  CheckoutRef: any
  CheckoutValue: number = 0
  SOSRef: any
  SOSValue: number = 0
  RoomServiceRef: any
  RoomServiceValue: number = 0
  RoomServiceTextRef: any
  static RestaurantRef: any
  RestaurantValue = 0
  RoomStatusRef: any
  //LockRef: any
  LockVisible = false
  ParkingVisible = false
  curtainVisible = false
  S1B1: any
  S1B2: any
  S1B3: any
  S1B4: any
  S2B1: any
  S2B2: any
  S2B3: any
  S2B4: any
  S3B1: any
  S3B2: any
  S3B3: any
  S3B4: any
  S4B1: any
  S4B2: any
  S4B3: any
  S4B4: any
  S5B1: any
  S5B2: any
  S5B3: any
  S5B4: any
  S6B1: any
  S6B2: any
  S6B3: any
  S6B4: any
  S7B1: any
  S7B2: any
  S7B3: any
  S7B4: any
  S8B1: any
  S8B2: any
  S8B3: any
  S8B4: any
  ShOn: any
  ShOff: any
  ServiceLightRe: any
  LockIdRef: any
  ElevatorsRef:any = []
  ParkingsRef:any = []
  curtainRef: AngularFireObject<any> | null = null
  ButtonsNames: any
  ClientMessage: any
  ACCurrentTemp: any
  ACCurrentTempValue: number = 0
  ACOffOrOn = false
  ACPower: any
  ACPowerValue: number = 0
  ACPowerVisible = false
  ACSetTemp: any
  ACSetTempValue: number = 0
  ACSetTempVisible = false
  ACTempLength: number = 2
  ACFan: any
  ACFanValue: string = ""
  ACFanVisible = false
  SetTemp: string = ""
  CurrentTemp: string = "22"
  tabColor: ThemePalette = 'primary'
  xxx: ThemePalette = 'primary'
  ServiceSwitch: SERVICE_SWITCH = new SERVICE_SWITCH("0", "0", "0", "0", "0")
  restaurantVisible: boolean
  Restaurants: FACILITY[]
  xx = 0
  ClientMessageDialog: MatDialogRef<ClientMessageDialogComponent> | null = null

  cleanupVisible = false
  laundryVisible = false
  dndVisible = false
  checkoutVisible = false
  roomServiceVisible = false
  sosVisible = false
  restaurantVisibleIcon = false

  ParkingsIds: string[] = []
  parkings = AppComponent.Parkings

  texts
  static door = ""
  static services = ""
  static lights = ""
  static ac = ""
  static restaurants = ""
  static sos = ""
  static dnd = ""
  static cleanup = ""
  static laundry = ""
  static roomService = ""
  static checkout = ""
  static curtain = ""
  static shutter = ""

  lockID: string = ""

  // ---- the Navy & Gold controls: the state of each control is a property, the template shows it by a class ----
  lockState: 'locked' | 'unlocking' | 'unlocked' = 'locked'
  parkingState: string[] = []
  curtainState = ''
  readonly acMin = 16
  readonly acMax = 34

  // the bottom navigation of the page (nav.service) decides which tab of the room is shown: the controls, the services or the restaurants
  @ViewChild(MatTabGroup) tabGroup?: MatTabGroup
  section: Section = 'room'
  private navSubs: Subscription[] = []

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private db: AngularFireDatabase,
      private router: Router,
      private nav: NavService,
    ) {
    this.ServiceSwitch = AppComponent.ServiceSwitch
    this.restaurantVisible = AppComponent.restaurantVisible
    this.Restaurants = AppComponent.Restaurants
    this.texts = new Texts()
    this.setLanguage()
  }

  async ngOnInit() {
    this.ROOM = this.data
    // this.LockRef = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + "Lock/1")
    this.CleanupRef = this.db.object(this.roomNode() + "/Cleanup")
    this.LaundryRef = this.db.object(this.roomNode() + "/Laundry")
    this.DNDRef = this.db.object(this.roomNode() + "/DND")
    this.CheckoutRef = this.db.object(this.roomNode() + "/Checkout")
    this.RoomServiceRef = this.db.object(this.roomNode() + "/RoomService")
    this.RoomServiceTextRef = this.db.object(this.roomNode() + "/RoomServiceText")
    this.SOSRef = this.db.object(this.roomNode() + "/SOS")
    this.ButtonsNames = this.db.object(this.roomNode() + "/Buttons")
    RoomComponent.RestaurantRef = this.db.object(this.roomNode() + "/Restaurant")
    this.RoomStatusRef = this.db.object(this.roomNode() + "/roomStatus")
    this.S1B1 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch1.name + "/1")
    this.S1B2 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch1.name + "/2")
    this.S1B3 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch1.name + "/3")
    this.S1B4 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch1.name + "/4")
    this.S2B1 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch2.name + "/1")
    this.S2B2 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch2.name + "/2")
    this.S2B3 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch2.name + "/3")
    this.S2B4 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch2.name + "/4")
    this.S3B1 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch3.name + "/1")
    this.S3B2 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch3.name + "/2")
    this.S3B3 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch3.name + "/3")
    this.S3B4 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch3.name + "/4")
    this.S4B1 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch4.name + "/1")
    this.S4B2 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch4.name + "/2")
    this.S4B3 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch4.name + "/3")
    this.S4B4 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch4.name + "/4")
    this.S5B1 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch5.name + "/1")
    this.S5B2 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch5.name + "/2")
    this.S5B3 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch5.name + "/3")
    this.S5B4 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch5.name + "/4")
    this.S6B1 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch6.name + "/1")
    this.S6B2 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch6.name + "/2")
    this.S6B3 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch6.name + "/3")
    this.S6B4 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch6.name + "/4")
    this.S7B1 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch7.name + "/1")
    this.S7B2 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch7.name + "/2")
    this.S7B3 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch7.name + "/3")
    this.S7B4 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch7.name + "/4")
    this.S8B1 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch8.name + "/1")
    this.S8B2 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch8.name + "/2")
    this.S8B3 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch8.name + "/3")
    this.S8B4 = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.Switch8.name + "/4")
    if (this.ServiceSwitch.light != null) {
      this.ServiceLightRe = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.serviceLight.name + "/" + this.ServiceSwitch.light)
    }
    this.ShOn = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.SwitchShutter.name + "/1")
    this.ShOff = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + this.SwitchShutter.name + "/2")
    this.ACPower = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + "AC" + "/power")
    this.ACSetTemp = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + "AC" + "/temp")
    this.ACFan = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + "AC" + "/fan")
    this.ACCurrentTemp = this.db.object(this.roomNode() + "/temp")
    this.ClientMessage = this.db.object(this.roomNode() + "/ClientMessage")
    this.curtainRef = this.db.object("/" + AppComponent.Hotel + "/Devices/" + this.devKey() + "/" + this.devKey() + "Curtain/control")
    if (this.ROOM.RoomType == "Suite") {
        this.LockIdRef = this.db.object("/" + AppComponent.Hotel + "/DevicesData/" + this.devKey() + "/" + this.devKey() + "Lock/id")
    }
    else {
        this.LockIdRef = this.db.object("/" + AppComponent.Hotel + "/DevicesData/" + this.devKey() + "/" + this.devKey() + "Lock/id")
    }
    
    for (let e of AppComponent.Elevators) {
      this.ElevatorsRef.push(this.db.object("/" + AppComponent.Hotel + "/DevicesData/Elevator" + e.number + "/B" + e.buildingNumber + "Elevator" + e.number + "Floor"))
    }
    if (AppComponent.Parkings != null && AppComponent.Parkings.length > 0) {
      for (let i=0; i<AppComponent.Parkings.length; i++) {
        let p = AppComponent.Parkings[i];
        this.ParkingsRef.push(this.db.object("/" + AppComponent.Hotel + "/DevicesData/Parking" + p.number + "/B" + p.buildingNumber + "Parking" + p.number + "Barrier"+ (i+1) +"/id"))
      }
      this.ParkingVisible = true
    }
    
  }

  async ngAfterViewInit() {
    await this.setActions()
    this.navSubs.push(this.nav.section$.subscribe(s => setTimeout(() => this.showSection(s))))
    this.navSubs.push(this.nav.concierge$.subscribe(() => {
      if (this.assistantActive() && this.nav.claimConcierge()) {
        this.openAssistant()
      }
    }))
  }

  ngOnDestroy() {
    this.navSubs.forEach(x => x.unsubscribe())
  }

  // the tab that holds a section: the services and the restaurants have their own tab, the rest are the controls of the room
  showSection(section: Section) {
    this.section = section
    const group = this.tabGroup
    if (!group) { return }
    const tabs = (group as any)._tabs ? (group as any)._tabs.toArray() : []
    const services = this.getServices()
    const dining = this.getRestaurants()
    let index = -1
    if (section === 'services') {
      index = tabs.findIndex((t: any) => t.textLabel === services)
    } else if (section === 'dining') {
      index = tabs.findIndex((t: any) => t.textLabel === dining)
    } else {
      const current = tabs[group.selectedIndex || 0]
      if (current && current.textLabel !== services && current.textLabel !== dining) { return }
      index = tabs.findIndex((t: any) => t.textLabel !== services && t.textLabel !== dining)
    }
    if (index >= 0 && group.selectedIndex !== index) {
      group.selectedIndex = index
    }
  }

  // every light button of the room, in one list (the template draws a card for each); the old ids and DOM styles are not needed
  lights(): { id: string, name: string, on: boolean, click: () => void }[] {
    const list: { id: string, name: string, on: boolean, click: () => void }[] = []
    const switches = [this.Switch1, this.Switch2, this.Switch3, this.Switch4, this.Switch5, this.Switch6, this.Switch7, this.Switch8]
    switches.forEach((sw, i) => {
      if (!sw.visible) { return }
      ;[sw.Button1, sw.Button2, sw.Button3, sw.Button4].forEach((b, j) => {
        if (b.visible) {
          list.push({ id: 's' + (i + 1) + 'b' + (j + 1), name: this.lightName(b.name), on: b.value == 1 || b.value == 3, click: () => b.clicked((this as any)['S' + (i + 1) + 'B' + (j + 1)]) })
        }
      })
    })
    if (this.serviceLight.visible && this.serviceLight.Button3.visible) {
      const b = this.serviceLight.Button3
      list.push({ id: 'serviceLight3', name: this.lightName(b.name), on: b.value == 1 || b.value == 3, click: () => b.clicked(this.ServiceLightRe) })
    }
    return list
  }

  // a button that is only a number ("2") is called "Light 2"
  private lightName(name: string): string {
    return /^\d+$/.test(String(name).trim()) ? this.t('lightN') + ' ' + String(name).trim() : name
  }

  shutters(): { id: string, name: string, click: () => void }[] {
    const list: { id: string, name: string, click: () => void }[] = []
    if (this.SwitchShutter.visible) {
      if (this.SwitchShutter.Button1.visible) { list.push({ id: 'shOn', name: this.t('crOpen'), click: () => this.SwitchShutter.Button1.clicked(this.ShOn) }) }
      if (this.SwitchShutter.Button2.visible) { list.push({ id: 'shOff', name: this.t('crClose'), click: () => this.SwitchShutter.Button2.clicked(this.ShOff) }) }
    }
    return list
  }

  // the dial of the air conditioner: 270 degrees, from the lowest to the highest temperature
  acPercent(): number {
    const v = Number(this.ACSetTempValue)
    if (!isFinite(v)) { return 0 }
    return Math.max(0, Math.min(1, (v - this.acMin) / (this.acMax - this.acMin)))
  }

  acArc(from: number, to: number): string {
    const point = (deg: number) => {
      const a = (deg - 90) * Math.PI / 180
      return (100 + 80 * Math.cos(a)).toFixed(2) + ' ' + (100 + 80 * Math.sin(a)).toFixed(2)
    }
    return 'M ' + point(from) + ' A 80 80 0 ' + ((to - from) > 180 ? 1 : 0) + ' 1 ' + point(to)
  }

  trackId(_i: number, x: { id: string }) { return x.id }

  // a text of the page in the language of the guest
  t(key: string): string { return this.texts.getText(key, AppComponent.language) }

  // how many of the six services are on (the chip of the page)
  activeServices(): number {
    return [this.cleanupVisible, this.laundryVisible, this.dndVisible, this.checkoutVisible, this.roomServiceVisible, this.sosVisible].filter(x => x).length
  }

  tabSelectChanged(event: MatTabChangeEvent) {
    let tab = event.tab.textLabel
    switch (tab) {
      case this.texts.getText("door", AppComponent.language):
        this.getLockId()
        break
      case this.texts.getText("services", AppComponent.language):
        this.setServiceSwitch()
        break
      case this.texts.getText("lights", AppComponent.language):
        this.setLightSwitches()
        break
      case this.texts.getText("curtain", AppComponent.language):
        this.setCurtain()
        break
      case this.texts.getText("ac", AppComponent.language):
        this.setAcButtons()
        break
      case this.texts.getText("restaurants", AppComponent.language):
      case this.texts.getText("shutter", AppComponent.language):

        break
    }
  }

  // async setLock() {
  //   await this.LockRef.valueChanges().subscribe((result: number) => {
  //     if (result == null) {
  //       this.LockVisible = false
  //     }
  //     else {
  //       this.LockVisible = true
  //     }
  //   })
  // }

  async setLightSwitches() {
    await this.S1B1.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch1.Button1.visible = false
      }
      else {
        this.Switch1.Button1.visible = true
        this.Switch1.Button1.value = result
      }
      this.checkSwitch1Visibility()
    })
    await this.S1B2.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch1.Button2.visible = false
      }
      else {
        this.Switch1.Button2.visible = true
        this.Switch1.Button2.value = result
      }
      this.checkSwitch1Visibility()
    })
    await this.S1B3.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch1.Button3.visible = false
      }
      else {
        this.Switch1.Button3.visible = true
        this.Switch1.Button3.value = result
      }
      this.checkSwitch1Visibility()
    })
    await this.S1B4.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch1.Button4.visible = false
      }
      else {
        this.Switch1.Button4.visible = true
        this.Switch1.Button4.value = result
      }
      this.checkSwitch1Visibility()
    })

    await this.S2B1.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch2.Button1.visible = false
      }
      else {
        this.Switch2.Button1.visible = true
        this.Switch2.Button1.value = result
      }
      this.checkSwitch2Visibility()
    })
    await this.S2B2.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch2.Button2.visible = false
      }
      else {
        this.Switch2.Button2.visible = true
        this.Switch2.Button2.value = result
      }
      this.checkSwitch2Visibility()
    })
    await this.S2B3.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch2.Button3.visible = false
      }
      else {
        this.Switch2.Button3.visible = true
        this.Switch2.Button3.value = result
      }
      this.checkSwitch2Visibility()
    })
    await this.S2B4.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch2.Button4.visible = false
      }
      else {
        this.Switch2.Button4.visible = true
        this.Switch2.Button4.value = result
      }
      this.checkSwitch2Visibility()
    })

    await this.S3B1.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch3.Button1.visible = false
      }
      else {
        this.Switch3.Button1.visible = true
        this.Switch3.Button1.value = result
      }
      this.checkSwitch3Visibility()
    })
    await this.S3B2.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch3.Button2.visible = false
      }
      else {
        this.Switch3.Button2.visible = true
        this.Switch3.Button2.value = result
      }
      this.checkSwitch3Visibility()
    })
    await this.S3B3.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch3.Button3.visible = false
      }
      else {
        this.Switch3.Button3.visible = true
        this.Switch3.Button3.value = result
      }
      this.checkSwitch3Visibility()
    })
    await this.S3B4.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch3.Button4.visible = false
      }
      else {
        this.Switch3.Button4.visible = true
        this.Switch3.Button4.value = result
      }
      this.checkSwitch3Visibility()
    })

    await this.S4B1.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch4.Button1.visible = false
      }
      else {
        this.Switch4.Button1.visible = true
        this.Switch4.Button1.value = result
      }
      this.checkSwitch4Visibility()
    })
    await this.S4B2.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch4.Button2.visible = false
      }
      else {
        this.Switch4.Button2.visible = true
        this.Switch4.Button2.value = result
      }
      this.checkSwitch4Visibility()
    })
    await this.S4B3.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch4.Button3.visible = false
      }
      else {
        this.Switch4.Button3.visible = true
        this.Switch4.Button3.value = result
      }
      this.checkSwitch4Visibility()
    })
    await this.S4B4.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch4.Button4.visible = false
      }
      else {
        this.Switch4.Button4.visible = true
        this.Switch4.Button4.value = result
      }
      this.checkSwitch4Visibility()
    })

    await this.S5B1.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch5.Button1.visible = false
      }
      else {
        this.Switch5.Button1.visible = true
        this.Switch5.Button1.value = result
      }
      this.checkSwitch5Visibility()
    })
    await this.S5B2.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch5.Button2.visible = false
      }
      else {
        this.Switch5.Button2.visible = true
        this.Switch5.Button2.value = result
      }
      this.checkSwitch5Visibility()
    })
    await this.S5B3.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch5.Button3.visible = false
      }
      else {
        this.Switch5.Button3.visible = true
        this.Switch5.Button3.value = result
      }
      this.checkSwitch5Visibility()
    })
    await this.S5B4.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch5.Button4.visible = false
      }
      else {
        this.Switch5.Button4.visible = true
        this.Switch5.Button4.value = result
      }
      this.checkSwitch5Visibility()
    })

    await this.S6B1.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch6.Button1.visible = false
      }
      else {
        this.Switch6.Button1.visible = true
        this.Switch6.Button1.value = result
      }
      this.checkSwitch6Visibility()
    })
    await this.S6B2.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch6.Button2.visible = false
      }
      else {
        this.Switch6.Button2.visible = true
        this.Switch6.Button2.value = result
      }
      this.checkSwitch6Visibility()
    })
    await this.S6B3.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch6.Button3.visible = false
      }
      else {
        this.Switch6.Button3.visible = true
        this.Switch6.Button3.value = result
      }
      this.checkSwitch6Visibility()
    })
    await this.S6B4.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch6.Button4.visible = false
      }
      else {
        this.Switch6.Button4.visible = true
        this.Switch6.Button4.value = result
      }
      this.checkSwitch6Visibility()
    })

    await this.S7B1.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch7.Button1.visible = false
      }
      else {
        this.Switch7.Button1.visible = true
        this.Switch7.Button1.value = result
      }
      this.checkSwitch7Visibility()
    })
    await this.S7B2.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch7.Button2.visible = false
      }
      else {
        this.Switch7.Button2.visible = true
        this.Switch7.Button2.value = result
      }
      this.checkSwitch7Visibility()
    })
    await this.S7B3.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch7.Button3.visible = false
      }
      else {
        this.Switch7.Button3.visible = true
        this.Switch7.Button3.value = result
      }
      this.checkSwitch7Visibility()
    })
    await this.S7B4.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch7.Button4.visible = false
      }
      else {
        this.Switch7.Button4.visible = true
        this.Switch7.Button4.value = result
      }
      this.checkSwitch7Visibility()
    })

    await this.S8B1.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch8.Button1.visible = false
      }
      else {
        this.Switch8.Button1.visible = true
        this.Switch8.Button1.value = result
      }
      this.checkSwitch8Visibility()
    })
    await this.S8B2.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch8.Button2.visible = false
      }
      else {
        this.Switch8.Button2.visible = true
        this.Switch8.Button2.value = result
      }
      this.checkSwitch8Visibility()
    })
    await this.S8B3.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch8.Button3.visible = false
      }
      else {
        this.Switch8.Button3.visible = true
        this.Switch8.Button3.value = result
      }
      this.checkSwitch8Visibility()
    })
    await this.S8B4.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.Switch8.Button4.visible = false
      }
      else {
        this.Switch8.Button4.visible = true
        this.Switch8.Button4.value = result
      }
      this.checkSwitch8Visibility()
    })

    await this.ShOn.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.SwitchShutter.Button1.visible = true
        this.SwitchShutter.Button1.value = result
        this.checkSwitchShutterVisibility()
      } else {
        this.SwitchShutter.Button1.visible = false

      }
    })
    await this.ShOff.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.SwitchShutter.Button2.visible = true
        this.SwitchShutter.Button2.value = result
      } else {
        this.SwitchShutter.Button2.visible = false
      }
      this.checkSwitchShutterVisibility()
    })

    await this.ServiceLightRe.valueChanges().subscribe((result: number) => {
      if (result == null) {
        if (this.ServiceSwitch.light != null) {
          switch (this.ServiceSwitch.light) {
            case 1:
              this.serviceLight.Button1.visible = false
              break
            case 2:
              this.serviceLight.Button2.visible = false
              break
            case 3:
              this.serviceLight.Button3.visible = false
              break
            case 4:
              this.serviceLight.Button4.visible = false
              break
          }
        }
      }
      else {
        if (this.ServiceSwitch.light != null) {
          switch (this.ServiceSwitch.light) {
            case 1:
              this.serviceLight.Button1.visible = true
              this.serviceLight.Button1.value = result
              break
            case 2:
              this.serviceLight.Button2.visible = true
              this.serviceLight.Button2.value = result
              break
            case 3:
              this.serviceLight.Button3.visible = true
              this.serviceLight.Button3.value = result
              break
            case 4:
              this.serviceLight.Button4.visible = true
              this.serviceLight.Button4.value = result
              break
          }
        }
      }
      this.checkServiceLightVisibility()
    })
  }

  async setAcButtons() {
    await this.ACPower.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.ACPowerVisible = false
      }
      else {
        this.ACPowerVisible = true
        this.ACPowerValue = result
        if (this.ACPowerValue == 0 || this.ACPowerValue == 2) {
          this.PowerACStatus = this.PowerACOff
          this.ACOffOrOn = false
        }
        else {
          this.PowerACStatus = this.PowerACOn
          this.ACOffOrOn = true
        }
      }
      this.setAcVisibility()
    })
    await this.ACSetTemp.valueChanges().subscribe((result: number) => {
      if (result == null) {
        this.ACSetTempVisible = false
      }
      else {
        this.ACSetTempVisible = true
        this.ACTempLength = result.toString().length
        if (result.toString().length == 2) {
          this.SetTemp = result.toString()
          this.ACSetTempValue = result
        }
        else if (result.toString().length == 3) {
          this.SetTemp = (result * 0.1).toString()
          this.ACSetTempValue = result * 0.1
        }
      }
      this.setAcVisibility()
    })
    await this.ACFan.valueChanges().subscribe((result: string) => {
      if (result == null) {
        this.ACFanVisible = false
      }
      else {
        this.ACFanValue = result
        this.ACFanVisible = true
        let im = document.getElementById("fanImage")
        if (result == "low" || result == "Low" || result == "LOW" || result == "0") {
          this.FanACStatus = this.FanACLow
        }
        else if (result == "med" || result == "Med" || result == "MED" || result == "1") {
          this.FanACStatus = this.FanACMed
        }
        else if (result == "high" || result == "High" || result == "HIGH" || result == "2") {
          this.FanACStatus = this.FanACHigh
        }
        else if (result == "auto" || result == "Auto" || result == "AUTO" || result == "3") {
          this.FanACStatus = this.FanACAuto
        }
      }
      this.setAcVisibility()
    })
    await this.ACCurrentTemp.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.ACCurrentTempValue = result
      }
    })
  }

  async setClientMessage() {
    await this.ClientMessage.valueChanges().subscribe((result: any) => {
      if (result != null && result != undefined && result != "") {
        if (this.ClientMessageDialog == null) {
          let conf = new MatDialogConfig()
          conf.width = "60%"
          conf.data = { "message": result }
          this.ClientMessageDialog = this.dialog.open(ClientMessageDialogComponent, conf)
          this.ClientMessageDialog.afterClosed().subscribe(() => {
            this.ClientMessage.set("")
            this.ClientMessageDialog = null
          })
        }
      }
    })
  }

  // the node of the room in the database of the hotel: <hotel>/Rooms/B1/F2/R201 (a suite: S201)
  // the start of the names of the devices of this room: 101 for a room, Suite301 for a suite (the devices of a suite are kept under Devices/Suite301 and named Suite301<Type>)
  devKey(): string {
    return (this.ROOM.RoomType == "Suite" ? "Suite" : "") + this.ROOM.RoomNumber
  }

  roomNode(): string {
    return "/" + AppComponent.Hotel + "/Rooms/B" + this.ROOM.Building + "/F" + this.ROOM.Floor + "/" + (this.ROOM.RoomType == "Suite" ? "S" : "R") + this.ROOM.RoomNumber
  }

  async getButtonsNames() {
    let S1B1Name = this.db.object(this.roomNode() + "/Buttons/Switch1/1")
    S1B1Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch1.Button1.name = result
        this.Switch1.Button1.visible = true
      }
      else {
        this.Switch1.Button1.visible = false
      }
      this.checkSwitch1Visibility()
    })
    let S1B2Name = this.db.object(this.roomNode() + "/Buttons/Switch1/2")
    S1B2Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch1.Button2.name = result
        this.Switch1.Button2.visible = true
      }
      else {
        this.Switch1.Button2.visible = false
      }
      this.checkSwitch1Visibility()
    })
    let S1B3Name = this.db.object(this.roomNode() + "/Buttons/Switch1/3")
    S1B3Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch1.Button3.name = result
        this.Switch1.Button3.visible = true
      }
      else {
        this.Switch1.Button3.visible = false
      }
      this.checkSwitch1Visibility()
    })
    let S1B4Name = this.db.object(this.roomNode() + "/Buttons/Switch1/4")
    S1B4Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch1.Button4.name = result
        this.Switch1.Button4.visible = true
      }
      else {
        this.Switch1.Button4.visible = false
      }
      this.checkSwitch1Visibility()
    })

    let S2B1Name = this.db.object(this.roomNode() + "/Buttons/Switch2/1")
    S2B1Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch2.Button1.name = result
        this.Switch2.Button1.visible = true
      }
      else {
        this.Switch2.Button1.visible = false
      }
      this.checkSwitch2Visibility()
    })
    let S2B2Name = this.db.object(this.roomNode() + "/Buttons/Switch2/2")
    S2B2Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch2.Button2.name = result
        this.Switch2.Button2.visible = true
      }
      else {
        this.Switch2.Button2.visible = false
      }
      this.checkSwitch2Visibility()
    })
    let S2B3Name = this.db.object(this.roomNode() + "/Buttons/Switch2/3")
    S2B3Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch2.Button3.name = result
        this.Switch2.Button3.visible = true
      }
      else {
        this.Switch2.Button3.visible = false
      }
      this.checkSwitch2Visibility()
    })
    let S2B4Name = this.db.object(this.roomNode() + "/Buttons/Switch2/4")
    S2B4Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch2.Button4.name = result
        this.Switch2.Button4.visible = true
      }
      else {
        this.Switch2.Button4.visible = false
      }
      this.checkSwitch2Visibility()
    })

    let S3B1Name = this.db.object(this.roomNode() + "/Buttons/Switch3/1")
    S3B1Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch3.Button1.name = result
        this.Switch3.Button1.visible = true
      }
      else {
        this.Switch3.Button1.visible = false
      }
      this.checkSwitch3Visibility()
    })
    let S3B2Name = this.db.object(this.roomNode() + "/Buttons/Switch3/2")
    S3B2Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch3.Button2.name = result
        this.Switch3.Button2.visible = true
      }
      else {
        this.Switch3.Button2.visible = false
      }
      this.checkSwitch3Visibility()
    })
    let S3B3Name = this.db.object(this.roomNode() + "/Buttons/Switch3/3")
    S3B3Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch3.Button3.name = result
        this.Switch3.Button3.visible = true
      }
      else {
        this.Switch3.Button3.visible = false
      }
      this.checkSwitch3Visibility()
    })
    let S3B4Name = this.db.object(this.roomNode() + "/Buttons/Switch3/4")
    S3B4Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch3.Button4.name = result
        this.Switch3.Button4.visible = true
      }
      else {
        this.Switch3.Button4.visible = false
      }
      this.checkSwitch3Visibility()
    })

    let S4B1Name = this.db.object(this.roomNode() + "/Buttons/Switch4/1")
    S4B1Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch4.Button1.name = result
        this.Switch4.Button1.visible = true
      }
      else {
        this.Switch4.Button1.visible = false
      }
      this.checkSwitch4Visibility()
    })
    let S4B2Name = this.db.object(this.roomNode() + "/Buttons/Switch4/2")
    S4B2Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch4.Button2.name = result
        this.Switch4.Button2.visible = true
      }
      else {
        this.Switch4.Button2.visible = false
      }
      this.checkSwitch4Visibility()
    })
    let S4B3Name = this.db.object(this.roomNode() + "/Buttons/Switch4/3")
    S4B3Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch4.Button3.name = result
        this.Switch4.Button3.visible = true
      }
      else {
        this.Switch4.Button3.visible = false
      }
      this.checkSwitch4Visibility()
    })
    let S4B4Name = this.db.object(this.roomNode() + "/Buttons/Switch4/4")
    S4B4Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch4.Button4.name = result
        this.Switch4.Button4.visible = true
      }
      else {
        this.Switch4.Button4.visible = false
      }
      this.checkSwitch4Visibility()
    })

    let S5B1Name = this.db.object(this.roomNode() + "/Buttons/Switch5/1")
    S5B1Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch5.Button1.name = result
        this.Switch5.Button1.visible = true
      }
      else {
        this.Switch5.Button1.visible = false
      }
      this.checkSwitch5Visibility()
    })
    let S5B2Name = this.db.object(this.roomNode() + "/Buttons/Switch5/2")
    S5B2Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch5.Button2.name = result
        this.Switch5.Button1.visible = true
      }
      else {
        this.Switch5.Button2.visible = false
      }
      this.checkSwitch5Visibility()
    })
    let S5B3Name = this.db.object(this.roomNode() + "/Buttons/Switch5/3")
    S5B3Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch5.Button3.name = result
        this.Switch5.Button3.visible = true
      }
      else {
        this.Switch5.Button3.visible = false
      }
      this.checkSwitch5Visibility()
    })
    let S5B4Name = this.db.object(this.roomNode() + "/Buttons/Switch5/4")
    S5B4Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch5.Button4.name = result
        this.Switch5.Button4.visible = true
      }
      else {
        this.Switch5.Button4.visible = false
      }
      this.checkSwitch5Visibility()
    })

    let S6B1Name = this.db.object(this.roomNode() + "/Buttons/Switch6/1")
    S6B1Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch6.Button1.name = result
        this.Switch6.Button1.visible = true
      }
      else {
        this.Switch6.Button1.visible = false
      }
      this.checkSwitch6Visibility()
    })
    let S6B2Name = this.db.object(this.roomNode() + "/Buttons/Switch6/2")
    S6B2Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch6.Button2.name = result
        this.Switch6.Button2.visible = true
      }
      else {
        this.Switch6.Button2.visible = false
      }
      this.checkSwitch6Visibility()
    })
    let S6B3Name = this.db.object(this.roomNode() + "/Buttons/Switch6/3")
    S6B3Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch6.Button3.name = result
        this.Switch6.Button3.visible = true
      }
      else {
        this.Switch6.Button3.visible = false
      }
      this.checkSwitch6Visibility()
    })
    let S6B4Name = this.db.object(this.roomNode() + "/Buttons/Switch6/4")
    S6B4Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch6.Button4.name = result
        this.Switch6.Button4.visible = true
      }
      else {
        this.Switch6.Button4.visible = false
      }
      this.checkSwitch6Visibility()
    })

    let S7B1Name = this.db.object(this.roomNode() + "/Buttons/Switch7/1")
    S7B1Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch7.Button1.name = result
        this.Switch7.Button1.visible = true
      }
      else {
        this.Switch7.Button1.visible = false
      }
      this.checkSwitch7Visibility()
    })
    let S7B2Name = this.db.object(this.roomNode() + "/Buttons/Switch7/2")
    S7B2Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch7.Button2.name = result
        this.Switch7.Button2.visible = true
      }
      else {
        this.Switch7.Button2.visible = false
      }
      this.checkSwitch7Visibility()
    })
    let S7B3Name = this.db.object(this.roomNode() + "/Buttons/Switch7/3")
    S7B3Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch7.Button3.name = result
        this.Switch7.Button3.visible = true
      }
      else {
        this.Switch7.Button3.visible = false
      }
      this.checkSwitch7Visibility()
    })
    let S7B4Name = this.db.object(this.roomNode() + "/Buttons/Switch7/4")
    S7B4Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch7.Button4.name = result
        this.Switch7.Button4.visible = true
      }
      else {
        this.Switch7.Button4.visible = false
      }
      this.checkSwitch7Visibility()
    })

    let S8B1Name = this.db.object(this.roomNode() + "/Buttons/Switch8/1")
    S8B1Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch8.Button1.name = result
        this.Switch8.Button1.visible = true
      }
      else {
        this.Switch8.Button1.visible = false
      }
      this.checkSwitch8Visibility()
    })
    let S8B2Name = this.db.object(this.roomNode() + "/Buttons/Switch8/2")
    S8B2Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch8.Button2.name = result
        this.Switch8.Button2.visible = true
      }
      else {
        this.Switch8.Button2.visible = false
      }
      this.checkSwitch8Visibility()
    })
    let S8B3Name = this.db.object(this.roomNode() + "/Buttons/Switch8/3")
    S8B3Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch8.Button3.name = result
        this.Switch8.Button3.visible = true
      }
      else {
        this.Switch8.Button3.visible = false
      }
      this.checkSwitch8Visibility()
    })
    let S8B4Name = this.db.object(this.roomNode() + "/Buttons/Switch8/4")
    S8B4Name.valueChanges().subscribe((result: any) => {
      if (result != null) {
        this.Switch8.Button4.name = result
        this.Switch8.Button3.visible = true
      }
      else {
        this.Switch8.Button4.visible = false
      }
      this.checkSwitch8Visibility()
    })
  }

  setAcVisibility() {
    if (this.ACPowerVisible && this.ACSetTempVisible && this.ACFanVisible) {
      this.acVisible = true
    }
  }

  async setServiceSwitch() {
    await this.CleanupRef.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.CleanupValue = result
        if (this.CleanupValue == 0) {
          this.setButtonOff("ServiceB1" + this.ROOM.RoomNumber)
          this.cleanupVisible = false
        }
        else {
          this.setButtonOn("ServiceB1" + this.ROOM.RoomNumber)
          this.cleanupVisible = true
        }
      }
    })
    await this.LaundryRef.valueChanges().subscribe({
      next: (result: number) => {
        this.xx++
        if (result != null) {
          this.LaundryValue = result
          if (this.LaundryValue == 0) {
            this.setButtonOff("ServiceB2" + this.ROOM.RoomNumber)
            this.laundryVisible = false
          }
          else {
            this.setButtonOn("ServiceB2" + this.ROOM.RoomNumber)
            this.laundryVisible = true
          }
        }
      }
    })
    await this.DNDRef.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.DNDValue = result
        if (this.DNDValue == 0) {
          this.setButtonOff("ServiceB3" + this.ROOM.RoomNumber)
          this.dndVisible = false
        }
        else {
          this.setButtonOn("ServiceB3" + this.ROOM.RoomNumber)
          this.dndVisible = true
        }
      }
    })
    await this.CheckoutRef.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.CheckoutValue = result
        if (this.CheckoutValue == 0) {
          this.setButtonOff("ServiceB4" + this.ROOM.RoomNumber)
          this.checkoutVisible = false
        }
        else {
          this.setButtonOn("ServiceB4" + this.ROOM.RoomNumber)
          this.checkoutVisible = true
        }
      }
    })
    await this.RoomServiceRef.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.RoomServiceValue = result
        if (this.RoomServiceValue == 0) {
          this.setButtonOff("ServiceB5" + this.ROOM.RoomNumber)
          this.roomServiceVisible = false
        }
        else {
          this.setButtonOn("ServiceB5" + this.ROOM.RoomNumber)
          this.roomServiceVisible = true
        }
      }
    })
    await this.RoomServiceTextRef.valueChanges().subscribe((result: number) => {
      if (result != null) {

      }
    })
    await this.SOSRef.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.SOSValue = result
        if (this.SOSValue == 0) {
          this.setButtonOff("ServiceB6" + this.ROOM.RoomNumber)
          this.sosVisible = false
        }
        else {
          this.setButtonOn("ServiceB6" + this.ROOM.RoomNumber)
          this.sosVisible = true
        }
      }
    })
    await RoomComponent.RestaurantRef.valueChanges().subscribe((result: number) => {
      if (result != null) {
        this.RestaurantValue = result
        if (this.RestaurantValue == 0) {
          this.restaurantVisibleIcon = false
        }
        else {
          this.restaurantVisibleIcon = true
        }
      }
    })
  }

  async setCurtain() {
    if (this.curtainRef != null) {
      this.curtainRef.valueChanges().subscribe((result) => {
        if (result == null) {
          this.curtainVisible = false
        }
        else {
          this.curtainVisible = true
          if (result == "open" || result == "close" || result == "stop" || result == "continue") {
            this.curtainState = result
          }
        }
      })
    }
  }

  async getLockId() {
    if (this.LockIdRef != null) {
      this.LockIdRef.valueChanges().subscribe((result: any) => {
        if (result == null) {
          this.LockVisible = false
        }
        else {
          this.LockVisible = true
          this.lockID = result
        }
      })
    }
  }

  async getParkingsIds () {
    for (let i = 0; i < this.ParkingsRef.length; i++) {
      this.ParkingsRef[i].valueChanges().subscribe((result: any) => {
        if (result != null) {
          this.ParkingsIds[i] = result
        }
      })
    }
  }

  async setActions() {
    await this.setLightSwitches()
    await this.setCurtain()
    await this.setAcButtons()
    await this.setServiceSwitch()
    //await this.setLock()
    await this.getLockId()
    await this.getParkingsIds()
    await this.setClientMessage()
    await this.RoomStatusRef.valueChanges().subscribe((result: number) => {
      if (result != null) {
        if (result != 2) {
          // the room is not shown as occupied any more: ask the server, the guest is sent out only if his stay is over (the answer 401 is handled by the interceptor)
          let params = new FormData()
          params.append("reservation_id", AppComponent.Reservation.id.toString())
          this.client.post(AppComponent.apiUrlReservation + "checkReservationValidity", params).subscribe({ next: () => {}, error: () => {} })
        }
      }
    })
    this.getButtonsNames()
  }

  checkSwitch1Visibility() {
    if (this.Switch1.Button1.value == 3 || this.Switch1.Button1.value == 1) {
      this.setButtonOn("s1b1")
    }
    else if (this.Switch1.Button1.value == 0 || this.Switch1.Button1.value == 2) {
      this.setButtonOff("s1b1")
    }

    if (this.Switch1.Button2.value == 3 || this.Switch1.Button2.value == 1) {
      this.setButtonOn("s1b2")
    }
    else if (this.Switch1.Button3.value == 0 || this.Switch1.Button2.value == 2) {
      this.setButtonOff("s1b2")
    }

    if (this.Switch1.Button3.value == 3 || this.Switch1.Button3.value == 1) {
      this.setButtonOn("s1b3")
    }
    else if (this.Switch1.Button3.value == 0 || this.Switch1.Button3.value == 2) {
      this.setButtonOff("s1b3")
    }

    if (this.Switch1.Button4.value == 3 || this.Switch1.Button4.value == 1) {
      this.setButtonOn("s1b4")
    }
    else if (this.Switch1.Button4.value == 0 || this.Switch1.Button4.value == 2) {
      this.setButtonOff("s1b4")
    }

    if (this.Switch1.Button1.visible || this.Switch1.Button2.visible || this.Switch1.Button3.visible || this.Switch1.Button4.visible) {
      this.Switch1.visible = true
    }
    this.setLightsVisibility()
  }

  checkSwitch2Visibility() {
    if (this.Switch2.Button1.value == 0 || this.Switch2.Button1.value == 2) {
      this.setButtonOff("s2b1")
    }
    else if (this.Switch2.Button1.value == 3 || this.Switch2.Button1.value == 1) {
      this.setButtonOn("s2b1")
    }

    if (this.Switch2.Button2.value == 0 || this.Switch2.Button2.value == 2) {
      this.setButtonOff("s2b2")
    }
    else if (this.Switch2.Button2.value == 3 || this.Switch2.Button2.value == 1) {
      this.setButtonOn("s2b2")
    }

    if (this.Switch2.Button3.value == 0 || this.Switch2.Button3.value == 2) {
      this.setButtonOff("s2b3")
    }
    else if (this.Switch2.Button3.value == 3 || this.Switch2.Button3.value == 1) {
      this.setButtonOn("s2b3")
    }

    if (this.Switch2.Button4.value == 0 || this.Switch2.Button4.value == 2) {
      this.setButtonOff("s2b4")
    }
    else if (this.Switch2.Button4.value == 3 || this.Switch2.Button4.value == 1) {
      this.setButtonOn("s2b4")
    }

    if (this.Switch2.Button1.visible || this.Switch2.Button2.visible || this.Switch2.Button3.visible || this.Switch2.Button4.visible) {
      this.Switch2.visible = true
    }
    this.setLightsVisibility()
  }

  checkSwitch3Visibility() {
    if (this.Switch3.Button1.value == 0 || this.Switch3.Button1.value == 2) {
      this.setButtonOff("s3b1")
    }
    else if (this.Switch3.Button1.value == 3 || this.Switch3.Button1.value == 1) {
      this.setButtonOn("s3b1")
    }

    if (this.Switch3.Button2.value == 0 || this.Switch3.Button2.value == 2) {
      this.setButtonOff("s3b2")
    }
    else if (this.Switch3.Button2.value == 3 || this.Switch3.Button2.value == 1) {
      this.setButtonOn("s3b2")
    }

    if (this.Switch3.Button3.value == 0) {
      this.setButtonOff("s3b3")
    }
    else if (this.Switch3.Button3.value = 3) {
      this.setButtonOn("s3b3")
    }

    if (this.Switch3.Button4.value == 0) {
      this.setButtonOff("s3b4")
    }
    else if (this.Switch3.Button4.value = 3) {
      this.setButtonOn("s3b4")
    }

    if (this.Switch3.Button1.visible || this.Switch3.Button2.visible || this.Switch3.Button3.visible || this.Switch3.Button4.visible) {
      this.Switch3.visible = true
    }
    this.setLightsVisibility()
  }

  checkSwitch4Visibility() {
    if (this.Switch4.Button1.value == 0) {
      this.setButtonOff("s4b1")
    }
    else if (this.Switch4.Button1.value = 3) {
      this.setButtonOn("s4b1")
    }

    if (this.Switch4.Button2.value == 0) {
      this.setButtonOff("s4b2")
    }
    else if (this.Switch4.Button2.value = 3) {
      this.setButtonOn("s4b2")
    }

    if (this.Switch4.Button3.value == 0) {
      this.setButtonOff("s4b3")
    }
    else if (this.Switch4.Button3.value = 3) {
      this.setButtonOn("s4b3")
    }

    if (this.Switch4.Button4.value == 0) {
      this.setButtonOff("s4b4")
    }
    else if (this.Switch4.Button4.value = 3) {
      this.setButtonOn("s4b4")
    }

    if (this.Switch4.Button1.visible || this.Switch4.Button2.visible || this.Switch4.Button3.visible || this.Switch4.Button4.visible) {
      this.Switch4.visible = true
    }
    this.setLightsVisibility()
  }

  checkSwitch5Visibility() {
    if (this.Switch5.Button1.value == 0) {
      this.setButtonOff("s5b1")
    }
    else if (this.Switch5.Button1.value = 3) {
      this.setButtonOn("s5b1")
    }

    if (this.Switch5.Button2.value == 0) {
      this.setButtonOff("s5b2")
    }
    else if (this.Switch5.Button2.value = 3) {
      this.setButtonOn("s5b2")
    }

    if (this.Switch5.Button3.value == 0) {
      this.setButtonOff("s5b3")
    }
    else if (this.Switch5.Button3.value = 3) {
      this.setButtonOn("s5b3")
    }

    if (this.Switch5.Button4.value == 0) {
      this.setButtonOff("s5b4")
    }
    else if (this.Switch5.Button4.value = 3) {
      this.setButtonOn("s5b4")
    }

    if (this.Switch5.Button1.visible || this.Switch5.Button2.visible || this.Switch5.Button3.visible || this.Switch5.Button4.visible) {
      this.Switch5.visible = true
    }
    this.setLightsVisibility()
  }

  checkSwitch6Visibility() {
    if (this.Switch6.Button1.value == 0) {
      this.setButtonOff("s6b1")
    }
    else if (this.Switch6.Button1.value = 3) {
      this.setButtonOn("s6b1")
    }

    if (this.Switch6.Button2.value == 0) {
      this.setButtonOff("s6b2")
    }
    else if (this.Switch6.Button2.value = 3) {
      this.setButtonOn("s6b2")
    }

    if (this.Switch6.Button3.value == 0) {
      this.setButtonOff("s6b3")
    }
    else if (this.Switch6.Button3.value = 3) {
      this.setButtonOn("s6b3")
    }

    if (this.Switch6.Button4.value == 0) {
      this.setButtonOff("s6b4")
    }
    else if (this.Switch6.Button4.value = 3) {
      this.setButtonOn("s6b4")
    }

    if (this.Switch6.Button1.visible || this.Switch6.Button2.visible || this.Switch6.Button3.visible || this.Switch6.Button4.visible) {
      this.Switch6.visible = true
    }
    this.setLightsVisibility()
  }

  checkSwitch7Visibility() {
    if (this.Switch7.Button1.value == 0) {
      this.setButtonOff("s7b1")
    }
    else if (this.Switch7.Button1.value = 3) {
      this.setButtonOn("s7b1")
    }

    if (this.Switch7.Button2.value == 0) {
      this.setButtonOff("s7b2")
    }
    else if (this.Switch7.Button2.value = 3) {
      this.setButtonOn("s7b2")
    }

    if (this.Switch7.Button3.value == 0) {
      this.setButtonOff("s7b3")
    }
    else if (this.Switch7.Button3.value = 3) {
      this.setButtonOn("s7b3")
    }

    if (this.Switch7.Button4.value == 0) {
      this.setButtonOff("s7b4")
    }
    else if (this.Switch7.Button4.value = 3) {
      this.setButtonOn("s7b4")
    }

    if (this.Switch7.Button1.visible || this.Switch7.Button2.visible || this.Switch7.Button3.visible || this.Switch7.Button4.visible) {
      this.Switch7.visible = true
    }
    this.setLightsVisibility()
  }

  checkSwitch8Visibility() {
    if (this.Switch8.Button1.value == 0) {
      this.setButtonOff("s8b1")
    }
    else if (this.Switch8.Button1.value = 3) {
      this.setButtonOn("s8b1")
    }

    if (this.Switch8.Button2.value == 0) {
      this.setButtonOff("s8b2")
    }
    else if (this.Switch8.Button2.value = 3) {
      this.setButtonOn("s8b2")
    }

    if (this.Switch8.Button3.value == 0) {
      this.setButtonOff("s8b3")
    }
    else if (this.Switch8.Button3.value = 3) {
      this.setButtonOn("s8b3")
    }

    if (this.Switch8.Button4.value == 0) {
      this.setButtonOff("s8b4")
    }
    else if (this.Switch8.Button4.value = 3) {
      this.setButtonOn("s8b4")
    }

    if (this.Switch8.Button1.visible || this.Switch8.Button2.visible || this.Switch8.Button3.visible || this.Switch8.Button4.visible) {
      this.Switch8.visible = true
    }
    this.setLightsVisibility()
  }

  checkServiceLightVisibility() {
    if (this.serviceLight.Button1.value == 3 || this.serviceLight.Button1.value == 1) {
      this.setButtonOn("serviceLight")
    }
    else if (this.serviceLight.Button1.value == 0 || this.serviceLight.Button1.value == 2) {
      this.setButtonOff("serviceLight")
    }

    if (this.serviceLight.Button2.value == 3 || this.serviceLight.Button2.value == 1) {
      this.setButtonOn("serviceLight")
    }
    else if (this.serviceLight.Button3.value == 0 || this.serviceLight.Button2.value == 2) {
      this.setButtonOff("serviceLight3")
    }

    if (this.serviceLight.Button3.value == 3 || this.serviceLight.Button3.value == 1) {
      this.setButtonOn("serviceLight3")
    }
    else if (this.serviceLight.Button3.value == 0 || this.serviceLight.Button3.value == 2) {
      this.setButtonOff("serviceLight3")
    }

    if (this.serviceLight.Button4.value == 3 || this.serviceLight.Button4.value == 1) {
      this.setButtonOn("serviceLight")
    }
    else if (this.serviceLight.Button4.value == 0 || this.serviceLight.Button4.value == 2) {
      this.setButtonOff("serviceLight")
    }

    if (this.serviceLight.Button1.visible || this.serviceLight.Button2.visible || this.serviceLight.Button3.visible || this.serviceLight.Button4.visible) {
      this.serviceLight.visible = true
    }
    this.setLightsVisibility()
  }

  checkSwitchShutterVisibility() {
    if (this.SwitchShutter.Button1.value == 3 || this.SwitchShutter.Button1.value == 1) {
      this.setButtonOn("shOn")
    }
    else if (this.SwitchShutter.Button1.value == 0 || this.SwitchShutter.Button1.value == 2) {
      this.setButtonOff("shOn")
    }

    if (this.SwitchShutter.Button2.value == 3 || this.SwitchShutter.Button2.value == 1) {
      this.setButtonOn("shOff")
    }
    else if (this.SwitchShutter.Button2.value == 0 || this.SwitchShutter.Button2.value == 2) {
      this.setButtonOff("shOff")
    }
    this.setSwitchShutterVisibility()
  }

  setSwitchShutterVisibility() {
    if (this.SwitchShutter.Button1.visible || this.SwitchShutter.Button2.visible) {
      this.ShutterVisible = true
      this.SwitchShutter.visible = true
    }
  }

  setLightsVisibility() {
    if (!this.Switch1.visible && !this.Switch2.visible && !this.Switch3.visible && !this.Switch4.visible && !this.Switch5.visible && !this.Switch6.visible && !this.Switch7.visible && !this.Switch8.visible && !this.serviceLight.visible) {
      this.lightsVisible = false
    }
    else {
      this.lightsVisible = true
    }
  }

  async openDoor() {
    this.animateLockButton()
    let z = new ZigbeeLock()
    let res = await z.getTokenFromApi()
    if (res.success) {
      let token = res.result.access_token
      let res1 = await z.getTicketId(token, this.lockID)
      if (res1.success) {
        let ticketId = res1.result.ticket_id
        let res2 = await z.unlockWithoutPassword(this.lockID, ticketId, token)
        if (res2.success) {
          // lock unlocked
          this.saveDoorOpenRecord()
          this.lockUnlocked()
          let timer = setTimeout(() => {
            this.lockRelocked()
            clearTimeout(timer)
          }, 1000 * 6)
        }
        else {
          this.freezeLockButton()
          this.lockRelocked()
          this.dialog.open(MessageDialogComponent, { data: { title: "Failed", message: res2.msg } })
        }
      }
      else {
        this.freezeLockButton()
        this.dialog.open(MessageDialogComponent, { data: { title: "Failed", message: res.msg } })
      }
    }
    else {
      this.freezeLockButton()
      this.dialog.open(MessageDialogComponent, { data: { title: "Failed", message: res.msg } })
    }
  }

  async openBarrier(index: number) {
    this.animateParkigButton(index)
    let z = new ZigbeeLock()
    let res = await z.getTokenFromApi()
    if (res.success) {
      let token = res.result.access_token
      let res1 = await z.getTicketId(token, this.ParkingsIds[index])
      if (res1.success) {
        let ticketId = res1.result.ticket_id
        let res2 = await z.unlockWithoutPassword(this.ParkingsIds[index], ticketId, token)
        if (res2.success) {
          // lock unlocked
          this.saveParkingOpenRecord(index)
          this.parkingUnlocked(index)
          let timer = setTimeout(() => {
            this.ParkingImage = "parking"
            this.parkingRelocked(index)
            clearTimeout(timer)
          }, 1000 * 6)
        }
        else {
          this.freezeParkingButton(index)
          this.parkingRelocked(index)
          this.dialog.open(MessageDialogComponent, { data: { title: "Failed", message: res2.msg } })
        }
      }
      else {
        this.freezeParkingButton(index)
        this.dialog.open(MessageDialogComponent, { data: { title: "Failed", message: res.msg } })
      }
    }
    else {
      this.freezeParkingButton(index)
      this.dialog.open(MessageDialogComponent, { data: { title: "Failed", message: res.msg } })
    }
  }

  setButtonOff(id: string) {
    if (id.startsWith("ServiceB")) { return }
    let B = document.getElementById(id)
    if (B != null) {
      B.style.backgroundImage = this.ButtonOff
      B.style.color = "white"
    }
  }

  setButtonOn(id: string) {
    if (id.startsWith("ServiceB")) { return }   // the cards of the services show their state by the class (room.component.html)
    let B = document.getElementById(id)
    if (B != null) {
      B.style.backgroundImage = this.ButtonOn
      B.style.color = "black"
    }
  }

  setButtonVisible(v: boolean) {
    if (v) {
      return "1"
    }
    return "0"
  }

  openCurtain() {
    this.curtainRef?.set("none")
    this.curtainRef?.set("open")
  }

  closeCurtain() {
    this.curtainRef?.set("none")
    this.curtainRef?.set("close")
  }

  stopCurtain() {
    this.curtainRef?.set("none")
    this.curtainRef?.set("stop")
  }

  continueCurtain() {
    this.curtainRef?.set("none")
    this.curtainRef?.set("continue")
  }

  // ---- assistant: the chat gives the devices of this room and does what the server answers with ----
  assistantActive(): boolean {
    return (AppComponent.ProjectVariables as any)?.AssistantActive == 1
  }

  openAssistant() {
    let cfg = new MatDialogConfig()
    cfg.width = "min(520px, 94vw)"
    cfg.maxWidth = "94vw"
    cfg.panelClass = "assistantPanel"
    cfg.data = { devices: this.assistantDevices(), execute: (a: any) => this.assistantDo(a) }
    this.dialog.open(AssistantDialogComponent, cfg)
  }

  assistantDevices(): AssistantDevice[] {
    let list: AssistantDevice[] = []
    let switches = [this.Switch1, this.Switch2, this.Switch3, this.Switch4, this.Switch5, this.Switch6, this.Switch7, this.Switch8]
    switches.forEach((sw, i) => {
      [sw.Button1, sw.Button2, sw.Button3, sw.Button4].forEach((b, j) => {
        if (b.visible && b.name && b.name != String(j + 1)) {
          list.push({ key: "S" + (i + 1) + "B" + (j + 1), label: b.name, type: "switch" })
        }
      })
    })
    if (this.curtainVisible && this.curtainRef != null) {
      list.push({ key: "curtain", label: this.getCurtain(), type: "curtain" })
    }
    if (this.acVisible) {
      list.push({ key: "ac", label: this.getAc(), type: "ac" })
    }
    return list
  }

  assistantDo(a: any) {
    if (a.type == "service") {
      if (a.service == "cleanup" && this.CleanupValue == 0) { this.CleanupRef.set(Date.now()) }
      else if (a.service == "laundry" && this.LaundryValue == 0) { this.LaundryRef.set(Date.now()) }
      else if (a.service == "dnd_on" && this.DNDValue == 0) { this.DNDRef.set(Date.now()) }
      else if (a.service == "dnd_off" && this.DNDValue > 0) { this.DNDRef.set(0) }
    }
    else if (a.type == "room_service") {
      let text = (a.items || []).join(", ")
      if (text != "") {
        this.RoomServiceRef.set(Date.now())
        this.RoomServiceTextRef.set(text)
        this.addRoomServiceOrder(text)
      }
    }
    else if (a.type == "cart") {
      this.assistantCart(a)
    }
    else if (a.type == "device") {
      if (a.device_type == "switch") {
        let ref = (this as any)[a.device]
        if (ref != null) { ref.set(a.action == "on" ? 1 : 2) }
      }
      else if (a.device_type == "curtain") {
        if (a.action == "open") { this.openCurtain() }
        else if (a.action == "close") { this.closeCurtain() }
        else if (a.action == "stop") { this.stopCurtain() }
      }
      else if (a.device_type == "ac") {
        this.assistantAc(a.action, a.value)
      }
    }
  }

  // food: the items go to the cart and the cart screen opens; the guest still has to press Send there
  private assistantCart(a: any) {
    let restaurant = (AppComponent.Restaurants || []).find((r: FACILITY) => r.id == a.facility_id)
    if (!restaurant) { return }
    if (AppComponent.ORDER_ITEMS.length > 0 && AppComponent.ORDER_ITEMS[0].Item.facility_id != a.facility_id) {
      AppComponent.ORDER_ITEMS = []
    }
    for (let i of a.items || []) {
      // the items of a restaurant and of a coffee shop have their fields in different cases (name / Name...); the cart reads both, so only one is given
      let item: any = i.coffee
        ? { id: i.id, facility_id: a.facility_id, Name: i.name, Desc: i.desc, Price: i.price, Discount: i.discount, photo: i.photo }
        : { id: i.id, facility_id: a.facility_id, name: i.name, desc: i.desc, price: i.price, descount: i.discount, photo: i.photo }
      let same = AppComponent.ORDER_ITEMS.find((o: ORDER_ITEM) => o.Item.id == i.id)
      if (same) { same.Quantity += i.quantity }
      else { AppComponent.ORDER_ITEMS.push(new ORDER_ITEM(item, i.quantity)) }
    }
    AppComponent.SelectedRestaurant = restaurant
    this.dialog.closeAll()
    this.router.navigate(['cart'])
  }

  private assistantAc(action: string, value: any) {
    let isOn = !(this.ACPowerValue == 0 || this.ACPowerValue == 2)
    let powerOn = () => { this.ACPower.set("4"); this.ACPower.set("1") }
    if (action == "on") { if (!isOn) { powerOn() } }
    else if (action == "off") { if (isOn) { this.ACPower.set("4"); this.ACPower.set("2") } }
    else if (action == "set_temperature") {
      if (!isOn) { powerOn() }
      this.ACSetTemp.set(Number(value))
    }
    else if (action == "set_fan") {
      let idx = ["low", "medium", "high", "auto"].indexOf(String(value))
      if (idx < 0) { return }
      let cur = this.ACFanValue
      if (/^[0-3]$/.test(cur)) { this.ACFan.set(String(idx)) }
      else {
        let w = ["low", "med", "high", "auto"][idx]
        if (cur == cur.toUpperCase()) { w = w.toUpperCase() }
        else if (cur[0] == cur[0].toUpperCase()) { w = w[0].toUpperCase() + w.slice(1) }
        this.ACFan.set(w)
      }
    }
  }

  acPowerClick() {
    if (this.ACPowerValue == 0 || this.ACPowerValue == 2) {
      this.ACPower.set("4")
      this.ACPower.set("1")
    }
    else if (this.ACPowerValue == 1 || this.ACPowerValue == 3) {
      this.ACPower.set("4")
      this.ACPower.set("2")
    }
  }

  acFanClick() {
    if (this.ACFanValue == "low" || this.ACFanValue == "Low" || this.ACFanValue == "LOW" || this.ACFanValue == "0") {
      switch (this.ACFanValue) {
        case "low":
          this.ACFan.set("med")
          break
        case "Low":
          this.ACFan.set("Med")
          break
        case "LOW":
          this.ACFan.set("MED")
          break
        case "0":
          this.ACFan.set("1")
          break
      }
    }
    else if (this.ACFanValue == "med" || this.ACFanValue == "Med" || this.ACFanValue == "MED" || this.ACFanValue == "1") {
      switch (this.ACFanValue) {
        case "med":
          this.ACFan.set("high")
          break
        case "Med":
          this.ACFan.set("High")
          break
        case "MED":
          this.ACFan.set("HIGH")
          break
        case "1":
          this.ACFan.set("2")
          break
      }
    }
    else if (this.ACFanValue == "high" || this.ACFanValue == "High" || this.ACFanValue == "HIGH" || this.ACFanValue == "2") {
      switch (this.ACFanValue) {
        case "high":
          this.ACFan.set("auto")
          break
        case "High":
          this.ACFan.set("Auto")
          break
        case "HIGH":
          this.ACFan.set("AUTO")
          break
        case "2":
          this.ACFan.set("3")
          break
      }
    }
    else if (this.ACFanValue == "auto" || this.ACFanValue == "Auto" || this.ACFanValue == "AUTO" || this.ACFanValue == "3") {
      switch (this.ACFanValue) {
        case "auto":
          this.ACFan.set("low")
          break
        case "Auto":
          this.ACFan.set("Low")
          break
        case "AUTO":
          this.ACFan.set("LOW")
          break
        case "3":
          this.ACFan.set("0")
          break
      }
    }
  }

  acUp() {
    if (this.ACSetTempValue < 34) {
      this.ACSetTemp.set(++this.ACSetTempValue)
    }
  }

  acDown() {
    if (this.ACSetTempValue > 16) {
      this.ACSetTemp.set(--this.ACSetTempValue)
    }
  }

  cleanupClick(cRef: any, current: number) {
    if (current > 0) {
      cRef.set(0)
    }
    else {
      let time = Date.now()
      cRef.set(time)
    }
  }

  laundryClick(lRef: any, current: number) {
    if (current > 0) {
      lRef.set(0)

    }
    else {
      let time = Date.now()
      lRef.set(time)

    }
  }

  dndClick(dRef: any, current: number) {
    if (current > 0) {
      dRef.set(0)
    }
    else {
      let time = Date.now()
      dRef.set(time)
    }
  }

  checkoutClick(chRef: any, current: number) {
    if (current > 0) {
      chRef.set(0)
    }
    else {
      let time = Date.now()
      chRef.set(time)
    }
  }

  roomServiceClick(rsRef: any, current: number) {
    if (current == 0) {
      let dconf = new MatDialogConfig()
      dconf.width = "60%"
      let d = this.dialog.open(RoomServiceDialogComponent, dconf)
      d.afterClosed().subscribe((result) => {
        if (result != null) {
          let time = Date.now()
          rsRef.set(time)
          this.RoomServiceTextRef.set(result)
          this.addRoomServiceOrder(result)
        }
      })
    }
    else {
      rsRef.set(0)
      this.RoomServiceTextRef.set("")
      this.cancelRoomServiceOrder()
    }
  }

  sosClick(sosRef: any, current: number) {
    if (current == 0) {
      let dcon = new MatDialogConfig()
      dcon.data = { "title": "Sure ??", "message": "you will send SOS order .. are you sure" }
      dcon.width = "50%"
      let d = this.dialog.open(ConfermationDialogComponent, dcon)
      d.afterClosed().subscribe((result) => {
        if (result == 1) {
          let time = Date.now()
          sosRef.set(time)
        }
      })
    }
    else {
      sosRef.set(0)
    }

  }

  goToRestaurant(rest: FACILITY) {
    AppComponent.SelectedRestaurant = rest
    this.router.navigate(['restaurant'])
  }

  addRoomServiceOrder(order: string) {
    let url = AppComponent.apiUrlReservation + "addRoomServiceOrderRoomDevice"
    let params = new FormData()
    params.append("room_id", this.ROOM.id)
    params.append("order", order)
    this.client.post(url, params).subscribe({
      next: (result) => {
      }, error: (error) => {
      }
    })
  }

  cancelRoomServiceOrder() {
    let url = AppComponent.apiUrlReservation + "cancelServiceOrderControlDevice1"
    let params = new FormData()
    params.append("room_id", this.ROOM.id)
    params.append("order_type", "RoomService")
    this.client.post(url, params).subscribe({
      next: (result) => {
      }, error: (error) => {
      }
    })
  }

  setLanguage() {
    RoomComponent.door = this.texts.getText("door", AppComponent.language)
    RoomComponent.services = this.texts.getText("services", AppComponent.language)
    RoomComponent.lights = this.texts.getText("lights", AppComponent.language)
    RoomComponent.ac = this.texts.getText("ac", AppComponent.language)
    RoomComponent.sos = this.texts.getText("sos", AppComponent.language)
    RoomComponent.dnd = this.texts.getText("dnd", AppComponent.language)
    RoomComponent.restaurants = this.texts.getText("restaurants", AppComponent.language)
    RoomComponent.cleanup = this.texts.getText("cleanup", AppComponent.language)
    RoomComponent.laundry = this.texts.getText("laundry", AppComponent.language)
    RoomComponent.roomService = this.texts.getText("roomService", AppComponent.language)
    RoomComponent.checkout = this.texts.getText("checkout", AppComponent.language)
    RoomComponent.curtain = this.texts.getText("curtain", AppComponent.language)
    RoomComponent.shutter = this.texts.getText("shutter", AppComponent.language)
  }

  getDoor() {
    return RoomComponent.door
  }
  getServices() {
    return RoomComponent.services
  }
  getAc() {
    return RoomComponent.ac
  }
  getLights() {
    return RoomComponent.lights
  }
  getCurtain() {
    return RoomComponent.curtain
  }
  getRestaurants() {
    return RoomComponent.restaurants
  }
  getCleanup() {
    return RoomComponent.cleanup
  }
  getDnd() {
    return RoomComponent.dnd
  }
  getSOS() {
    return RoomComponent.sos
  }
  getLaundry() {
    return RoomComponent.laundry
  }
  getRoomService() {
    return RoomComponent.roomService
  }
  getCheckout() {
    return RoomComponent.checkout
  }
  getShutter() {
    return RoomComponent.shutter
  }

  setLanguageXX() {
    let x = document.getElementById("xxx")
    x?.addEventListener("click", function () {
      let t = new Texts()
      RoomComponent.door = t.getText("door", AppComponent.language)
      RoomComponent.services = t.getText("services", AppComponent.language)
      RoomComponent.lights = t.getText("lights", AppComponent.language)
      RoomComponent.ac = t.getText("ac", AppComponent.language)
      RoomComponent.sos = t.getText("sos", AppComponent.language)
      RoomComponent.dnd = t.getText("dnd", AppComponent.language)
      RoomComponent.restaurants = t.getText("restaurants", AppComponent.language)
      RoomComponent.cleanup = t.getText("cleanup", AppComponent.language)
      RoomComponent.laundry = t.getText("laundry", AppComponent.language)
      RoomComponent.roomService = t.getText("roomService", AppComponent.language)
      RoomComponent.checkout = t.getText("checkout", AppComponent.language)
      RoomComponent.curtain = t.getText("curtain", AppComponent.language)
    })
    x?.click()
  }

  getTranslate(id: string) {
    return this.texts.getText(id, AppComponent.language)
  }

  saveDoorOpenRecord() {
    console.log("saving ")
    let url = AppComponent.apiUrlRoomsManagement + "addClientDoorOpenRecord"
    if (AppComponent.Reservation.ClientId == null || AppComponent.Reservation.ClientId == undefined || AppComponent.Reservation.ClientId == 0) {
      return
    }
    let params = new FormData()
    params.append("room_id", this.ROOM.id)
    params.append("client_id", AppComponent.Reservation.ClientId.toString())
    this.client.post(url, params).subscribe({
      next: (result) => {
        console.log(result)
      }, error: (error) => {
        console.error(error)
      }
    })
  }
  saveParkingOpenRecord(index: number) {
    let url = AppComponent.apiUrlRoomsManagement + "addClientParkingOpenRecord"
    let clientId = localStorage.getItem("ClientId")
    if (clientId == null || clientId == undefined || clientId == "0") {
      return
    }
    let params = new FormData()
    params.append("parking_id", this.parkings[index].id.toString())
    params.append("client_id", clientId)
    this.client.post(url, params).subscribe({
      next: (result) => {
      }, error: (error) => {
      }
    })
  }

  animateLockButton() {
    this.lockState = 'unlocking'
  }
  freezeLockButton() {
    this.lockState = 'locked'
  }
  lockUnlocked() {
    this.lockState = 'unlocked'
    this.LockImage = "lock_open"
  }
  lockRelocked() {
    this.lockState = 'locked'
    this.LockImage = "lock"
  }


  animateParkigButton(index: number) {
    this.parkingState[index] = 'opening'
  }
  freezeParkingButton(index: number) {
    this.parkingState[index] = 'closed'
  }
  parkingUnlocked(index: number) {
    this.parkingState[index] = 'open'
    this.LockImage = "parking_open"
  }
  parkingRelocked(index: number) {  
    this.parkingState[index] = 'closed'
    this.LockImage = "parking"
  }
    
}
