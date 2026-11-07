import { Component, ViewChild } from '@angular/core';
import { ROOMCLASS } from 'src/app/ROOMCLASS';
import { Translates } from 'src/app/Translates';
import { Languages } from 'src/app/Languages';
import { Mood } from 'src/app/Classes/Mood';
import { ViewMoodComponent } from 'src/app/Dialogs/view-mood/view-mood.component';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { PageEvent } from '@angular/material/paginator';
import { MoodForManage } from 'src/app/Classes/MoodForManage';
import { FirebaseDB } from 'src/app/Classes/FirebaseDB';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { Device } from 'src/app/Classes/Device';
import { DeviceDP } from 'src/app/Classes/DeviceDP';
import { DeviceDPBoolData } from 'src/app/Classes/DeviceDPBoolData';
import { DeviceDPValueData } from 'src/app/Classes/DeviceDPValueData';
import { DeviceDPEnumData } from 'src/app/Classes/DeviceDPEnumData';
import { Action } from 'src/app/Classes/Action';
import { Condition } from 'src/app/Classes/Condition';
import { MoodsManagementOperation } from 'src/app/Classes/MoodsManagementOperations';
import { UserDialogComponent } from 'src/app/user-dialog/user-dialog.component';
import { LoadingDialogComponent } from 'src/app/Dialogs/loading-dialog/loading-dialog.component';


  @Component({
    selector: 'app-moods-manager',
    templateUrl: './moods-manager.component.html',
    styleUrls: ['./moods-manager.component.css']
  })

export class MoodsManagerComponent {

  rooms:ROOMCLASS[][] = []
  translates:Translates
  LANGUAGE:Languages = Languages.ar
  allMoods:Mood[] = []
  displayedMoods:Mood[] = []
  searchedMoods:Mood[] = []
  temp:Mood[] = []
  moodsUnderOperations:MoodForManage[] = []
  static selectedRoom:ROOMCLASS|any
  pageSize = 60
  pageIndex = 0
  search:boolean = false
  fb:FirebaseDB
  saturday = false
  sunday = false
  monday = false
  tuesday = false
  wednesday = false
  thursday = false
  friday = false

  hour = '12'
  minute = '30'
  selectedRooms:ROOMCLASS[] = []
  selectedRoomForCreat:ROOMCLASS|any
  allSelected = false
  demandedActions:Action[] = []
  demandedConditions:Condition[] = []
  newMoodName:string = ''

  x = false
  tempBool = false
  random = Math.floor(Math.random() * (9999 - 1000 + 1)) + 1000;
  loading:MatDialogRef<LoadingDialogComponent>


  constructor
  (
    private dialog: MatDialog,
    public db: AngularFireDatabase
  ) 
  {
    this.translates = new Translates()
    this.fb = new FirebaseDB(db,localStorage.getItem("Hotel"))
    this.loading = this.dialog.open(LoadingDialogComponent)
  }

  ngOnInit() {
    this.rooms = history.state.rooms
    MoodsManagerComponent.selectedRoom = this.rooms[0][0]
    this.selectedRoomForCreat = this.rooms[0][0]
    this.getDevicesData()
  }

  getTranslation(key: string): string 
  {
    return this.translates.getTranslation(key, this.LANGUAGE);
  }

  viewMood(mood:Mood) 
  {
    if (!mood.underOperation) 
    {
      const dialogRef = this.dialog.open(ViewMoodComponent, {
        width: '70%',
        data: mood
      });
    }
  }

  onPageChange(event: PageEvent) 
  {
    this.pageSize = event.pageSize;
    this.pageIndex = event.pageIndex;

    this.updateDisplayedMoods();
  }

  updateDisplayedMoods() 
  {
    const startIndex = this.pageIndex * this.pageSize;
    const endIndex = startIndex + this.pageSize;

    this.displayedMoods = this.allMoods.slice(startIndex, endIndex);
  }

  searchMood(event: Event) 
  {
    const value = (event.target as HTMLInputElement).value;

    if (value == "") 
    {
      this.allMoods = this.temp
      this.updateDisplayedMoods()
      this.search = false
      return
    }

    this.search = true
    this.searchedMoods = []
    this.temp.forEach((m) =>
    {
      if (m.name.includes(value)) 
      {
        this.searchedMoods.push(m)
      }
    })

    this.allMoods = this.searchedMoods
    this.updateDisplayedMoods()
  }

