import { HttpClient } from '@angular/common/http';
import { OrdersSearchService } from '../orders-search.service';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { Texts } from '../texts';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-search-orders-by-building',
  templateUrl: './search-orders-by-building.component.html',
  styleUrls: ['./search-orders-by-building.component.css']
})
export class SearchOrdersByBuildingComponent implements OnInit {

  selectedStartDate:any
  selectedEndDate:any
  Buildings: any[] = [];
  Rooms: any[] = [];
  Building:any
  RoomOrderStatus:any
  Orders: any[] = [];
  FacilitiesOrders: any[] = [];
  serviceordershidden = true;
  facilityordershidden = true;
  TotalOrders:any
  TotalFacilitiesOrders:any
  noOrders = true;
  StartDate: Date|any
  startTime:any
  EndDate: Date|any
  endTime:any
  DarkColor
  users:any
  MyTexts: Texts
  forPrint = true
  START:any
  END:any

  constructor
    (
      private client: HttpClient,
      private search: OrdersSearchService,
      private dialog: MatDialog,
      private router: Router,
  ) {
    this.MyTexts = new Texts()
    this.Buildings = AppComponent.Buildings;
    this.DarkColor = AppComponent.DarkColor
  }

  ngOnInit() {
    this.setLanguage()
    this.getUsers()
  }

  goback() {
    this.router.navigate(['mainPage']);
  }

  convertMillisToDateAndTime(x:any) {
    let sdate;
    if (x == 0) {
      sdate = " "
    }
    else {
      let y = parseInt(x);
      var date = new Date(y);
      sdate = date.toLocaleString();
    }
    return sdate;
  }

  makeStatus(status:any) {
    let res = "";
    if (status == 1) {
      res = "Done";
    }
    else {
      res = "Pending"
    }
    return res;
  }

  onSelectBuilding_Room($event:any) {
  }

  async getOrdersByBuilding() {
    this.Orders = [];
    this.FacilitiesOrders = [];
    if (this.selectedStartDate == null || this.selectedEndDate == null) {
      this.dialog.open(UserDialogComponent, { data: { title: "Dates", theMessage: "Please Select The Dates" } });
      return
    }
    let building: any = null;
    for (let i = 0; i < this.Buildings.length; i++) {
      if (this.Building == this.Buildings[i].buildingName) {
        building = this.Buildings[i];
      }
    }
    if (building == null) {
      this.dialog.open(UserDialogComponent, { data: { title: "Building", theMessage: "Please Select The Building" } });
      return
    }
    this.StartDate = new Date(this.selectedStartDate);
    this.startTime = this.StartDate.getTime();
    this.EndDate = new Date(this.selectedEndDate);
    this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000);
    this.START = this.StartDate.getFullYear() + "-" + (this.StartDate.getMonth() + 1) + "-" + this.StartDate.getDate()
    this.END = this.EndDate.getFullYear() + "-" + (this.EndDate.getMonth() + 1) + "-" + this.EndDate.getDate()
    if (this.StartDate > this.EndDate) {
      this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Please Make Sure That End Date Is Greater Than Start Date" } });
      return
    }
    let d = this.dialog.open(LoadingDialogComponent);
    try {
      let found = await this.search.search({ building_id: building.id }, this.startTime, this.endTime, this.RoomOrderStatus);
      this.Orders = found.orders;
      this.FacilitiesOrders = found.facilityOrders;
    } catch (error: any) {
      this.dialog.open(UserDialogComponent, { data: { title: "Search failed", theMessage: error && error.message ? error.message : "" } });
    }
    d.close();
    this.serviceordershidden = this.Orders.length == 0;
    this.TotalOrders = this.Orders.length;
    this.facilityordershidden = this.FacilitiesOrders.length == 0;
    this.TotalFacilitiesOrders = this.FacilitiesOrders.length;
    this.noOrders = this.Orders.length > 0 || this.FacilitiesOrders.length > 0;
    this.forPrint = !this.noOrders;
  }

  async getUsers() {
    this.users = await this.search.users();
  }

  getTheUser(u:any) {
    let name = undefined;
    if (u == 0) {
      name = "Pending..";
    }
    else {
      for (let i = 0; i < this.users.length; i++) {
        if (this.users[i].jobNumber == u) {
          name = this.users[i].name;
        }
      }
    }
    return name;
  }

  setBorderColor(status:any) {
    let B: string;
    if (status == 0) {
      B = "DarkRed";
    }
    else if (status == 1) {
      B = "Teal";
    }
    else {
      B = "white";
    }
    return B;
  }

  setLanguage() {

    // document.getElementById('searchOrdersByBuilding').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 203)
    // document.getElementById('selectBuilding').textContent = this.MyTexts.getText(localStorage.getItem('Language'), 121)

  }

  print() {
  //   const printContent = document.getElementById("printingArea").innerHTML;
  //   const WindowPrt = window.open('', '', 'left=0,top=0,width=2000,height=2000,toolbar=0,scrollbars=0,status=0');
  //   WindowPrt.document.write(`
  //   <html>
  //     <head>
  //       <title>Print tab</title>
  //       <style>
  //       //........Customized style.......
  //       </style>
  //     </head>
  // <body onload="window.print();window.close()">
  // ${printContent}
  // </body>
  //   </html>`
  //   );
  //   WindowPrt.document.close();
  //   WindowPrt.focus();
    //WindowPrt.print();
    //WindowPrt.close();
  }

}
