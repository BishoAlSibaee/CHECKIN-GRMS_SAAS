import { Component } from '@angular/core';
import { AppComponent } from '../app.component';
import { FormsModule } from '@angular/forms';

import { PROJECTVARIABLES } from '../PROJECTVARIABLES';
import { HttpClient } from '@angular/common/http';
import { MatDialog } from '@angular/material/dialog';
import { MessageDialogComponent } from '../message-dialog/message-dialog.component';
import { ActivatedRoute, Router } from '@angular/router';
import { ROOMCLASS } from '../ROOMCLASS';
import { Texts } from '../Texts';
import { LoadingDialogComponent } from '../loading-dialog/loading-dialog.component';
import { Reservation } from '../Reservation';
import { SessionService } from '../session.service';

@Component({
  selector: 'app-login',
  templateUrl: './login.component.html',
  styleUrls: ['./login.component.css'],
  standalone: true,
  imports: [FormsModule]
})


export class LoginComponent {
  title = AppComponent.title
  ProjectName = AppComponent.ProjectName
  MobileNumber: string = ""
  Type: string = "mob"
  texts: Texts
  welcomeText: string
  LOGO = AppComponent.LOGO
  HotelName = ""
  mobile: string = '';
  password: string = '';
  lang: string = AppComponent.language;
  showCode = false
  logoFailed = false

  constructor(public client: HttpClient, public dialog: MatDialog, public router: Router, private route: ActivatedRoute, private session: SessionService) {
    this.HotelName = AppComponent.HotelName
    this.texts = new Texts()
    this.welcomeText = this.texts.getText("welcomeTo", "ar")
    this.loadBrand()
    this.checkReservation()
  }

  // the name and the logo of the hotel, before there is a token (getLogo is open and gives only these two)
  private loadBrand() {
    if (AppComponent.HotelName && AppComponent.LOGO !== "./logo.png") { return }
    this.client.get<any>(AppComponent.apiUrlReservation + "getLogo").subscribe({
      next: (r) => {
        if (r && r.result == "success") {
          if (r.name) { this.HotelName = AppComponent.HotelName = r.name }
          if (r.logo) { this.LOGO = AppComponent.LOGO = r.logo; this.logoFailed = false }
        }
      },
      error: () => { /* the default name and logo stay */ }
    })
  }

  // the language of the guest (the same keys as the room page: localStorage "language" and AppComponent.language)
  setLang(l: string) {
    this.lang = l
    AppComponent.language = l
    try { window.localStorage.setItem("language", l) } catch (e) {}
  }

  login() {
    if (this.mobile === '' || this.password === '') {
      this.dialog.open(MessageDialogComponent, {
        data: { title: this.texts.getText("Warning", AppComponent.language), message: this.texts.getText("AllFields", AppComponent.language) }
      });
      return
    }
    let url = AppComponent.apiUrlReservation + "login"
    let params = new FormData()
    const dialogRef = this.dialog.open(LoadingDialogComponent, { disableClose: true });
    params.append("mobile", this.mobile)
    params.append("password", this.password)
    this.client.post<any>(url, params).subscribe({
      next: (result) => {
        if (result.code == 1) {
            this.session.keep(result.token)
            AppComponent.stage = result.stage || "active"
            AppComponent.activatesAt = result.activates_at || ""
            AppComponent.Reservation = new Reservation(result.reservation.id, result.reservation.RoomNumber, result.reservation.ClientId, result.reservation.Status, result.reservation.RoomOrSuite, result.reservation.MultiRooms, result.reservation.AddRoomNumber, result.reservation.AddRoomId, result.reservation.StartDate, result.reservation.Nights, result.reservation.EndDate, result.reservation.Hotel, result.reservation.BuildingNo, result.reservation.Floor, result.reservation.ClientFirstName, result.reservation.ClientLastName, result.reservation.IdType, result.reservation.IdNumber, result.reservation.MobileNumber, result.reservation.Email, result.reservation.Rating)
            AppComponent.ROOM = new ROOMCLASS()
            AppComponent.rooms = result.rooms
            AppComponent.rooms.forEach((room: any) => {
              if (room.RoomNumber == AppComponent.Reservation.RoomNumber) {
                AppComponent.ROOM = room
              }
            })
            AppComponent.suite = result.suite
            localStorage.setItem("ReservationId", AppComponent.Reservation.id.toString())
            localStorage.setItem("ClientId", AppComponent.Reservation.ClientId.toString())
            ;(AppComponent.stage == "upcoming" ? Promise.resolve() : this.session.ensureFirebase()).then(() => {
              dialogRef.close()
              this.router.navigate(['roomPage'])
            }).catch((e) => {
              dialogRef.close()
              this.dialog.open(MessageDialogComponent, { data: { title: 'Warning', message: 'The room control is not available now: ' + (e && e.message ? e.message : e) } })
            })
        }
        else {
            dialogRef.close()
            this.dialog.open(MessageDialogComponent, {
              data: { title: 'Warning', message: result.error }
            });
        }
      }, error: (error) => {
        dialogRef.close()
        this.dialog.open(MessageDialogComponent, {
          data: { title: 'Warning', message: error?.error?.error && typeof error.error.error === 'string' ? error.error.error : (error?.message || error) }
        });
      }
    })
  }
  