  getMoodsUnderOperations() 
  {
    let ref = this.fb.getMoodsManagementReferenceForList()
    ref.valueChanges().subscribe(data =>{
      this.moodsUnderOperations = []
      data.forEach((m:any) =>
      {
          this.moodsUnderOperations.push(new MoodForManage(m.id,m.name,m.matchType,m.isEnabled,m.homeId,m.conditions,m.actions,m.operation,m.roomNumber)) 
      }) 
      this.allMoods.forEach(m =>{m.underOperation = false})
      for (const m of this.allMoods) {
        for (const mu of this.moodsUnderOperations) {
          if (mu.id === m.id) {
            m.underOperation = true;
            break
          }
        }
      }
      this.loading.close()
    })
  }

  getRoomsMoods() {
    for (let i = 0 ; i < this.rooms.length; i++ ) {
      let rr = this.rooms[i]
      for (let j = 0 ; j < rr.length ; j++) {
        let r = rr[j]
        let x = this.fb.getRoomMoodsReference(r).valueChanges()
        x.subscribe((ms:any) => {
          r.moods = []
          ms.forEach((m:any) => {
            let conds:Condition[] = []
            let acts:Action[] = []
            if (m.conditions != null) {
              m.conditions.forEach((c:any,index:number) =>
              {
                let cond = new Condition(index, c.type, c.deviceId, c.dp, c.dpStatus, c.dpType, c.deviceName,c.operator, c.loops, c.time, c.timeZoneId)
                conds.push(cond)
              })
            }
            if (m.actions != null) {
              m.actions.forEach((a:any,index:number) =>
              {
                let act = new Action(index,a.deviceId,a.dp,a.value,a.deviceName)
                acts.push(act)
              })
            }
            let mood = new Mood(m.id,m.name,m.matchType,m.isEnabled,m.homeId,conds,acts)
            r.moods.push(mood)
          })
          if (i == this.rooms.length-1 && j == rr.length-1) {
            // finish 
            this.allMoods = []
            this.displayedMoods = []
            this.rooms.forEach((roomGroup) => 
            {
              roomGroup.forEach((room) => 
                {
                  this.allMoods = this.allMoods.concat(room.moods)
                })
            })
            
            this.temp = this.allMoods
            this.updateDisplayedMoods();
            this.getMoodsUnderOperations()
          }
        })
      }
    }
  }

  getDevicesData() {
    for (let i = 0 ; i < this.rooms.length ; i++) {
        for (let j = 0 ; j < this.rooms[i].length ; j++) {
            let r = this.rooms[i][j]
            let ref = this.fb.getRoomDevicesData(r)
            r.devices = []
            ref.snapshotChanges().subscribe(changes =>{
                changes.forEach(change => {
                    const key = change.key;
                    const data:any = change.payload.val();
                    let name = key
                    let id = data.id
                    let dps:DeviceDP[] = []
                    for (let i=0 ; i < 100 ; i++) 
                    {
                      if (data[i] != null) 
                      {
                        let x = data[i]
                        let dpId = i
                        let type = x.type
                        let name = x.name
                        let dpBool:DeviceDPBoolData|null = null
                        let dpEnum:DeviceDPEnumData|null = null
                        let dpValue:DeviceDPValueData|null = null
                        if (type == 'bool') 
                        {
                          dpBool = new DeviceDPBoolData(x.data['true'],x.data['false'])
                        }
                        else if (type == 'enum') 
                        {
                          let m = new Map<string,string>()
                          
                          for (let i=0 ; i < 100 ; i++) 
                          {
                            if (x.data[i] != null) 
                            {
                              let o = x.data[i]
                              m.set(o.key,o.value)
                            }
                          }
                          dpEnum = new DeviceDPEnumData(m)
                        }
                        else if (type == 'value') 
                        {
                          dpValue = new DeviceDPValueData(x.data.max,x.data.min,x.data.step,x.data.unit)
                        }
                        let deviceDp = new DeviceDP(dpId,name,type,dpBool,dpEnum,dpValue)
                        dps.push(deviceDp)
                      }
                      
                    }
                    let device = new Device(name,id,dps)
                    r.devices.push(device)
                });
                if (i+1 == this.rooms.length && (j+1) == this.rooms[this.rooms.length-1].length) {
                    this.getRoomsMoods()
                }
            })
        } 
    }
  }

  tabChanged(event:any) {
    console.log("tab changed")
    if (event.index == 0) {
      console.log("all clicked")
      this.allMoods = []
      this.displayedMoods = []
      this.rooms.forEach((roomGroup) => 
      {
        roomGroup.forEach((room) => 
          {
            this.allMoods = this.allMoods.concat(room.moods)
          })
      })
      
      this.temp = this.allMoods
      this.updateDisplayedMoods();
    }
    else {
      console.log("by room clicked")
    }
  }

