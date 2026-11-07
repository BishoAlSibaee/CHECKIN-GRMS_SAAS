import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { AppComponent } from '../../app.component';
import { LoadingDialogComponent } from '../loading-dialog/loading-dialog.component';
import { Texts } from '../../texts'
import { FACILITY_TYPE } from '../../FACILITY_TYPE';
import { UserDialogComponent } from '../../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-facility-type-dialog',
  templateUrl: './add-facility-type-dialog.component.html',
  styleUrls: ['./add-facility-type-dialog.component.css']
})
export class AddFacilityTypeDialogComponent implements OnInit {
  DarkColor 
  Name :any
  FacilityTypes: FACILITY_TYPE[] = []
  MyTexts: Texts
  current = true

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private dialogref: MatDialogRef<AddFacilityTypeDialogComponent>
    ) {
    this.DarkColor = AppComponent.DarkColor
    this.MyTexts = new Texts()
  }

  ngOnInit() {
    this.setLanguage()
    this.getFacilityTypes()
  }

  closeDialog() {
    this.dialogref.close()
  }

  async getFacilityTypes() {
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlFacilities + "getfacilitytypes"
    let result = await this.client.get<FACILITY_TYPE[]>(url).toPromise()
    loading.close()
    if (result != undefined) {
      this.FacilityTypes = result
    }
  }

  async addFacilityType() {
    if (this.Name == null || this.Name == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'Please Enter Facility Type', theMessage: '' } })
      return
    }

    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlFacilities + "addfacilitytype"
    let params = new FormData()
    params.append("name", this.Name)
    params.append("my_token", AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({next:(result)=>{
      loading.close()
      if (result.result == "success") {
        let d = this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage: 'facility type added successfully'}})
        d.afterClosed().subscribe(()=>{
          this.dialogref.close()
        })
      }
      else {
        this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: 'facility fype add failed '+result.error}})
      }
    },error:(e)=>{
      loading.close()
      this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: 'facility fype add failed '+e}})
    }})
    
  }

  setLanguage() {
    let q = document.getElementById('addFacilityTyp')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 20) : null
    let w = document.getElementById('currentTypes')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 94) : null 
    let e = document.getElementById('enterFacilityTypeName') 
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 95) : null 
    let r = document.getElementById('cancel')
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let t = document.getElementById('add')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null 
  }

}
