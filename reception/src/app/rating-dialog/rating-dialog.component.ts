import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Translates } from '../Translates';
import { Languages } from '../Languages';
import { AppComponent } from '../app.component';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

@Component({
  selector: 'app-rating-dialog',
  templateUrl: './rating-dialog.component.html',
  styleUrls: ['./rating-dialog.component.css']
})
export class RatingDialogComponent implements OnInit {

  RoomselectedStartDate:any
  RoomselectedEndDate:any
  StartDate:any
  startTime:any
  EndDate:any
  endTime:any
  START:any
  END:any
  average = ''
  resultText = ''
  getRating = AppComponent.apiUrlReservation + "getAverageRating"

  constructor
    (
      private client: HttpClient,
      private dialog: MatDialog
    ) {

  }

  ngOnInit() {
  }

  async getPeriodRating() {

    if (this.RoomselectedStartDate == undefined || this.RoomselectedStartDate == null || this.RoomselectedEndDate == undefined || this.RoomselectedEndDate == null) {
      this.dialog.open(UserDialogComponent, { data: { title: "Select Dates", theMessage: "Please Select Dates" } });
      return
    }
    else {
      this.StartDate = new Date(this.RoomselectedStartDate);
      this.startTime = this.StartDate.getTime();
      this.EndDate = new Date(this.RoomselectedEndDate);
      this.endTime = this.EndDate.getTime() + (24 * 60 * 60 * 1000);
      this.START = this.day(this.StartDate)
      this.END = this.day(this.EndDate)
      if (this.EndDate < this.StartDate) {
        this.dialog.open(UserDialogComponent, { data: { title: "Wrong Dates", theMessage: "Start Date Must be Befor End Date" } });
      }
      else {
        let ddd = this.dialog.open(LoadingDialogComponent)
        await this.client.get<any>(this.getRating + "?start_date=" + this.START + "&end_date=" + this.END).toPromise().then(data => {
          ddd.close()
          if (data != undefined) {
            if (!(data.average > 0)) {
              this.average = ''
              this.resultText = "No Rating in This Period";
            }
            else {
              var x = (Math.round(data.average * 100) / 100).toFixed(2)
              this.average = x
              this.resultText = "The Clients Rating In This Period (" + data.count + " stays)";
            }
          }
        }, error => {
        })
      }
    }


  }

  // the server compares the dates as text: 2026-03-07, not 2026-3-7
  private day(d: Date): string {
    const two = (n: number) => (n < 10 ? "0" + n : "" + n)
    return d.getFullYear() + "-" + two(d.getMonth() + 1) + "-" + two(d.getDate())
  }

  title() { return new Translates().getTranslation('guestsRating', localStorage.getItem('Language') == '2' ? Languages.ar : Languages.en) }

}
