import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder, FormGroup } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../../app.component';
import { LoadingDialogComponent } from '../loading-dialog/loading-dialog.component';
import { Texts } from '../../texts';
import { UserDialogComponent } from '../../user-dialog/user-dialog.component';

@Component({
  selector: 'app-add-building-dialog',
  templateUrl: './add-building-dialog.component.html',
  styleUrls: ['./add-building-dialog.component.css']
})
export class AddBuildingDialogComponent implements OnInit {

  form : FormGroup;
  buildingNumber:any
  static Name:any;
  buildingName:any;
  floorsNumber:any;
  DarkColor:string
  MyTexts: Texts

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<AddBuildingDialogComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) public data:any
    ) {
    this.MyTexts = new Texts()
    this.setLanguage()
    this.form = this.fb.group([]);
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
  }

  async goAddBuilding() {
    AddBuildingDialogComponent.Name = this.buildingName;
    if (this.buildingNumber == null || this.buildingNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Building Number", theMessage: "Please Enter Building Number" } })
    }
    else if (this.buildingName == null || this.buildingName == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Building Name", theMessage: "Please Enter Building Name" } })
    }
    else if (this.floorsNumber == null || this.floorsNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Number of Floors", theMessage: "Please Enter The Number Of Floors" } })
    }
    else {
      let url = AppComponent.apiUrlRoomsManagement + "addbuilding"
      let loading = this.dialog.open(LoadingDialogComponent)
      let params = new FormData()
      params.append("building_number", this.buildingNumber)
      params.append("building_name", this.buildingName)
      params.append("floors_number", this.floorsNumber)
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          let d = this.dialog.open(UserDialogComponent, { data: { title: "add success", theMessage: "building added successfully" } })
          d.afterClosed().subscribe(()=>{
            this.dialogRef.close("done")
          })
        }
        else {
          if (typeof result.error == "object") { 
          this.dialog.open(UserDialogComponent, { data: { title: "add failed", theMessage: "building add failed "+JSON.stringify(result.error).replace("{","").replace("}", "").replace("[", "").replace("]", "").replace("\"","").replace("\"","").replace("\"","").replace("\"","").replace("\"","").replace("_"," ") } })
          }
          else {
            this.dialog.open(UserDialogComponent, { data: { title: "add failed", theMessage: "building add failed "+result.error } })
          }
        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: "add failed", theMessage: "building add failed "+e } })
      }})
    }
  }

  closeDialog() {
    this.dialogRef.close()
  }

  setLanguage() {
    let x = document.getElementById('addBuilding') ;
    x != null ? x.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 80) : null
    let q = document.getElementById('enterBuildingNumber')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 81) : null
    let w = document.getElementById('enterBuildingName')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 82) : null
    let e = document.getElementById('enterFloorNumber')
    e != null ? e.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 216): null
    let r = document.getElementById('cancel') 
    r != null ? r.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 61):null
    let t = document.getElementById('add')
    t != null ? t.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 80) : null
  }

}
