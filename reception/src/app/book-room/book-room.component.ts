import { DatePipe } from '@angular/common';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Component, Inject, OnInit, Input, EventEmitter } from '@angular/core';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { MatDialog, MatDialogConfig, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { MAT_RADIO_DEFAULT_OPTIONS } from '@angular/material/radio';
import { Router } from '@angular/router';
import { AddNewClientComponent } from '../add-new-client/add-new-client.component';
import { AdditionalRoomsComponent } from '../additional-rooms/additional-rooms.component';
import { AppComponent } from '../app.component';
import { BokingClientSearchComponent } from '../boking-client-search/boking-client-search.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { SUITECLASS } from '../SUITECLASS';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import {MatButtonModule} from '@angular/material/button';
import { ThemePalette } from '@angular/material/core';
import { SendMessageDialogComponent } from '../send-message-dialog/send-message-dialog.component';
import { Translates } from '../Translates';
import { Languages } from '../Languages';


@Component({
  selector: 'app-book-room',
  templateUrl: './book-room.component.html',
  styleUrls: ['./book-room.component.css'],
  providers: [DatePipe] //,{provide:MAT_RADIO_DEFAULT_OPTIONS,useValue:{color:'black',}}
})
export class BookRoomComponent implements OnInit {
  firstName : any
  lastName : any
  mobile : any
  email : any
  IdType : any
  IdNumber : any
  Today : Date;
  nights : any
  StartDate : any
  // the arrival can be a later day: the reservation then waits for its day and the room is not occupied now
  MinDate : any
  EndDate : any
  FireBaseRoom : any // firebase.database.Reference;
  FireBaseSuite: any
  Room
  additionalRoomsHidden : any
  ClientId = 0
  AdditionalRooms : any[] = []
  RoomOrSuite = 1
  ClientCase = 0
  IdTypes = ["ID", "PASSPORT"]
  RoomOrSuiteHidden = false
  MyTexts: Texts
  DarkColor:string
  color = "white"
  ClientControl = false
  CardLink = 0
  loading = 0
  LANGUAGE = "en"
  translates:Translates
  isOrderSent = false

  constructor
    (
      private dialogRef: MatDialogRef<BookRoomComponent>,
      private client: HttpClient,
      private router: Router,
      private dialog: MatDialog,
      private datePipe: DatePipe,
      public db: AngularFireDatabase,
      @Inject(MAT_DIALOG_DATA) public data : any
    ) {
      this.DarkColor = AppComponent.DarkColor
      this.Room = data
      this.MyTexts = new Texts()
      this.Today = new Date()
      this.translates = new Translates()
  }

  ngOnInit() {
    let l = localStorage.getItem('Language')
    if (l != null) {
      if (l == "1") {
        this.LANGUAGE = "en"
      }
      else if (l == "2") {
        this.LANGUAGE = "ar"
      }
    }
    this.setLanguage()
    this.Today = new Date();
    this.StartDate = this.datePipe.transform(this.Today, 'yyyy-MM-dd')
    this.MinDate = this.StartDate
    if (this.Room.SuiteStatus == 1) {
      this.RoomOrSuiteHidden = false;
    }
    else {
      this.RoomOrSuiteHidden = true;
    }
    this.additionalRoomsHidden = true;
    this.AdditionalRooms = []
    if (AppComponent.ProjectVariables.GuestApp == 1) {
      this.ClientControl = true
    }
    else {
      this.ClientControl = false
    }
  }

  closeDialog() {
    this.dialogRef.close()
  }

  setEndDate() {
    let end = new Date(this.StartDate + 'T00:00:00');
    end.setDate(end.getDate() + Number(this.nights))
    this.EndDate = this.datePipe.transform(end, 'yyyy-MM-dd')
  }

  async checkIn() {
    if (this.firstName == null || this.firstName == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter First Name", theMessage: "Please Enter First Name " } });
    }
    else if (this.lastName == null || this.lastName == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Last Name", theMessage: "Please Enter Last Name " } });
    }
    else if (this.mobile == null || this.mobile == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Mobile Number", theMessage: "Please Enter Mobile Number " } });
    }
    else if (this.IdNumber == null || this.IdNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Id Number", theMessage: "Please Enter Id Number " } });
    }
    else if (this.nights == null || this.nights == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Number of Nights", theMessage: "Please Enter Number of Nights" } });
    }
    else if (this.RoomOrSuite == 2 && this.StartDate > this.MinDate) {
      this.dialog.open(UserDialogComponent, { data: { title: "Later date", theMessage: "A suite can only be reserved from today for now." } });
    }
    else {
      if (!this.isOrderSent) {
        this.isOrderSent = true
        if (this.RoomOrSuite == 1) {
          let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+this.Room.Building+"/F"+this.Room.Floor+"/R"+this.Room.RoomNumber+"/message")
          let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+this.Room.Building+"/F"+this.Room.Floor+"/R"+this.Room.RoomNumber+"/loading")
          let url = AppComponent.apiUrlReservation + "addRoomReservation"
          let params = new FormData()
          params.append("room_id", this.Room.id)
          params.append("first_name", this.firstName)
          params.append("last_name", this.lastName)
          params.append("mobile", this.mobile)
          params.append("id_type", this.IdType)
          params.append("id_number", this.IdNumber)
          params.append("start_date", this.StartDate)
          params.append("nights", this.nights)
          params.append("client_id", this.ClientId.toString())
          params.append("my_token", AppComponent.MyToken)
          params.append("multi_rooms", "0")
          params.append("add_rooms_ids","0")
          params.append("guest_control", this.CardLink.toString())
          if (this.AdditionalRooms.length > 0) {
            let AddRoomsId = "";
            for (let i = 0; i < this.AdditionalRooms.length; i++) {
                AddRoomsId += this.AdditionalRooms[i].id;
                if ((i + 1) != this.AdditionalRooms.length) {
                  AddRoomsId += "-";
                }
            }
            params.append("multi_rooms", "1")
            params.append("add_rooms_ids", AddRoomsId)
          }
          ROOM_LOADING_REF.set(1)
          this.loading = 1
          this.client.post<any>(url,params).subscribe({next:(result)=>{ 
            console.log(result)
            this.loading = 0
            ROOM_LOADING_REF.set(0)
            if (result.result == "failed") {
              this.isOrderSent = false
              ROOM_MESSAGE_REF.set(this.translates.getTranslation("reservationFailedTitle",this.LANGUAGE))
              setTimeout(()=>{ROOM_MESSAGE_REF.set("")},(1000*5))
              this.dialog.open(UserDialogComponent,{data:{title:this.translates.getTranslation("reservationFailedTitle",this.LANGUAGE),theMessage: this.translates.getTranslation("reservationFailedMessage",this.LANGUAGE)+"\n"+result.error}})
            }
            else if (result.stage == "upcoming") {
              // a reservation for a later day: nothing happens in the room now
              this.dialogRef.close(null)
              this.dialog.open(UserDialogComponent, { data: { title: "Reservation saved", theMessage: "The reservation starts on " + this.StartDate + ". The room is taken at the check-in time of the hotel; the guest has his code now." } })
            }
            else {
              this.dialogRef.close(result.reservation)
              if (AppComponent.ProjectVariables.GuestApp == 1 && AppComponent.ProjectVariables.PowerSaver == 0) {
                ROOM_MESSAGE_REF.set(this.translates.getTranslation("reservationDoneSMS",this.LANGUAGE))
              }
              else {
                ROOM_MESSAGE_REF.set(this.translates.getTranslation("reservationDone",this.LANGUAGE))
              }
              setTimeout(()=>{ROOM_MESSAGE_REF.set("")},(1000*5))
            }
          },error:(e)=>{
            console.log(e)
            this.isOrderSent = false
            this.loading = 0
            ROOM_LOADING_REF.set(0)
            ROOM_MESSAGE_REF.set(this.translates.getTranslation("reservationFailedTitle",this.LANGUAGE))
            setTimeout(()=>{ROOM_MESSAGE_REF.set("")},(1000*5))
            this.dialog.open(UserDialogComponent, { data: { title: this.translates.getTranslation("reservationFailedTitle",this.LANGUAGE), theMessage: this.translates.getTranslation("reservationFailedMessage",this.LANGUAGE) + "\n"+e } })
          }})
        }
        else if (this.RoomOrSuite == 2) {
          let ROOM_MESSAGE_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+this.Room.Building+"/F"+this.Room.Floor+"/R"+this.Room.RoomNumber+"/message")
          let ROOM_LOADING_REF = this.db.object("/" + localStorage.getItem("Hotel")+"/Rooms/B"+this.Room.Building+"/F"+this.Room.Floor+"/R"+this.Room.RoomNumber+"/loading")
          this.loading = 1
          let url = AppComponent.apiUrlReservation + "addSuiteReservation"
          let params = new FormData()
          params.append("suite_id", this.Room.SuiteId)
          params.append("first_name", this.firstName)
          params.append("last_name", this.lastName)
          params.append("mobile", this.mobile)
          params.append("id_type", this.IdType)
          params.append("id_number", this.IdNumber)
          params.append("start_date", this.StartDate)
          params.append("nights", this.nights)
          params.append("client_id", this.ClientId.toString())
          params.append("my_token", AppComponent.MyToken)
          params.append("multi_rooms", "0")
          params.append("add_rooms_ids","0")
          params.append("guest_control", this.CardLink.toString())
          if (this.AdditionalRooms.length > 0) {
            let AddRoomsId = "";
            for (let i = 0; i < this.AdditionalRooms.length; i++) {
                AddRoomsId += this.AdditionalRooms[i].id;
                if ((i + 1) != this.AdditionalRooms.length) {
                  AddRoomsId += "-";
                }
            }
            params.append("multi_rooms", "1")
            params.append("add_rooms_ids", AddRoomsId)
          }
          ROOM_LOADING_REF.set(1)
          this.client.post<any>(url,params).subscribe({next:(result)=>{
            console.log(result)
            this.loading = 0
            ROOM_LOADING_REF.set(0)
            if (result.result == "failed") {
              this.isOrderSent = false
              ROOM_MESSAGE_REF.set(this.translates.getTranslation("reservationFailedTitle",this.LANGUAGE))
              setTimeout(()=>{ROOM_MESSAGE_REF.set("")},(1000*5))
              this.dialog.open(UserDialogComponent,{data:{title:this.translates.getTranslation("reservationFailedTitle",this.LANGUAGE),theMessage: this.translates.getTranslation("reservationFailedMessage",this.LANGUAGE)+"\n"+result.error}})
            }
            else {
              this.dialogRef.close(result.reservation)
              if (AppComponent.ProjectVariables.GuestApp == 1 && AppComponent.ProjectVariables.PowerSaver == 0) {
                ROOM_MESSAGE_REF.set(this.translates.getTranslation("reservationDoneSMS",this.LANGUAGE))
              }
              else {
                ROOM_MESSAGE_REF.set(this.translates.getTranslation("reservationDone",this.LANGUAGE))
              }
              setTimeout(()=>{ROOM_MESSAGE_REF.set("")},(1000*5))
            }
          },error:(e)=>{
            this.isOrderSent = false
            this.loading = 0
            ROOM_LOADING_REF.set(0)
            ROOM_MESSAGE_REF.set(this.translates.getTranslation("reservationFailedTitle",this.LANGUAGE))
            setTimeout(()=>{ROOM_MESSAGE_REF.set("")},(1000*5))
            this.dialog.open(UserDialogComponent, { data: { title: this.translates.getTranslation("reservationFailedTitle",this.LANGUAGE), theMessage: this.translates.getTranslation("reservationFailedMessage",this.LANGUAGE) + "\n"+e } })
          }})
          
        }
      }
    }
  }

  openCardDialog() {

  }

  onSelectClientCase() {
    if (this.ClientCase == 1) {
      let d = this.dialog.open(BokingClientSearchComponent,{
        width:'37%'
      });
      d.afterClosed().subscribe(data => {
        if (data != null) {
          console.log(data)
          this.firstName = data.FirstName;
          this.lastName = data.LastName;
          this.mobile = data.Mobile;
          this.email = data.Email;
          if (data.IdType == "ID") {
            this.IdType = "ID";
          }
          else {
            this.IdType = "PASSPORT";
          }
          this.IdNumber = data.IdNumber;
          this.ClientId = data.id
        }
        else {
          this.ClientCase = 3
        }
      });
    }
    else {
      let d = this.dialog.open(AddNewClientComponent,{
        width:'37%'
      });
      d.afterClosed().subscribe(data => {
        if (data != null) {
          console.log(data)
          this.firstName = data.FirstName;
          this.lastName = data.LastName;
          this.mobile = data.Mobile;
          this.email = data.Email;
          if (data.IdType == "ID") {
            this.IdType = "ID";
          }
          else {
            this.IdType = "PASSPORT";
          }
          this.IdNumber = data.IdNumber;
          this.ClientId = data.id;
        }
        else {
          this.ClientCase = 3
        }
      });
    }
  }

  addRooms() {
    let dconf = new MatDialogConfig()
    dconf.data = this.Room
    dconf.width = "50%"
    let d = this.dialog.open(AdditionalRoomsComponent, dconf)
    d.afterClosed().subscribe(data => {
      this.AdditionalRooms = this.AdditionalRooms.concat(data)
      if (this.AdditionalRooms.length > 0) {
        this.additionalRoomsHidden = false
      }
      else {
        this.additionalRoomsHidden = true
      }
    })
  }

  deleteRoom(room : ROOMCLASS) {
    try {
      for (let i = 0; i < this.AdditionalRooms.length; i++) {
        if (room.RoomNumber == this.AdditionalRooms[i].RoomNumber) {
          this.AdditionalRooms.splice(i, 1);
        }
      }
    } catch (error) {

    }
  }

  setLanguage() {
    let q = document.getElementById('checkinRoom')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 143) : null
    let w = document.getElementById('guestIn')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 36) : null
    let e = document.getElementById('idType')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 144) : null
    let t = document.getElementById('idNumber') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 145) : null 
    let y = document.getElementById('bookingInformation')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 146) : null
    let u = document.getElementById('night')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 38) : null 
    let i = document.getElementById('chechOutDate')
    i != null ? i.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 147) : null 
    let o = document.getElementById('additionalRooms')
    o != null ? o.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 41) : null 
    let p = document.getElementById('cancel')
    p != null ? p.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let a = document.getElementById('add')
    a != null ? a.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null 
    let s = document.getElementById('firstName')
    s != null ? s.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 148) : null 
    let d = document.getElementById('lastName') 
    d != null ? d.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 149) : null 
    let f = document.getElementById('mobile')
    f != null ? f.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 132) : null
    let g = document.getElementById('email')
    g != null ? g.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 150) : null 
    let h = document.getElementById('checkInDate')
    h != null ? h.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 151) : null
    let v = document.getElementById('checkin')
    v != null ? v.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 37) : null
  }

  getSuite(suites:SUITECLASS[][],suiteId:number) {
    let suite = null
    for (let i=0;i<suites.length;i++) {
      for (let j=0;j<suites[i].length;j++) {
          if (suites[i][j].id == suiteId) {
            suite = suites[i][j]
            return suite
          }
      }
    }
    return suite
  }

  setLoadingHidden() {
    if (this.loading == 1) {
      return "block"
    }
    return "none"
  }
} 
