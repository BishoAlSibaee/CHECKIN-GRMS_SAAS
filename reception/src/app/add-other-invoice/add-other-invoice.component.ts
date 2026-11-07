import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ROOMCLASS } from '../ROOMCLASS';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-other-invoice',
  templateUrl: './add-other-invoice.component.html',
  styleUrls: ['./add-other-invoice.component.css']
})
export class AddOtherInvoiceComponent implements OnInit {
  ROOM:ROOMCLASS
  InvoiceNumber : any
  InvoiceType : any
  Date : any
  Total : any
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private dialogRef: MatDialogRef<AddOtherInvoiceComponent>,
      @Inject(MAT_DIALOG_DATA) public data :any
  ) {
    this.ROOM = data
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close()
  }

  addInvoice() {
    if (this.InvoiceNumber == undefined || this.InvoiceNumber == null || this.InvoiceNumber == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "invoice number ?", theMessage: "please enter invoive number" } })
      return
    }
    if (this.InvoiceType == undefined || this.InvoiceType == null || this.InvoiceType == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "invoice number ?", theMessage: "please enter invoive number" } })
      return
    }
    if (this.Total == undefined || this.Total == null || this.Total == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "invoice number ?", theMessage: "please enter invoive number" } })
      return
    }
    if (this.Date == undefined || this.Date == null || this.Date == "") {
      this.dialog.open(UserDialogComponent, { data: { title: "date ?", theMessage: "please select date" } })
      return
    }
    let url = AppComponent.apiUrlFacilities + "addOtherInvoice"
    let Loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("room_id",this.ROOM.id)
    params.append("reservation_id",this.ROOM.ReservationNumber)
    params.append("invoice_number", this.InvoiceNumber)
    params.append("invoice_type", this.InvoiceType)
    params.append("date", this.Date)
    params.append("total", this.Total)
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      Loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "Invoices Added"}})
        d.afterClosed().subscribe(()=>{
          this.dialogRef.close()
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "invoice add failed " + result.error } })
      }
    },error:(e)=>{
      Loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "invoice add failed " + e } })
    }})
  }

  setLanguage() {
    let q = document.getElementById('addInvoiceToRoom')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 115) : null 
    let w = document.getElementById('enterInvoiceNumber')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 116) : null
    let e = document.getElementById('enterInvoiceType')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 117) : null 
    let r = document.getElementById('enterInvoiceDate')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 118) : null 
    let u = document.getElementById('total')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 119) : null 
    let t = document.getElementById('cancel') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('add')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null
  }

}
