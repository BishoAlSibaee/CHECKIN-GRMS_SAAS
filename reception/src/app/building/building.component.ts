import { HttpClient, HttpHeaders } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { MatDialog, MatDialogConfig } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { zip } from 'rxjs';
import { AddBuildingDialogComponent } from '../Dialogs/add-building-dialog/add-building-dialog.component';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { ConfermationDialogComponent } from '../Dialogs/confermation-dialog/confermation-dialog.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { ModifyBuildingComponent } from '../modify-building/modify-building.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-building',
  templateUrl: './building.component.html',
  styleUrls: ['./building.component.css']
})
export class BuildingComponent implements OnInit {
  CurrentBuildings: any[] = [];
  MyTexts: Texts
  DarkColor

  constructor

    (
      public client: HttpClient,
      public router: Router,
      public dialog: MatDialog,
      public main: MainPageComponent,
      public add: AddBuildingDialogComponent,
      public db: AngularFireDatabase,
  ) {
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.getBuildings()
  }

  async getBuildings() {
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlRoomsManagement + "getbuildings"
    let result = await this.client.get<BUILDING[]>(url).subscribe({next:(result)=>{
      loading.close()
      if (result != null) {
        this.CurrentBuildings = result
      }
      this.setLanguage()
    },error:(e)=>{
      loading.close()
    }})
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  addBuilding() {
    
    const confegDialog = new MatDialogConfig()
    confegDialog.autoFocus = true
    confegDialog.disableClose = true
    confegDialog.closeOnNavigation = true
    confegDialog.width = "40%"
    const d = this.dialog.open(AddBuildingDialogComponent, confegDialog)
    d.afterClosed().subscribe(data => {
      if (data == "done") {
        this.getBuildings()
        localStorage.setItem("RoomsChanged", "1")
      }
    });
  }

  async deleteBuilding(building:BUILDING) {
    let cDialog = this.dialog.open(ConfermationDialogComponent)
    cDialog.afterClosed().subscribe(async (data)=>{
        if (data == 1) {
          let loading = this.dialog.open(LoadingDialogComponent)
          let url = AppComponent.apiUrlRoomsManagement + "deletebuilding"
          let params = new FormData()
          params.append("building_id", building.id.toString())
          params.append("my_token", AppComponent.MyToken)
          this.client.post<any>(url,params).subscribe({next:(result)=>{
            loading.close()
            if (result.result == "success") {
              this.getBuildings()
              this.dialog.open(UserDialogComponent, { data: { title: "Building deleted", theMessage: "building deleted successfuly"}})
            }
            else {
              this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Building delete failed "+result.error}})
            }
          },error:(e)=>{
            loading.close()
            this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "Building delete failed "+e}})
          }})
          
        }
    })  
  }

  updateBuilding(building : BUILDING) {
    const conf = new MatDialogConfig();
    conf.data = building
    conf.width = '40%'
    const d = this.dialog.open(ModifyBuildingComponent, conf)
    d.afterClosed().subscribe(data => {
      if (data == 1) {
        localStorage.setItem("RoomsChanged", "1")
        this.getBuildings()
      }
    })

  }

  setLanguage() {
    let q = document.getElementById('buildings0')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 10) : null
    let w = document.getElementById('allBuildings')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 152) : null
    let e = document.getElementById('buildingNumber')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 153) : null
    let r = document.getElementById('buildingName')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 154) : null 
    let t = document.getElementById('floors')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 11) : null
    let y = document.getElementById('modify')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 155) : null
    let u = document.getElementById('delete')
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 156) : null
  }

}
