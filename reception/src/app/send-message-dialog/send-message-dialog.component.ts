import { Component, Inject } from '@angular/core';
import { AppComponent } from '../app.component';
import { HttpClient } from '@angular/common/http';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Reservation } from '../Reservation';

@Component({
  selector: 'app-send-message-dialog',
  templateUrl: './send-message-dialog.component.html',
  styleUrls: ['./send-message-dialog.component.css']
})
export class SendMessageDialogComponent {

  DarkColor = AppComponent.DarkColor
  error = ""
  errorVisible = false
  reservation:Reservation
  sendMessageUrl = AppComponent.apiUrlReservation + "sendClientMessage"
  guest = ""
  QRCodeUrl:any

  constructor(private client: HttpClient,private dialogRef: MatDialogRef<SendMessageDialogComponent>,
    @Inject(MAT_DIALOG_DATA) public data : any
    , public dialog: MatDialog) {
      this.error = data.error
      this.reservation = data.reservation
      this.guest = this.reservation.ClientFirstName + " " + this.reservation.ClientLastName
  }

  ngOnInit() {
    this.setError()
    //let vvv = encodeURIComponent(AppComponent.guestSmsUrl+this.reservation.id)
    // if (this.reservation.RoomNumber == 106 || this.reservation.RoomNumber == 1506) {
    //   vvv = encodeURIComponent(AppComponent.guestSmsUrl+this.reservation.id)
    // }
    // else {
    //   vvv = encodeURIComponent(AppComponent.GuestURL)
    // }
    let vvv = encodeURIComponent(AppComponent.GuestURL)//encodeURIComponent(AppComponent.guestSmsUrl+this.reservation.id)
    this.QRCodeUrl = AppComponent.qrCodeUrl+vvv+"&size=120x120"
  }

  closeDialog() {
    this.dialogRef.close()
  }

  setError() {
    if (this.error == null || this.error == undefined || this.error == "") {
      this.errorVisible = false
      return
    }
    this.errorVisible = true
  }

  async sendMessage() 
  {
    let params = new FormData()
    params.append("reservation", this.reservation.id.toString())

    let result = await this.client.post<any>(this.sendMessageUrl,params).toPromise()
    if (result.statusCode == 201) {
      let d = this.dialog.open(UserDialogComponent, { data: { title:"Done", theMessage:"Message Send Successfully"} })
      d.afterClosed().subscribe(()=>{
        this.dialogRef.close()
      })
    }
    else {
      if (result.message != null) {
        this.error = result.message
        this.dialog.open(UserDialogComponent, { data: { title:"Error", theMessage:result.message} })
      }
      else {
        this.error = "error sending message .. please call maintenance "
        this.dialog.open(UserDialogComponent, { data: { title:"Error", theMessage:"error sending message .. please call maintenance "} })
      }
      this.setError()
    }
  }

}
