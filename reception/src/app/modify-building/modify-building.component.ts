import { HttpClient } from '@angular/common/http';
import { Component, Inject, OnInit } from '@angular/core';
import { FormBuilder, FormGroup } from '@angular/forms';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { BUILDING } from '../BUILDING';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-modify-building',
  templateUrl: './modify-building.component.html',
  styleUrls: ['./modify-building.component.css']
})
export class ModifyBuildingComponent implements OnInit {
  form: FormGroup|null
  buildingNumber:any
  buildingName:any
  MyTexts: Texts
  DarkColor:string
  BUILDING:BUILDING

  constructor
    (
      private client: HttpClient,
      private fb: FormBuilder,
      private dialogRef: MatDialogRef<ModifyBuildingComponent>,
      private dialog: MatDialog,
      @Inject(MAT_DIALOG_DATA) public data:any
    ) {
    this.data = data;
    this.MyTexts = new Texts()
    this.form = null 
    this.DarkColor = AppComponent.DarkColor
    this.BUILDING = data
  }

  ngOnInit() {
    this.setLanguage()
    this.form = this.fb.group([]);
  }

  closeDialog() {
    this.dialogRef.close()
  }

  async goAModifyBuilding() {
    if (this.buildingNumber == null || this.buildingNumber == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Building Number", theMessage: "Please Enter Building Number" } })
    }
    else if (this.buildingName == null || this.buildingName == undefined) {
      this.dialog.open(UserDialogComponent, { data: { title: "Enter Building Name", theMessage: "Please Enter Building Name" } })
    }
    else {
      let loading = this.dialog.open(LoadingDialogComponent)
      let url = AppComponent.apiUrlRoomsManagement + "modifyBuilding"
      let params = new FormData()
      params.append("building_id", this.BUILDING.id.toString())
      params.append("building_number", this.buildingNumber)
      params.append("building_name", this.buildingName)
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          let d = this.dialog.open(UserDialogComponent,{data:{title :"Done",theMessage:"Building Modified Successfuly"}})
          d.afterClosed().subscribe(()=>{
            this.dialogRef.close(1)
          })
        }
        else {
          if (typeof result.error == "object") {
            this.dialog.open(UserDialogComponent,{data:{title :"Failed",theMessage:"Building Modify Failed "+JSON.stringify(result.error).replace("{","").replace("}", "").replace("[", "").replace("]", "").replace("\"","").replace("\"","").replace("\"","").replace("\"","").replace("\"","").replace("_"," ")}})
          }
          else {
            this.dialog.open(UserDialogComponent,{data:{title :"Failed",theMessage:"Building Modify Failed "+result.error} })
          }
        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent,{data:{title :"Failed",theMessage:"Building Modify Failed "+e} })
      }})
      
    }
  }

  setLanguage() {
    let q = document.getElementById('modifyBuilding')
    q != null ? q.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 186) : null
    let w = document.getElementById('enterBuildingNumber')
    w != null ? w.innerHTML = this.MyTexts.getText(localStorage.getItem('Language'), 81) : null
    let a = document.getElementById('enterBuildingName')
    a != null ? a.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 82) : null
    let s = document.getElementById('cancel')
    s != null ? s.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 61) : null 
    let d = document.getElementById('modify')
    d != null ? d.textContent = this.MyTexts.getText(localStorage.getItem('Language'), 155):null
  }

}
