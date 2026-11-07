import { HttpClient } from '@angular/common/http';
import { Component } from '@angular/core';
import { MatDialog, MatDialogConfig } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { MainPageComponent } from '../Pages/main-page/main-page.component';
import { ModifyServerdeviceControlComponent } from '../modify-serverdevice-control/modify-serverdevice-control.component';
import { SERVER_DEVICE } from '../SERVER_DEVICE';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-set-server-devices',
  templateUrl: './set-server-devices.component.html',
  styleUrls: ['./set-server-devices.component.css']
})
export class SetServerDevicesComponent {

  DarkColor:string
  Devices:SERVER_DEVICE[] = []

  constructor
  (
    public client: HttpClient,
    public router: Router,
    public dialog: MatDialog,
    public main: MainPageComponent,
  ) 
  {
    this.DarkColor = AppComponent.DarkColor
    this.getDevices()
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  getDevices () {
    let url = AppComponent.apiUrlRoomsManagement + "getServerDevices"
    this.client.get<SERVER_DEVICE[]>(url).subscribe({
      next:(result)=>{
        console.log(result)
        if (result != null) {
          this.Devices = result
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "No Devices", theMessage: "no devices registered"}})
        }
      },
      error:(e)=>{
        console.log(e)
        this.dialog.open(UserDialogComponent, { data: { title: "error", theMessage: "getting device fdailed "+e}})
      }
    })
  }

  getStatus(status:number) {
    if (status == 1) {
      return "active"
    }
    return "inactive"
  }

  updateControl(device:SERVER_DEVICE) {
    let conf = new MatDialogConfig()
    conf.width = "40%"
    conf.data = device
    let d = this.dialog.open(ModifyServerdeviceControlComponent,conf)
    d.afterClosed().subscribe((data)=>{
      if (data != null) {
        device.roomsIds = data
      }
    })
  }

  toggleActive(device:SERVER_DEVICE) {
    let url = AppComponent.apiUrlRoomsManagement + "modifyServerDeviceActive"
    let loading = this.dialog.open(LoadingDialogComponent)
    let params = new FormData()
    params.append("device_id",device.id.toString())
    if (device.status == 1) {
      params.append("new_status","0")
    }
    else if (device.status == 0) {
      params.append("new_status","1")
    }
    else {
      params.append("new_status","1")
    }
    params.append("my_token",AppComponent.MyToken)
    this.client.post<any>(url,params).subscribe({
      next:(result)=>{
        loading.close()
        if (result.result == "success") {
          this.dialog.open(UserDialogComponent, { data: { title: "Done", theMessage: "status changed successfully "}})
          this.getDevices()
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "status change failed " + result.error}})
        }
      },
      error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: "Failed", theMessage: "status change failed " + e}})
      }
    })
  }

}