  checkReservation() {
    if (typeof localStorage === 'undefined') {
      return
    }
    let reservationId = localStorage.getItem("ReservationId")
    if (reservationId && this.session.restore()) {
      let url = AppComponent.apiUrlReservation + "checkReservationValidity"
      let params = new FormData()
      params.append("reservation_id", reservationId)
      this.client.post<any>(url, params).subscribe({
        next: (result) => {
          if (result.code == 1) {
            AppComponent.Reservation = new Reservation(result.reservation.id, result.reservation.RoomNumber, result.reservation.ClientId, result.reservation.Status, result.reservation.RoomOrSuite, result.reservation.MultiRooms, result.reservation.AddRoomNumber, result.reservation.AddRoomId, result.reservation.StartDate, result.reservation.Nights, result.reservation.EndDate, result.reservation.Hotel, result.reservation.BuildingNo, result.reservation.Floor, result.reservation.ClientFirstName, result.reservation.ClientLastName, result.reservation.IdType, result.reservation.IdNumber, result.reservation.MobileNumber, result.reservation.Email, result.reservation.Rating)
            AppComponent.ROOM = new ROOMCLASS()
            AppComponent.rooms = result.rooms
            AppComponent.rooms.forEach((room: any) => {
              if (room.RoomNumber == AppComponent.Reservation.RoomNumber) {
                AppComponent.ROOM = room
              }
            })
            AppComponent.suite = result.suite
            AppComponent.stage = result.stage || "active"
            AppComponent.activatesAt = result.activates_at || ""
            ;(AppComponent.stage == "upcoming" ? Promise.resolve() : this.session.ensureFirebase()).catch(() => {}).finally(() => this.router.navigate(['roomPage']))
          }
          else {
            // not 401 (that one is answered by the interceptor): the token is still good, the guest stays logged in
            // this.dialog.open(MessageDialogComponent, {
            //   data: { title: 'Warning', message: result.error }
            // });
          }
        }, error: (error) => {
          this.dialog.open(MessageDialogComponent, {
              data: { title: 'Warning', message: error }
          });
        }
      })
    }
  }

}


  // login(n: number) {
    //   let url = AppComponent.apiUrlReservation + "guestLogin"
  //   let params = new FormData()
  //   params.append("number", n.toString())
  //   console.log("ROOM NAMBER = " + n);
  //   this.client.post(url, params).subscribe({
  //     next: (result) => {
  //       console.log("login: ok")
  //       let xx = JSON.stringify(result)
  //       let x = JSON.parse(xx)
  //       if (x.result == "success") {
  //         let rr = JSON.stringify(x.reservation)
  //         let reservation = JSON.parse(rr)
  //         AppComponent.Reservation = reservation
  //         this.router.navigate(['roomPage'])
  //       }
  //       else {
  //         this.router.navigate(['loginError'], { state: { error: x.error } })
  //       }
  //     }, error: (error) => {
  //       console.log("login: ")
  //       console.log(error)
  //       this.router.navigate(['loginError'], { state: { error: error } })
  //     }
  //   })
  // }

  // getRoomData() {
  //   let url = AppComponent.apiUrlRoomsManagement + "getRoomByNumber"
  //   let params = new FormData()
  //   params.append("room_number", AppComponent.RoomNumber.toString())
  //   this.client.post<ROOMCLASS>(url, params).subscribe({
  //     next: (result) => {
  //       console.log("room data: ok")
  //       console.log(result)
  //       AppComponent.ROOM = result
  //       this.getReservation()
  //     }, error: (error) => {
  //       console.log("room data: ")
  //       console.log(error)
  //       this.router.navigate(['loginError'], { state: { error: error } })
  //     }
  //   })
  // }

  // getReservation() {
  //   if (AppComponent.ROOM.SuiteStatus == 2) {
  //     let url = AppComponent.apiUrlReservation + "getSuiteReservation"
  //     let params = new FormData()
  //     params.append("suite_number", AppComponent.ROOM.SuiteNumber.toString())
  //     params.append("reservation_id", AppComponent.ROOM.ReservationNumber)
  //     this.client.post(url, params).subscribe({
  //       next: (result) => {
  //         console.log("reservation data: ok")
  //         console.log(result)
  //         let xx = JSON.stringify(result)
  //         let x = JSON.parse(xx)
  //         if (x.result == "success") {
  //           let rr = JSON.stringify(x.reservation)
  //           let reservation = JSON.parse(rr)
  //           AppComponent.Reservation = reservation
  //           localStorage.setItem("ReservationId", AppComponent.Reservation.id.toString())
  //           this.login(AppComponent.ROOM.ReservationNumber)
  //         }
  //         else {
  //           console.log("reservation data: " + x.error)
  //           this.router.navigate(['loginError'], { state: { error: x.error } })
  //         }
  //       }, error: (error) => {
  //         console.log("reservation data: ")
  //         console.log(error)
  //         this.router.navigate(['loginError'], { state: { error: error } })
  //       }
  //     })
  //   }
  //   else {
  //     let url = AppComponent.apiUrlReservation + "getRoomReservation"
  //     let params = new FormData()
  //     params.append("room_number", AppComponent.RoomNumber.toString())
  //     params.append("reservation_id", AppComponent.ROOM.ReservationNumber)
  //     this.client.post(url, params).subscribe({
  //       next: (result) => {
  //         console.log("reservation data: ok")
  //         console.log(result)
  //         let xx = JSON.stringify(result)
  //         let x = JSON.parse(xx)
  //         if (x.result == "success") {
  //           let rr = JSON.stringify(x.reservation)
  //           let reservation = JSON.parse(rr)
  //           AppComponent.Reservation = reservation
  //           localStorage.setItem("ReservationId", AppComponent.Reservation.id.toString())
  //           localStorage.setItem("ProjectName", AppComponent.ProjectName)
  //           localStorage.setItem("RoomNumber", AppComponent.Reservation.RoomNumber.toString())
  //           localStorage.setItem("GuestName", AppComponent.Reservation.ClientFirstName + " " + AppComponent.Reservation.ClientLastName)
  //           localStorage.setItem("Start", AppComponent.Reservation.StartDate)
  //           localStorage.setItem("End", AppComponent.Reservation.EndDate)
  //           localStorage.setItem("MobileNumber", AppComponent.Reservation.MobileNumber.toString())
  //           this.login(AppComponent.ROOM.ReservationNumber)
  //         }
  //         else {
  //           console.log(x.error)
  //           this.router.navigate(['loginError'], { state: { error: x.error } })
  //         }
  //       }, error: (error) => {
  //         console.log("reservation data: ")
  //         console.log(error)
  //         this.router.navigate(['loginError'], { state: { error: error } })
  //       }
  //     })
  //   }
  // }


    //============================THIS FUNCTION FRO ROOM 106 && 1506 ========================================
  // loginFor106() {
  //   if (this.mobile === '') {
  //     this.dialog.open(MessageDialogComponent, {
  //       data: { title: this.texts.getText("Warning", AppComponent.language), message: this.texts.getText("AllFields", AppComponent.language) }
  //     });
  //     return
  //   }
  //   let url = AppComponent.apiUrlReservation + "loginFor106"
  //   let params = new FormData()
  //   const dialogRef = this.dialog.open(LoadingDialogComponent, { disableClose: true });
  //   params.append("mobile", this.mobile)
  //   this.client.post(url, params).subscribe({
  //     next: (result) => {
  //       console.log(result)
  //       let xx = JSON.stringify(result)
  //       let x = JSON.parse(xx)
  //       if (x.result == "success") {
  //         let rr = JSON.stringify(x.reservation)
  //         let reservation = JSON.parse(rr)
  //         let ro = JSON.stringify(x.room)
  //         let room = JSON.parse(ro)
  //         AppComponent.Reservation = reservation
  //         AppComponent.ROOM = room
  //         this.getReservation()
  //         dialogRef.close();
  //         this.router.navigate(['roomPage'])
  //       }
  //       else {
  //         dialogRef.close();
  //         console.log(x.error);
  //         let error = x.error
  //         this.dialog.open(MessageDialogComponent, {
  //           data: { title: 'Warning', message: error }
  //         });
  //       }
  //     }, error: (error) => {
  //       dialogRef.close();
  //       let er = error
  //       this.dialog.open(MessageDialogComponent, {
  //         data: { title: 'Warning', message: er }
  //       });
  //     }
  //   })
  // }
  // //============================THIS FUNCTION FRO ROOM 106 && 1506 ========================================
  // getReservation() {
  //   if (AppComponent.ROOM.SuiteStatus == 2) {
  //     if (typeof localStorage !== 'undefined') {
  //       localStorage.setItem("ReservationId", AppComponent.Reservation.id.toString())
  //     }
  //   }
  //   else {
  //     if (typeof localStorage !== 'undefined') {
  //       localStorage.setItem("ReservationId", AppComponent.Reservation.id.toString())
  //       localStorage.setItem("ProjectName", AppComponent.ProjectName)
  //       localStorage.setItem("RoomNumber", AppComponent.Reservation.RoomNumber.toString())
  //       localStorage.setItem("GuestName", AppComponent.Reservation.ClientFirstName + " " + AppComponent.Reservation.ClientLastName)
  //       localStorage.setItem("Start", AppComponent.Reservation.StartDate)
  //       localStorage.setItem("End", AppComponent.Reservation.EndDate)
  //       localStorage.setItem("MobileNumber", AppComponent.Reservation.MobileNumber.toString())
  //       localStorage.setItem("ClientId", AppComponent.Reservation.ClientId.toString())
  //     }
  //   }
  // }