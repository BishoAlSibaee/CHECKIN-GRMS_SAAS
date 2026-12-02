import { Component } from '@angular/core';
import { AppComponent } from '../app.component';
import { CLIENT } from '../CLIENT';
import { HttpClient } from '@angular/common/http';
import { MatDialog, MatDialogConfig } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { isEmpty } from 'rxjs';
import { ModifyClientComponent } from '../modify-client/modify-client.component';
import { AddNewClientComponent } from '../add-new-client/add-new-client.component';
import { Texts } from '../texts';
import { PageDialogService } from '../form-page/page-dialog.service';

@Component({
  selector: 'app-clients',
  templateUrl: './clients.component.html',
  styleUrls: ['./clients.component.css']
})
export class ClientsComponent {

  DarkColor
  searchMode = 0
  Search : any
  Clients:CLIENT[] = []
  TheClient:CLIENT|any
  searchClientUrl = AppComponent.apiUrlReservation + "searchClient"
  error = ""
  MyTexts: Texts
  loader = false

  constructor
  (
    private client: HttpClient, 
    public dialog: MatDialog, 
    public dd: UserDialogComponent,
    public router: Router,
    private pages: PageDialogService
  ) {
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
  }

  // the last search stays when the page comes back from the add / modify form
  private static lastSearch: { mode: number, word: any } | null = null

  ngOnInit() {
    this.setLanguage()
    if (ClientsComponent.lastSearch) {
      this.searchMode = ClientsComponent.lastSearch.mode
      this.Search = ClientsComponent.lastSearch.word
      this.search(null)
    }
  }

  async search(event:any) {
    if (!this.Search) {
      this.error = "please enter search"
      return
    }
    ClientsComponent.lastSearch = { mode: this.searchMode, word: this.Search }
    setTimeout(async ()=>{
      this.Clients = []
      let params = new FormData()
      params.append("mode", this.searchMode.toString())
      params.append("word", this.Search)
      this.loader = true
      let result = await this.client.post<any>(this.searchClientUrl,params).toPromise()
      this.loader = false
      let x = JSON.stringify(result)
      let y = JSON.parse(x)
      if (result.result == "success") {
        this.Clients = result.clients
        if (this.Clients.length == 0) {
          this.error = "no records"
        }
        else {
          this.error = ""
        }
      }
      else {
        if (typeof result.error == "object") {
          this.error = result.error.word[0]
        }
        else {
          this.error = result.error
        }
      }
    },1000)
  }


  modifyUser(client:CLIENT) {
    let d = this.pages.open(ModifyClientComponent,{ data: client, title: 'Modify Client' })
    d.afterClosed().subscribe((result)=>{
      if (result != null) {
        client = result
      } 
    })
  }

  addUser() {
    this.pages.open(AddNewClientComponent,{ title: 'Add Client' })
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  setLanguage() {
    let q = document.getElementById('clients')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 248) : null 
    let w = document.getElementById('id')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 226) : null 
    let e = document.getElementById('firstName')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 148) : null 
    let r = document.getElementById('lastName')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 149) : null 
    let u = document.getElementById('mobile')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 132) : null 
    let i = document.getElementById('email')
    i != null ? i.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 150) : null 
    let o = document.getElementById('idType')
    o != null ? o.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 144) : null
    let t = document.getElementById('idNumber') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 145) : null
    let y = document.getElementById('addadd')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 108) : null
  }

}
