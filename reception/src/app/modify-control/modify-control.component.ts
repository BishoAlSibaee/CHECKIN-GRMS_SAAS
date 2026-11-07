import { HttpClient } from '@angular/common/http';
import { Component, Inject } from '@angular/core';
import { AppCheck } from '@angular/fire/app-check';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { FLOOR } from '../FLOOR';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { Texts } from '../texts';
import { USER } from '../USER';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-modify-control',
  templateUrl: './modify-control.component.html',
  styleUrls: ['./modify-control.component.css']
})
export class ModifyControlComponent {

  User:USER
  DarkColor:string
  BlueColor:string
  GreenColor:string
  Buildings:BUILDING[]=[]
  SelectedBuildings:BUILDING[]=[]
  Building:BUILDING|any
  Floors:FLOOR[]=[]
  SelectedFloors:FLOOR[]=[]
  Floor:FLOOR|any
  Rooms:ROOMCLASS[]=[]
  SelectedRooms:ROOMCLASS[]=[]
  Room:ROOMCLASS|any
  MyTexts:Texts

  constructor(
    private client: HttpClient,
    public dialog: MatDialog,
    private dialogref: MatDialogRef<ModifyControlComponent>,
    public dd: UserDialogComponent,
    private router: Router,
    public main: MainPageComponent,
    @Inject(MAT_DIALOG_DATA) public data:USER
  ) {
    this.User = data
    this.DarkColor = AppComponent.DarkColor
    this.BlueColor = AppComponent.BlueColor
    this.GreenColor = AppComponent.GreenColor
    this.MyTexts = new Texts()
    for (let i=0;i<AppComponent.Buildings.length;i++) {
      this.Buildings.push(AppComponent.Buildings[i])
    }
    for (let i=0;i<AppComponent.Floors.length;i++) {
      this.Floors.push(AppComponent.Floors[i])
    }
    for (let i=0;i<AppComponent.Rooms.length;i++) {
      for (let j=0;j<AppComponent.Rooms[i].length;j++) {
        this.Rooms.push(AppComponent.Rooms[i][j])
      }
    }
  }

  ngOnInit() {
    this.setLanguage()
  }

  addBuilding(building:BUILDING){
    if (this.SelectedBuildings.includes(building)) {
      for (let i=0;i<this.SelectedBuildings.length;i++) {
        if (this.SelectedBuildings[i].id == building.id) {
          this.SelectedBuildings.splice(i,1)
          break
        }
      }
    }
    else {
      this.SelectedBuildings.push(building)
      this.deleteBuildingFromBuildingList(this.Buildings, building)
      this.deleteBuildingFloorsFromList(this.SelectedFloors,building,this.Floors)
      this.deleteBuildingRoomsFromList(this.SelectedRooms, building,this.Rooms)
    }
  }

  deleteBuilding(building:BUILDING){
    for (let i=0;i<this.SelectedBuildings.length;i++) {
      if (this.SelectedBuildings[i].id == building.id) {
        this.SelectedBuildings.splice(i,1)
        this.addBuildingToBuildingList(this.Buildings, building)
        break
      }
    }
  }

  addFloor(floor:FLOOR){
    if (this.SelectedFloors.includes(floor)) {
      for (let i=0;i<this.SelectedFloors.length;i++) {
        if (this.SelectedFloors[i].id == floor.id) {
          this.SelectedFloors.splice(i,1)
          break
        }
      }
    }
    else {
      this.SelectedFloors.push(floor)
      this.deleteFloorFromFloorList(this.Floors, floor)
      this.deleteFloorRoomsFromList(this.SelectedRooms, floor,this.Rooms)
      this.deleteFloorBuildingFromList(this.SelectedBuildings, floor,this.Buildings)
    }
  }

  deleteFloor(floor:FLOOR){
    for (let i=0;i<this.SelectedFloors.length;i++) {
      if (this.SelectedFloors[i].id == floor.id) {
        this.SelectedFloors.splice(i,1)
        this.addFloorToFloorList(this.Floors, floor)
        break
      }
    }
  }

  addRoom(room:ROOMCLASS){
    if (this.SelectedRooms.includes(room)) {
      for (let i=0;i<this.SelectedRooms.length;i++) {
        if (this.SelectedRooms[i].id == room.id) {
          this.SelectedRooms.splice(i,1)
          break
        }
      }
    }
    else {
      this.SelectedRooms.push(room)
      this.deleteRoomFromRoomList(this.Rooms, room)
      this.deleteroomBuildingFromList(this.SelectedBuildings, room,this.Buildings)
      this.deleteroomFloorFromList(this.SelectedFloors, room,this.Floors)
    }
  }

