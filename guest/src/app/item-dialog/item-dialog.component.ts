import { Texts } from '../Texts';
import { AppComponent as GuestApp } from '../app.component';
import { Component, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogConfig, MatDialogRef ,MatDialogModule} from '@angular/material/dialog';
import { RESTAURANT_MENU_ITEM } from '../RESTAURANT_MENU_ITEM';
import { FACILITY } from '../FACILITY';
import { AppComponent } from '../app.component';
import { ConfermationDialogComponent } from '../confermation-dialog/confermation-dialog.component';
import { MessageDialogComponent } from '../message-dialog/message-dialog.component';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';

@Component({
  selector: 'app-item-dialog',
  templateUrl: './item-dialog.component.html',
  styleUrls: ['./item-dialog.component.css'],
  standalone:true,
  imports: [MatDialogModule,CommonModule,FormsModule]
})
export class ItemDialogComponent {
  private dialogTexts = new Texts()
  lang(): string { return GuestApp.language }
  t(key: string): string { return this.dialogTexts.getText(key, GuestApp.language) }


  Quantity:number
  Item:RESTAURANT_MENU_ITEM
  quantityColor = "white"


  constructor
  (
    @Inject(MAT_DIALOG_DATA) public data:any,
    private dialogRef: MatDialogRef<ItemDialogComponent>,
    public dialog:MatDialog,
  ) {
    this.Quantity = 0
    this.Item = data
    console.log("price "+this.Item.price +" Price "+this.Item.Price)
  }


  closeDialog() {
    this.dialogRef.close()
  }

  addItem() {
    if (this.Quantity == 0) {
      this.quantityColor = "red"
      return
    }
    this.dialogRef.close(this.Quantity)
  }

  downClick() {
    if (this.Quantity != 0) {
      this.Quantity = this.Quantity - 1
    }
  }


  upClick() { 
    if (this.Quantity != 100) {
      this.Quantity = this.Quantity + 1
    }
  }

  calculateTotal() {
    return Math.round(this.Quantity * AppComponent.unitPrice(this.Item) * 100) / 100
  }

  unitPrice() {
    return AppComponent.unitPrice(this.Item)
  }

}
