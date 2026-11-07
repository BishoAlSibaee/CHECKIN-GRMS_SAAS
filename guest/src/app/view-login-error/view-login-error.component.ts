import { Component, Inject, Input, OnDestroy } from '@angular/core';
import { AppComponent } from '../app.component';
import { ActivatedRoute, Router } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { MatDialogConfig } from '@angular/material/dialog';

@Component({
  selector: 'app-view-login-error',
  templateUrl: './view-login-error.component.html',
  styleUrls: ['./view-login-error.component.css']
})
export class ViewLoginErrorComponent implements OnDestroy {

  ProjectName:string
  static error:string = ""
  LOGO = "./assets/images/logo.png"
  HotelName = ""
  private focusListener = () => this.retryLoginOnFocus()

  constructor
  (
    private route: ActivatedRoute,
    private client:HttpClient,
    private router: Router,
    )
    {
    this.ProjectName = AppComponent.ProjectName
    this.HotelName = AppComponent.HotelName
    window.addEventListener("focus", this.focusListener)
    this.LOGO = AppComponent.ProjectVariables?.Logo || this.LOGO
  }

  ngOnInit() {
    console.log(history.state.error)
    ViewLoginErrorComponent.error = history.state.error
  }

  ngOnDestroy() {
    window.removeEventListener("focus", this.focusListener)
  }

  retryLoginOnFocus() {
    let reservationId = localStorage.getItem("ReservationId")
    if (reservationId == null) {
      return
    }
    let url = AppComponent.apiUrlReservation + "checkReservationValidity"
    let params = new FormData()
    params.append("reservation_id", reservationId)
    this.client.post<any>(url, params).subscribe({
      next: (result) => {
        if (!(result && result.code === 1)) {
          ViewLoginErrorComponent.error = result?.error
        } else {
          window.removeEventListener("focus", this.focusListener)
          this.router.navigate(['roomPage'])
        }
      }, error: (error) => {
        console.log("the check of the stay failed (ignored, likely a transient network issue): ", error)
      }
    })
  }

  static setError(e:string) {
    this.error = e
  }

  getError() {
    return ViewLoginErrorComponent.error
  }
}
