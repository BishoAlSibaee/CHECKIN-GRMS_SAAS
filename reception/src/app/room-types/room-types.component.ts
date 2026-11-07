import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogConfig } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AddRoomTypeDialogComponent } from '../Dialogs/add-room-type-dialog/add-room-type-dialog.component';
import { AppComponent } from '../app.component';
import { ConfermationDialogComponent } from '../Dialogs/confermation-dialog/confermation-dialog.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { ModifyRoomTypeDialogComponent } from '../modify-room-type-dialog/modify-room-type-dialog.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-room-types',
  templateUrl: './room-types.component.html',
  styleUrls: ['./room-types.component.css']
})
export class RoomTypesComponent implements OnInit {
  RoomTypes: any[] = [];
  getTypesUrl = AppComponent.apiUrlRoomsManagement + "getRoomTypes"
  DarkColor

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog,
      private router: Router,
  ) {
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.getRoomTypes();
  }

  async getRoomTypes() {
    let url = this.getTypesUrl
    let d = this.dialog.open(LoadingDialogComponent)
    let res = await this.client.get(url).toPromise()
    let r = JSON.stringify(res)
    let arr = JSON.parse(r)
    d.close()
    this.RoomTypes = arr
  }

  goback() {
    this.router.navigate(['mainPage']);
  }

  addRoomType() {
    let d = this.dialog.open(AddRoomTypeDialogComponent)
    d.afterClosed().subscribe(data => {
      if (data == 1) {
        localStorage.setItem("RoomsChanged", "1")
        this.dialog.open(UserDialogComponent, { data: { title: "RoomType Added", theMessage: "RoomType Added Successfully" } })
        this.getRoomTypes();
      }
      else if (data == 0) {
        this.dialog.open(UserDialogComponent, { data: { title: "RoomType Add Failed", theMessage: "RoomType Add Failed" } })
      }
      else if (data == 3) {
        this.dialog.open(UserDialogComponent, { data: { title: "RoomType Error", theMessage: "This RoomType Is Already Exists" } })
      }
      else {

      }
    });
  }

  modifyType(i:any) {
    let id = this.RoomTypes[i].id
    const conf = new MatDialogConfig()
    conf.data = id
    conf.autoFocus = true
    conf.disableClose = true
    conf.closeOnNavigation = true

    let d = this.dialog.open(ModifyRoomTypeDialogComponent, conf)
    d.afterClosed().subscribe(data => {
      if (data == 1) {
        localStorage.setItem("RoomsChanged", "1")
        this.dialog.open(UserDialogComponent, { data: { title: "RoomType Modified", theMessage: "RoomType Modified Successfully" } });
        this.getRoomTypes();
      }
      else if (data == 0) {
        this.dialog.open(UserDialogComponent, { data: { title: "RoomType Modify Failed", theMessage: "RoomType Modify Failed" } });
      }
      else if (data == 3) {
        this.dialog.open(UserDialogComponent, { data: { title: "RoomType Error", theMessage: "This RoomType Is Already Exists" } });
      }
    });

  }

  deleteType(i:any) {
    let id = this.RoomTypes[i].id;
    const conf = new MatDialogConfig();
    conf.autoFocus = true;
    conf.disableClose = true;
    conf.closeOnNavigation = true;
    const d = this.dialog.open(ConfermationDialogComponent, conf);

    d.afterClosed().subscribe(async data => {
      if (data == 1) {
        let loading = this.dialog.open(LoadingDialogComponent);
        let params = new FormData();
        params.append("room_type_id", String(id));
        params.append("my_token", AppComponent.MyToken);
        let deleted = false;
        try {
          let result: any = await this.client.post<any>(AppComponent.apiUrlRoomsManagement + "deleteroomtype", params).toPromise();
          deleted = result.result == "success";
        } catch (e) {
          deleted = false;
        }
        loading.close();
        if (deleted) {
          localStorage.setItem("RoomsChanged", "1")
          let x = this.dialog.open(UserDialogComponent, { data: { title: "RoomType Deleted", theMessage: "RoomType Deleted Successfully" } });
          x.afterClosed().subscribe(() => {
            this.getRoomTypes();
          });
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: "RoomType Deleting Failed", theMessage: "RoomType Deleting Failed" } });
        }
      }
    });
  }

}
