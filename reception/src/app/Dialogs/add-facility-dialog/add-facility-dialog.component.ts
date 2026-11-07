import { HttpClient } from '@angular/common/http';
import { Component, ElementRef, OnInit, ViewChild } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { AppComponent } from '../../app.component';
import { LoadingDialogComponent } from '../loading-dialog/loading-dialog.component';
import { UserDialogComponent } from '../../user-dialog/user-dialog.component';
import { Texts } from '../../texts'
import { FACILITY_TYPE } from '../../FACILITY_TYPE';

@Component({
  selector: 'app-add-facility-dialog',
  templateUrl: './add-facility-dialog.component.html',
  styleUrls: ['./add-facility-dialog.component.css']
})
export class AddFacilityDialogComponent implements OnInit {
  FacilityTypes:FACILITY_TYPE[] = []
  selectedfile: File | null = null
  TypeName:any
  Type:FACILITY_TYPE|null = null
  Name:any
  MyTexts: Texts
  HotelSide;
  RestaurantSide
  Control:any
  files:FileList|null = null
  DarkColor:string

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private dialogref: MatDialogRef<AddFacilityDialogComponent>
    ) {
    this.HotelSide = false;
    this.RestaurantSide = false;
    this.MyTexts = new Texts()
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
    this.getFacilityTypes()
  }

  async getFacilityTypes() {
    let loading = this.dialog.open(LoadingDialogComponent)
    let url = AppComponent.apiUrlFacilities + "getfacilitytypes"
    let result = await this.client.get<FACILITY_TYPE[]>(url).toPromise()
    loading.close()
    if (result != undefined) {
      this.FacilityTypes = result
      this.Type = this.FacilityTypes[0]
    }
  }

  closeDialog() {
    this.dialogref.close()
  }

  onSelectType() {
    for (let i = 0; i < this.FacilityTypes.length; i++) {
      if (this.TypeName == this.FacilityTypes[i].Name) {
        this.Type = this.FacilityTypes[i]
      }
    }
  }

  onfileselected($event:any) {
    if ($event.target.files[0] != null) {
      this.selectedfile = $event.target.files[0]
    }
  }

  async addFacility() {
    if (this.Type == null || this.Type == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'Please Select Facility Type', theMessage: '' } })
    }
    else if (this.Name == null || this.Name == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: 'Please Enter Facility Name', theMessage: '' } })
    }
    else if (this.HotelSide == false && this.RestaurantSide == false) {
      this.dialog.open(UserDialogComponent, { data: { title: 'Select Control Side', theMessage: '' } })
    }
    else if (this.selectedfile == null || this.selectedfile == undefined) {
      let theMessage = "Please Select Image File"
      let title = "No Image ..";
      this.dialog.open(UserDialogComponent, { data: { title: title, theMessage: theMessage } })
      return
    }
    else {
            if (this.HotelSide == true && this.RestaurantSide == false) {
              this.Control = 0
            }
            else if (this.HotelSide == false && this.RestaurantSide == true) {
              this.Control = 1
            }
            else if (this.HotelSide == true && this.RestaurantSide == true) {
              this.Control = 2
            }
            const formData = new FormData()
            formData.append('photo', this.selectedfile, this.selectedfile.name);
            formData.append('name', this.Name);
            formData.append('type_name', this.Type.Name);
            formData.append('type_id', this.Type.id.toString())
            formData.append("my_token", AppComponent.MyToken)
            formData.append('control', this.Control);
            let loading = this.dialog.open(LoadingDialogComponent)
            let url = AppComponent.apiUrlFacilities + "addfacility"
            this.client.post<any>(url, formData).subscribe({next:(result)=>{
              loading.close()
              if (result.result == "success") {
                let d = this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage: 'facility added successfully'}})
                d.afterClosed().subscribe(() => {
                  this.dialogref.close()
                })
              }
              else { 
                if (typeof result.error == "object") {
                  this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: 'faclity add failed '+JSON.stringify(result.error).replace("{","").replace("}", "").replace("[", "").replace("]", "").replace("\"","").replace("\"","").replace("\"","").replace("\"","").replace("\"","").replace("_"," ") } })
                } 
                else {
                  this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: 'faclity add failed '+result.error } })
                }
              }
            },error:(e)=>{
              loading.close()
              this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: 'faclity add failed '+e} })
            }})
            
    }
  }

  setLanguage() {
    let q = document.getElementById('addFacility')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 21) : null
    let w = document.getElementById('selectFacilityType')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 88) : null
    let e = document.getElementById('enterFacilityName') 
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 89) : null 
    let r = document.getElementById('controlFrom') 
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 90) : null 
    let t = document.getElementById('addFacilityImage') 
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 93) : null 
    let y = document.getElementById('cancel')
    y != null ? y.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let u = document.getElementById('add') 
    u != null ? u.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 84) : null 
  }

}
