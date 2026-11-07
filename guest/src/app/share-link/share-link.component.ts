import { CommonModule } from '@angular/common';
import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { AppComponent } from '../app.component';

@Component({
  selector: 'app-share-link',
  standalone: true,
  imports: [MatDialogModule,MatCheckboxModule,FormsModule,MatFormFieldModule,CommonModule],
  templateUrl: './share-link.component.html',
  styleUrl: './share-link.component.css'
})
export class ShareLinkComponent {

  QRCodeUrl = ""

  constructor(private dialogRef: MatDialogRef<ShareLinkComponent>) {
    if (AppComponent.Reservation != null) {
      if (AppComponent.Reservation.MobileNumber != null) {
        let vvv = encodeURIComponent(AppComponent.guestUrl)
          this.QRCodeUrl = AppComponent.qrCodeUrl+vvv+"&size=120x120"
      }
    }
    else if (typeof localStorage !== 'undefined') {
        let mobile = localStorage.getItem("MobileNumber")
        if (mobile != null) {
          let vvv = encodeURIComponent(AppComponent.guestUrl+mobile)
          this.QRCodeUrl = AppComponent.qrCodeUrl+vvv+"&size=120x120"
        }
    }
    
  }

  close() {
    this.dialogRef.close()
  }
}