  deleteRoom(room:ROOMCLASS){
    for (let i=0;i<this.SelectedRooms.length;i++) {
      if (this.SelectedRooms[i].id == room.id) {
        this.SelectedRooms.splice(i,1)
        this.addRoomToRoomList(this.Rooms, room)
        break
      }
    }
  }

  closeDialog(){
    this.dialogref.close()
  }

  modifyUser(){
    let rooms:ROOMCLASS[] = []
    let newRooms = undefined
    if (this.SelectedBuildings != undefined && this.SelectedBuildings.length > 0) {
      if (AppComponent.Buildings.length == this.SelectedBuildings.length) {
        newRooms = "all"
      }
      else {
        for (let i=0;this.SelectedBuildings.length;i++) {
          for (let j=0;AppComponent.Rooms.length;j++) {
            for (let y=0;y<AppComponent.Rooms[j].length;y++) {
              if (this.SelectedBuildings[i].id == AppComponent.Rooms[j][y].building_id) {
                rooms.push(AppComponent.Rooms[j][y])
              }
            }
          }
        }
      }
    }

    if (this.SelectedFloors != undefined && this.SelectedFloors.length > 0) {
      if (AppComponent.Floors.length == this.SelectedFloors.length) {
        newRooms = "all"
      }
      else {
        for (let i=0;i<this.SelectedFloors.length;i++) {
          for (let j=0;j<AppComponent.Rooms.length;j++) {
            for (let y=0;y<AppComponent.Rooms[j].length;y++) {
              if (this.SelectedFloors[i].id == AppComponent.Rooms[j][y].floor_id) {
                rooms.push(AppComponent.Rooms[j][y])
              }
            }
          }
        }
      }
    }

    if (this.SelectedRooms != undefined && this.SelectedRooms.length > 0) {
      let roomsTotal = 0
      for (let i=0;i<AppComponent.Rooms.length;i++) {
        roomsTotal = roomsTotal + AppComponent.Rooms[i].length
      }
      if (roomsTotal == this.SelectedRooms.length) {
        newRooms = "all"
      }
      else {
        for (let i=0;i<this.SelectedRooms.length;i++) {
            rooms.push(this.SelectedRooms[i])
        }
      }
    }

    if (rooms.length == 0 && newRooms == undefined) {
      this.dialog.open(UserDialogComponent,{data:{title :"Failed",theMessage:"please select rooms"} })
      return
    }

    for (let i=0 ; i<rooms.length;i++) {
      if (i == 0) {
        newRooms = rooms[i].RoomNumber
      }
      else {
        newRooms = newRooms + "-" + rooms[i].RoomNumber
      }
    }
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlUsers + "modifyUserControl"
    let params = new FormData()
    params.append("user_id", this.User.id)
    params.append("new_rooms", newRooms)
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent,{data:{title :"Done",theMessage: "user updated successfully"} })
        d.afterClosed().subscribe(()=>{
          this.dialogref.close("1")
        })
      }
      else {
        this.dialog.open(UserDialogComponent,{data:{title :"Failed",theMessage:result.error} })
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent,{data:{title :"Failed",theMessage:e} })
    }})
  }

  setLanguage() {
    let q = document.getElementById('modifyControl')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 219) : null 
    let w = document.getElementById('buildingsLabel')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 10) : null 
    let z = document.getElementById('buildingsLabel2')
    z != null ? z.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 10) : null 
    let e = document.getElementById('floorsLabel')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 11) : null
    let x = document.getElementById('floorsLabel2')
    x != null ? x.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 11) : null
    let r = document.getElementById('roomsLabel')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 13) : null
    let c = document.getElementById('roomsLabel2')
    c != null ? c.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 13) : null
    // let t = document.getElementById('department00') 
    // t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 133) : null
    let u = document.getElementById('cancel')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let i = document.getElementById('add')
    i != null ? i.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 155) : null
  }

  getBuilding(floor:FLOOR){
    let res = ""
    for (let i=0;i<this.Buildings.length;i++) {
      if (floor.building_id == this.Buildings[i].id) {
          res = this.Buildings[i].buildingName
      }
    }
    return res 
  }

  deleteFloorRoomsFromList(rooms:ROOMCLASS[],floor:FLOOR,roomsAdd:ROOMCLASS[]){
    let i = 0
    while (i < rooms.length) {
      if (rooms[i].floor_id == floor.id) {
        roomsAdd.push(rooms[i])
        this.sortRooms(roomsAdd)
        rooms.splice(i,1)
      }
      else {
        i++
      }
    }
    return rooms
  }

  deleteBuildingRoomsFromList(rooms:ROOMCLASS[],building:BUILDING,roomsAdd:ROOMCLASS[]){
    let i = 0
    while (i < rooms.length) {
      if (rooms[i].building_id == building.id) {
        roomsAdd.push(rooms[i])
        this.sortRooms(roomsAdd)
        rooms.splice(i,1)
      }
      else {
        i++
      }
    }
    return rooms
  }

  deleteBuildingFloorsFromList(floors:FLOOR[],building:BUILDING,floorsAdd:FLOOR[]){
    let i = 0
    while (i < floors.length) {
      if (floors[i].building_id == building.id) {
        floorsAdd.push(floors[i])
        this.sortFloors(floorsAdd)
        floors.splice(i,1)
      }
      else {
        i++
      }
    }
    return floors
  }

  deleteFloorBuildingFromList(buildings:BUILDING[],floor:FLOOR,buildingsAdd:BUILDING[]){
    let i = 0
    while (i < buildings.length) {
      if (buildings[i].id == floor.building_id) {
        buildingsAdd.push(buildings[i])
        this.sortBuildings(buildingsAdd)
        buildings.splice(i,1)
      }
      else {
        i++
      }
    }
    return buildings
  }

  deleteroomBuildingFromList(buildings:BUILDING[],room:ROOMCLASS,buildingsAdd:BUILDING[]) {
    let i = 0
    while (i < buildings.length) {
      if (buildings[i].id == room.building_id) {
        buildingsAdd.push(buildings[i])
        this.sortBuildings(buildingsAdd)
        buildings.splice(i,1)
      }
      else {
        i++
      }
    }
    return buildings
  }

  deleteroomFloorFromList(floors:FLOOR[],room:ROOMCLASS,floorsAdd:FLOOR[]){
    let i = 0
    while (i < floors.length) {
      if (floors[i].id == room.floor_id) {
        floorsAdd.push(floors[i])
        this.sortFloors(floorsAdd)
        floors.splice(i,1)
      }
      else {
        i++
      }
    }
    return floors
  }

  deleteBuildingFromBuildingList(buildings:BUILDING[],building:BUILDING) {
    let i = 0
    while (i < buildings.length) {
      if (buildings[i].id == building.id) {
        buildings.splice(i,1)
      }
      else {
        i++
      }
    }
    return buildings
  }

  deleteFloorFromFloorList(floors:FLOOR[],floor:FLOOR){
    let i = 0
    while (i < floors.length) {
      if (floors[i].id == floor.id) {
        floors.splice(i,1)
      }
      else {
        i++
      }
    }
    return floors
  }

  deleteRoomFromRoomList(rooms:ROOMCLASS[],room:ROOMCLASS){
    let i = 0
    while (i < rooms.length) {
      if (rooms[i].id == room.id) {
        rooms.splice(i,1)
      }
      else {
        i++
      }
    }
    return rooms
  }

  addBuildingToBuildingList(buildings:BUILDING[],building:BUILDING) {
    buildings.push(building)
    this.sortBuildings(buildings)
    return buildings
  }

  addFloorToFloorList(floors:FLOOR[],floor:FLOOR){
    floors.push(floor)
    this.sortFloors(floors)
    return floors
  }

  addRoomToRoomList(rooms:ROOMCLASS[],room:ROOMCLASS) {
    rooms.push(room)
    this.sortRooms(rooms)
    return rooms
  }

  sortBuildings(buildings:BUILDING[]){
    for (let i=0;i<buildings.length;i++) {
        for (let j=0;j<buildings.length-i-1;j++) {
          if (buildings[j].id > buildings[j+1].id) {
            let temp:BUILDING = buildings[j]
            buildings[j] = buildings[j+1]
            buildings[j+1] = temp
          }
        }
    }
  }

  sortFloors(floors:FLOOR[]){
    for (let i=0;i<floors.length;i++) {
        for (let j=0;j<floors.length-i-1;j++) {
          if (floors[j].id > floors[j+1].id) {
            let temp:FLOOR = floors[j]
            floors[j] = floors[j+1]
            floors[j+1] = temp
          }
        }
    }
  }

  sortRooms(rooms:ROOMCLASS[]){
    for (let i=0;i<rooms.length;i++) {
        for (let j=0;j<rooms.length-i-1;j++) {
          if (rooms[j].id > rooms[j+1].id) {
            let temp:ROOMCLASS = rooms[j]
            rooms[j] = rooms[j+1]
            rooms[j+1] = temp
          }
        }
    }
  }
}
