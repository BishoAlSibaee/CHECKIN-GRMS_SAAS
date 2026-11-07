import { Component, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { Card } from '../Classes/Card';
import { Translates } from '../Translates';
import { AppCheck } from '@angular/fire/app-check';
import { AppComponent } from '../app.component';

@Component({
  selector: 'app-read-card-dialog',
  templateUrl: './read-card-dialog.component.html',
  styleUrls: ['./read-card-dialog.component.css']
})
export class ReadCardDialogComponent {

  
  card:Card
  translates:Translates = new Translates()
  roomNumber = ""
  checkinTime = ""
  checkoutTime = ""
  cardType = ""
  serialNumber = ""
  DarkColor = AppComponent.DarkColor

  constructor
  (
    @Inject(MAT_DIALOG_DATA) public data: any,
    private dialogRef: MatDialogRef<ReadCardDialogComponent>
  ) 
  {
    this.card = this.data.card
  }

  ngOnInit(): void {
    console.log(this.data.card)
    this.roomNumber = this.card.room_number.split(".")[2];
    this.checkinTime = this.card.checkin_time;
    this.checkoutTime = this.card.checkout_time;
    this.cardType = this.card.card_type;
    this.serialNumber = this.card.serial_number;
  }

  getText(key: string): string {
    return this.translates.getTranslation(key, localStorage.getItem("Language") || "en");
  }

  closeDialog() 
  {
    this.dialogRef.close();
  }
}
