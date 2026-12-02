import { HttpClient } from '@angular/common/http';
import { Component, OnInit } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Translates } from '../Translates';
import { Languages } from '../Languages';
import { AppComponent } from '../app.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';

/**
 * The reservations made for a later day (they wait for their day, the room is not occupied yet): the reception sees them, activates one when the guest
 * arrives early, or cancels it. A reservation that could not be activated at its time shows why (ActivationNote).
 */
@Component({
  selector: 'app-upcoming-reservations',
  templateUrl: './upcoming-reservations.component.html',
  styleUrls: ['./upcoming-reservations.component.css']
})
export class UpcomingReservationsComponent implements OnInit {

  reservations: any[] = []
  // with a PMS the reservations are activated and cancelled there: the list is only to look at
  linked = !!(AppComponent.ProjectVariables && AppComponent.ProjectVariables.pms_linked)
  loading = false

  constructor(private client: HttpClient, private dialog: MatDialog) { }

  ngOnInit() {
    this.load()
  }

  load() {
    this.loading = true
    this.client.get<any>(AppComponent.apiUrlReservation + "getUpcomingReservations").subscribe({
      next: (result) => {
        this.loading = false
        this.reservations = result.reservations || []
      }, error: () => {
        this.loading = false
      }
    })
  }

  rooms(r: any): string {
    let numbers = [r.RoomNumber]
    if (r.AddRoomNumber && r.AddRoomNumber != "0" && r.AddRoomNumber != "") {
      numbers = numbers.concat(String(r.AddRoomNumber).split("-"))
    }
    return numbers.join(", ")
  }

  activate(r: any) {
    this.call("activateReservation", r, "Activated", "Could not activate")
  }

  cancel(r: any) {
    if (!confirm("Cancel the reservation of " + r.ClientFirstName + " " + r.ClientLastName + " ?")) {
      return
    }
    this.call("cancelUpcomingReservation", r, "Cancelled", "Could not cancel")
  }

  private call(route: string, r: any, done: string, failed: string) {
    let params = new FormData()
    params.append("reservation_id", r.id)
    this.client.post<any>(AppComponent.apiUrlReservation + route, params).subscribe({
      next: (result) => {
        if (result.result == "success") {
          this.dialog.open(UserDialogComponent, { data: { title: done, theMessage: result.message || "" } })
        } else {
          this.dialog.open(UserDialogComponent, { data: { title: failed, theMessage: result.error } })
        }
        this.load()
      }
    })
  }

  title() { return new Translates().getTranslation('upcomingReservations', localStorage.getItem('Language') == '2' ? Languages.ar : Languages.en) }
}
