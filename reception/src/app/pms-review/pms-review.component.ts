import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Translates } from '../Translates';
import { Languages } from '../Languages';
import { AppComponent } from '../app.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

/**
 * What needs a person in the link with the PMS: the events of the PMS that GRMS refused, what GRMS could not send, the charges the PMS refused and
 * the differences found by the nightly comparison. The reception decides here (docs/pms-contract.md).
 */
@Component({
  selector: 'app-pms-review',
  templateUrl: './pms-review.component.html',
  styleUrls: ['./pms-review.component.css']
})
export class PmsReviewComponent implements OnInit {

  linked = false
  incoming: any[] = []
  outgoing: any[] = []
  charges: any[] = []
  differences: any[] = []
  loading = false

  constructor(private client: HttpClient, private dialog: MatDialog) { }

  ngOnInit() {
    this.load()
  }

  load() {
    this.loading = true
    this.client.get<any>(AppComponent.apiUrlReservation + "getPmsReview").subscribe({
      next: (result) => {
        this.loading = false
        this.linked = !!result.linked
        this.incoming = result.incoming || []
        this.outgoing = result.outgoing || []
        this.charges = result.charges || []
        this.differences = result.differences || []
      }, error: () => {
        this.loading = false
      }
    })
  }

  get empty(): boolean {
    return this.incoming.length + this.outgoing.length + this.charges.length + this.differences.length == 0
  }

  // the amount and the guest's room of a charge, from the body that was to be sent
  describe(charge: any): string {
    try {
      let body = JSON.parse(charge.payload)
      return "Room " + body.room.code + ", " + body.department + ", " + (body.total.amount / 100).toFixed(2) + " " + body.total.currency
    } catch (e) {
      return charge.department
    }
  }

  decide(kind: string, item: any, action: string) {
    let params = new FormData()
    params.append("kind", kind)
    params.append("id", item.id)
    params.append("action", action)
    if (action == "move") {
      let room = prompt("The number of the room (in GRMS) where the guest is:")
      if (!room) {
        return
      }
      params.append("room_number", room)
    }
    this.client.post<any>(AppComponent.apiUrlReservation + "reviewPmsItem", params).subscribe({
      next: (result) => {
        if (result.result != "success") {
          this.dialog.open(UserDialogComponent, { data: { title: "Not done", theMessage: result.error } })
        }
        this.load()
      }
    })
  }

  title() { return new Translates().getTranslation('pmsReview', localStorage.getItem('Language') == '2' ? Languages.ar : Languages.en) }
}
