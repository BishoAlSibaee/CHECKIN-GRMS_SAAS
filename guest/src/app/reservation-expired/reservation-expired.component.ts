import { Component } from '@angular/core';
import { MatDialogModule } from '@angular/material/dialog';

@Component({
  selector: 'app-reservation-expired',
  templateUrl: './reservation-expired.component.html',
  styleUrls: ['./reservation-expired.component.css'],
  standalone: true,
  imports: [MatDialogModule]
})
export class ReservationExpiredComponent {

  Title:string = "Reservation Expired"
  Message:string = "Your Reservation Has Expired \n please call reception "

}
