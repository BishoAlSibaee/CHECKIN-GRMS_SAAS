import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AddSuiteComponent } from '../add-suite/add-suite.component';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { SUITECLASS } from '../SUITECLASS';
import { Texts } from '../texts';

@Component({
  selector: 'app-suites',
  templateUrl: './suites.component.html',
  styleUrls: ['./suites.component.css']
})
export class SuitesComponent implements OnInit {
  Buildings: any[] = [];
  Floors: any[] = [];
  Suites: any[][] = [];
  FireBaseRoom: any
  MyTexts: Texts
  DarkColor

  constructor
    (
      private router: Router,
      private dialog: MatDialog,
      private client: HttpClient,
      public db: AngularFireDatabase,
  ) {
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
    this.Buildings = AppComponent.Buildings
    this.Floors = AppComponent.Floors
    this.Suites = AppComponent.Suites
  }

  ngOnInit() {
    this.setLanguage()
    this.getSuites()
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  addSuite() {
    let d = this.dialog.open(AddSuiteComponent,{width:'40%'});
    d.afterClosed().subscribe((data) => {
      if (data == "1") {
        this.getSuites()
      }
    });
  }

  async getSuites0() {
    let loding = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlRoomsManagement + "getSuites"
    this.client.get<SUITECLASS[]>(url).subscribe({next:(result)=>{
      loding.close()
      if (result != null ) {
        //this.Suites = result
    }
    },error:(e)=>{
      loding.close()

    }})
  }

  async getSuites() {
    let data = await SUITECLASS.getSuites()
    if (data != undefined) {
      for (let i=0;i<this.Floors.length;i++) { 
        this.Suites[i] = []
        let index = 0
        for (let j=0;j<data.length;j++) {
          if (this.Floors[i].id == data[j].FloorId) {
            this.Suites[i][index] = data[j]
            index++
          }
        }
      }
    }
  }

  setLanguage() {
    let q = document.getElementById('suites')
    q != null ? q.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 14) : null
    let w = document.getElementById('addSuite')
    w != null ? w.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 127) : null
    let e = document.getElementById('allSuites')
    e != null ? e.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 209) : null
  }

}
