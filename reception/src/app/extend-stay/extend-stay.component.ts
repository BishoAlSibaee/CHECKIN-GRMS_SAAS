import { HttpClient } from '@angular/common/http';
import { Component, Inject } from '@angular/core';
import { AppCheck } from '@angular/fire/app-check';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { Reservation } from '../Reservation';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { Texts } from '../texts';

@Component({
  selector: 'app-extend-stay',
  templateUrl: './extend-stay.component.html',
  styleUrls: ['./extend-stay.component.css']
})
export class ExtendStayComponent {

  DarkColor
  newExpireDate=""
  reservetion:Reservation
  MyTexts: Texts

  constructor
  (
    private client: HttpClient,
    private dialog: MatDialog,
    private refDialog : MatDialogRef<ExtendStayComponent>,
    @Inject(MAT_DIALOG_DATA) public data : any
  ) 
  {
    this.DarkColor = AppComponent.DarkColor
    this.reservetion = data
    this.MyTexts = new Texts()
  }

  ngOnInit() {
    this.setLanguage()
  }

  goback() {
    this.refDialog.close()
  }


  async extend() {
    let ndate = new Date(this.newExpireDate)
    let day = ""
    if (ndate.getDate()<10) {
      day = "0"+ndate.getDate()
    }
    else {
      day = ndate.getDate().toString()
    }
    let month = ""
    if ((ndate.getMonth()+1)<10) {
      month = "0"+(ndate.getMonth()+1)
    }
    else {
      month = (ndate.getMonth()+1).toString()
    }
    let n = ndate.getFullYear() + "-" + month + "-" + day
    let url = AppComponent.apiUrlReservation + "extendStay"
    let params = new FormData()
    params.append("reservetion_id", this.reservetion.id.toString())
    params.append("new_end", n)
    let result = await this.client.post<any>(url, params).toPromise()
    if (result.result == "success") {
      let d = this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage : "Checkout updated"} })
      d.afterClosed().subscribe(()=>{
        this.reservetion.EndDate = n
        this.refDialog.close(this.reservetion)
      })
    }
    else {
      if (typeof result.error == "object") {
        this.dialog.open(UserDialogComponent, { data: { title: 'error', theMessage : result.error.new_end} })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'error', theMessage : result.error} })
      }
      
    }
  }

  setLanguage() {
    let q = document.getElementById('reservationNumber')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 250) : null
    let q1 = document.getElementById('extendReservation')
    q1 != null ? q1.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 249) : null
    let q2 = document.getElementById('clientName')
    q2 != null ? q2.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 251) : null
    let q3 = document.getElementById('checkin0')
    q3 != null ? q3.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 37) : null
    let q4 = document.getElementById('checkout0')
    q4 != null ? q4.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 39) : null
    let q5 = document.getElementById('cancel')
    q5 != null ? q5.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let q6 = document.getElementById('extend')
    q6 != null ? q6.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 249) : null
  }

}