  setSelectedRoom(room:ROOMCLASS) {
    MoodsManagerComponent.selectedRoom = room
  }

  getSelectedRoom () {
    return MoodsManagerComponent.selectedRoom
  }

  decreaseHours() 
  {
    let h = Number(this.hour)
    if (h > 0) 
    {
      h = h-1
        if (h < 10) 
        {
          this.hour = '0'+h
        }
        else 
        {
          this.hour = h.toString() 
        }
    }
    else if (h == 0) 
    {
      h = 23
      this.hour = '23'
    }
  }
  increaseHours() 
  {
    let h = Number(this.hour)
    if (h < 23) 
    {
      h = h + 1
      if (h < 10) 
      {
        this.hour = '0'+h
      }
      else 
      {
        this.hour = h.toString()
      }
    }
    else if (h == 23)
    {
      h = 0
      this.hour = '00'
    }
  }
  decreaseMinutes() 
  {
    let m = Number(this.minute)
    if (m > 0) 
    {
      m = m-1
        if (m < 10) 
        {
          this.minute = '0'+m
        }
        else 
        {
          this.minute = m.toString() 
        }
    }
    else if (m == 0) 
    {
      m = 0
      this.minute = '59'
    }
  }
  increaseMinutes() 
  {
    let m = Number(this.minute)
    if (m < 59) 
    {
      m = m + 1
        if (m < 10) 
        {
          this.minute = '0'+m
        }
        else 
        {
          this.minute = m.toString() 
        }
    }
    else if (m == 59) 
    {
      m = 0
      this.minute = '00'
    }
  }

  getIsSelected(room:ROOMCLASS) 
  {
    for (let j=0 ; j < this.selectedRooms.length ; j++) 
    {
      if (this.selectedRooms[j].id == room.id) 
      {
        return true
      }
    }
    return false
  }

  checkChanged(event:Event , roomGroup:ROOMCLASS[]) 
  {
    const checked = (event.target as HTMLInputElement).checked;
    if (checked) {

      roomGroup.forEach(room => {
        if (!this.selectedRooms.includes(room)) {
          this.selectedRooms.push(room);
        }
      });

    } else {

      this.selectedRooms = this.selectedRooms.filter(
        room => !roomGroup.includes(room)
      );

    }
    this.selectedRooms = [...this.selectedRooms];
    console.log(this.selectedRooms.length)
  }

  selectAllRooms() 
  {
    let tot = 0
    this.rooms.forEach(rs =>
    {
      tot = tot + rs.length
    })
    if (tot == this.selectedRooms.length) 
    {
      // all selected
      this.selectedRooms = []
      this.allSelected = false
    }
    else 
    {
      this.selectedRooms = []
      this.rooms.forEach(rs =>
      {
        this.selectedRooms = this.selectedRooms.concat(rs)
      })
      this.allSelected = true
    }
  }
  
  deviceDpSelected(event:Event,device:Device,dp:DeviceDP,j:number) 
  {
    const checked = (event.target as HTMLInputElement).checked;
    dp.selected = checked
    if (checked) 
    {
      let action = new Action(j,device.id,dp.dpId.toString(),dp.selected.toString(),device.name)
      this.demandedActions.push(action)
      console.log("add")
    }
    else 
    {
      for (let i =0 ; i < this.demandedActions.length; i++) 
      {
        console.log(this.demandedActions[i].dp+" "+dp.dpId)
        if (this.demandedActions[i].dp == dp.dpId.toString() && this.demandedActions[i].deviceName == device.name) 
        {
          this.demandedActions.splice(i,1)
        }
      }
    }
  }

  statusChenged(device:Device,dp:DeviceDP,i:number,j:number,status:boolean) 
  {
    this.demandedActions.forEach(a=>
      {
        if (a.deviceId == device.id && a.dp == dp.dpId.toString()) 
        {
          a.value = status.toString()
        }
      })
    this.demandedActions.forEach(a => {
      console.log(a.deviceName+" "+a.deviceId+" "+a.dp+" "+a.number+" "+a.value)
    })
  }

  setNewMoodName(event:any) 
  {
    event.target.value = event.target.value.replace(/[^A-Za-z]/g, '');
    this.newMoodName = event.target.value
  }

