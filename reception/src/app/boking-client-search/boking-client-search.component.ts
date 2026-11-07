import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { CLIENT } from '../CLIENT';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-boking-client-search',
  templateUrl: './boking-client-search.component.html',
  styleUrls: ['./boking-client-search.component.css']
})
export class BokingClientSearchComponent implements OnInit {
  searchMode = 0
  Search : any
  Clients: CLIENT[] = []
  TheClient : any
  CLIENT : any
  MyTexts: Texts
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
      private dialogRef: MatDialogRef<BokingClientSearchComponent>,
  ) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  closeDialog() {
    this.dialogRef.close(null);
  }

  onSelectClient($event : Event) {
  }

  async search() {
    let url = AppComponent.apiUrlReservation + "searchClient"
    let params = new FormData()
    params.append("mode", this.searchMode.toString())
    params.append("word", this.Search)
    let d = this.dialog.open(LoadingDialogComponent)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      d.close()
      if (result.result == "success") {
        let res = JSON.stringify(result.clients)
        let arr = JSON.parse(res)
        this.Clients = []
        for (let i = 0; i < arr.length; i++) {
          this.Clients.push(arr[i]);
        }
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: "No result", theMessage: result.error } })
      }
    },error:(e)=>{
      d.close()
      this.dialog.open(UserDialogComponent, { data: { title: "No result", theMessage: e } })
    }})
    
  }
  
  select() {
    if (this.TheClient == null || this.TheClient == undefined || this.TheClient == "select client") {
      this.dialog.open(UserDialogComponent, { data: { title: "Please Select Client", theMessage: "" } })
    }
    else {
      this.dialogRef.close(this.TheClient)
    }
  }

  setLanguage() {
    let q = document.getElementById('selectSearchMode')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 136) : null
    let w = document.getElementById('enterSearchFieldll') 
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 139) : null
    let e = document.getElementById('searchBtn')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 140) : null 
    let r = document.getElementById('selectClient')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 141) : null 
    let t = document.getElementById('cancel')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null
    let y = document.getElementById('select')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 142) : null
  }

}
