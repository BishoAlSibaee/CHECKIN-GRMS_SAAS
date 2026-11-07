import { Component } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { AppComponent } from '../app.component';
import { Texts } from '../Texts';

/** The guest rates his stay from 1 to 5 stars; he can change it while the stay is on. */
@Component({
  selector: 'app-rate-stay-dialog',
  standalone: true,
  imports: [MatDialogModule],
  template: `
    <div style="background-color: #001e3d;">
      <h2 mat-dialog-title style="color: #8397ac;">{{ title }}</h2>
      <mat-dialog-content style="color: white; text-align: center;">
        <div style="font-size: 40px; direction: ltr;">
          @for (star of stars; track star) {
            <span class="star" (click)="rating = star" [style.color]="star <= rating ? '#f5b301' : '#5b6b7d'" style="cursor: pointer;">&#9733;</span>
          }
        </div>
        @if (done) { <p>{{ thanks }}</p> }
        @if (failed) { <p>{{ failed }}</p> }
      </mat-dialog-content>
      <mat-dialog-actions>
        <button mat-raised-button color="primary" [disabled]="rating == 0 || sending" (click)="send()">{{ sendText }}</button>
        <button mat-raised-button (click)="close()">{{ closeText }}</button>
      </mat-dialog-actions>
    </div>
  `,
})
export class RateStayDialogComponent {
  stars = [1, 2, 3, 4, 5]
  rating = 0
  sending = false
  done = false
  failed = ''
  title = ''
  thanks = ''
  sendText = ''
  closeText = ''

  constructor(private dialogRef: MatDialogRef<RateStayDialogComponent>, private client: HttpClient) {
    const ar = AppComponent.language == 'ar'
    this.title = ar ? 'قيّم إقامتك' : 'Rate your stay'
    this.thanks = ar ? 'شكراً لك' : 'Thank you'
    this.sendText = ar ? 'إرسال' : 'Send'
    this.closeText = ar ? 'إغلاق' : 'Close'
    const current = Number(AppComponent.Reservation?.Rating)
    if (current > 0) {
      this.rating = Math.round(current)
    }
  }

  send() {
    this.sending = true
    this.failed = ''
    let params = new FormData()
    params.append('rating', this.rating.toString())
    this.client.post<any>(AppComponent.apiUrlReservation + 'rateStay', params).subscribe({
      next: (result) => {
        this.sending = false
        if (result && result.result == 'success') {
          this.done = true
          if (AppComponent.Reservation) {
            AppComponent.Reservation.Rating = result.rating
          }
        } else {
          this.failed = 'Failed'
        }
      },
      error: () => {
        this.sending = false
        this.failed = 'Failed'
      },
    })
  }

  close() {
    this.dialogRef.close()
  }
}