  sendAddOrder() 
  {
    let loops = this.getLoop()
    if (loops == '0000000') 
    {
      this.dialog.open(UserDialogComponent, { data: { title: this.getTranslation("pleaseSelectDays"), theMessage: this.getTranslation("pleaseSelectDays") } })
      return
    }
    if (this.demandedActions == null || this.demandedActions.length == 0) 
    {
      this.dialog.open(UserDialogComponent, { data: { title: this.getTranslation("noActionCreated"), theMessage: this.getTranslation("noActionCreated") } })
      return
    }
    if (this.newMoodName == '') 
    {
      this.dialog.open(UserDialogComponent, { data: { title: this.getTranslation("pleaseEnterMoodName"), theMessage: this.getTranslation("pleaseEnterMoodName") } })
      return
    } 
    console.log("actions = "+this.demandedActions.length)
    let time = this.hour+":"+this.minute
    let conditions:Condition[] = []
    conditions.push(new Condition(1,'schedule',undefined,undefined,undefined,undefined,undefined,undefined,loops,time,'Asia/Riyadh'))
    for (let i = 0 ; i < this.selectedRooms.length ; i++) {
        let actions:Action[] = []
        const room = this.selectedRooms[i]; 
        for (let j = 0 ; j < this.demandedActions.length; j++) {
            const act = this.demandedActions[j]
            const deviceNameTemp = act.deviceName?.replace(/^\d+/, "");
            var device:any = null
            room.devices.forEach(d => {
                const deviceName = d.name?.replace(/^\d+/, "");
                if (deviceNameTemp == deviceName) {
                    device = d
                }
            })
            if (device != null) {
                actions.push(new Action((i+1),device.id,act.dp,act.value,device.name))
            }
            else {
                this.dialog.open(UserDialogComponent, { data: { title: "error", theMessage: act.deviceName+" not found in room " + room.RoomNumber } })
                return
            }
        }
        let mfm = new MoodForManage('',room.RoomNumber+this.newMoodName+this.random,1,true,'',conditions,actions,MoodsManagementOperation.add,room.RoomNumber)
        this.fb.getMoodCreationReference(mfm).set(mfm)
    }
    this.clearScreen()
    this.dialog.open(UserDialogComponent, { data: { title: this.getTranslation("orderSentSuccessfully"), theMessage: this.getTranslation("orderSentSuccessfullyAndUnderProcess") } })
  }

  getLoop() 
  {
      let loops = ''
      if (this.sunday) 
      {
        loops = loops + '1'
      }
      else 
      {
        loops = loops + '0'
      }
      if (this.monday) 
      {
        loops = loops + '1'
      }
      else 
      {
        loops = loops + '0'
      }
      if (this.tuesday) 
      {
        loops = loops + '1'
      }
      else 
      {
        loops = loops + '0'
      }
      if (this.wednesday) 
      {
        loops = loops + '1'
      }
      else 
      {
        loops = loops + '0'
      }
      if (this.thursday) 
      {
        loops = loops + '1'
      }
      else 
      {
        loops = loops + '0'
      }
      if (this.friday) 
      {
        loops = loops + '1'
      }
      else 
      {
        loops = loops + '0'
      }
      if (this.saturday) 
      {
        loops = loops + '1'
      }
      else 
      {
        loops = loops + '0'
      }
      console.log(loops)
      return loops
  }

  clearScreen() {
    this.selectedRoomForCreat.devices.forEach( (device:any) =>
    {
        device.dps.forEach((dp:any) =>
        {
            dp.selected = false
        })
    })
    this.selectedRooms.forEach(r =>
    {
        r.devices.forEach(d => 
        {
            d.dps.forEach(dp =>
            {
                dp.selected = false
            })
        })
    })
    for (let i=0; i < this.rooms.length; i++) {
        let checkbox = document.getElementById("floor"+i)
        checkbox != null ? (checkbox as HTMLInputElement).checked = false :  null
    }
    for (let i=0;i<this.selectedRoomForCreat.devices.length;i++) {
        for (let j=0;j<this.selectedRoomForCreat.devices[i].dps.length;j++) {
              let check = document.getElementById('dpCheck'+i+j)
              console.log(check == null)
              check != null ? (check as HTMLInputElement).checked = false : null
        }
    }
    this.selectedRooms = []
    this.selectedRoomForCreat = this.rooms[0][0]
    this.saturday = this.sunday = this.monday = this.tuesday = this.wednesday = this.thursday = this.friday = false;
    this.hour = '12'; this.minute = '30';
    this.newMoodName = ''
    let n = document.getElementById("moodName")
    n != null ? (n as (HTMLInputElement)).value = '': null
    this.demandedActions = []; this.demandedConditions = [];
    this.random = Math.floor(Math.random() * (9999 - 1000 + 1)) + 1000;
  }
}
