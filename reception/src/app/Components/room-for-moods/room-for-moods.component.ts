import { Component, Input } from '@angular/core';
import { MoodsManagerComponent } from 'src/app/Pages/moods-manager/moods-manager.component';
import { ROOMCLASS } from 'src/app/ROOMCLASS';

@Component({
  selector: 'app-room-for-moods',
  templateUrl: './room-for-moods.component.html',
  styleUrls: ['./room-for-moods.component.css']
})
export class RoomForMoodsComponent {
  @Input() Room:ROOMCLASS|any
  @Input() Rooms:ROOMCLASS[]|any
  @Input() selectedRoom:ROOMCLASS|any
  selected:any

  ngOnInit() {
  }

  ngOnChanges() 
  {
    this.checkSelect()
  }

  checkSelect() 
  {
    if (this.Rooms != null) {
        this.selected = this.Rooms.includes(this.Room)
    }
    else if (MoodsManagerComponent.selectedRoom != null) {
      this.selected = this.Room.RoomNumber == MoodsManagerComponent.selectedRoom.RoomNumber;
    }
  }

  selectUnselect() {
    if (this.Rooms != null) {
      if (this.Rooms.includes(this.Room)) {
        for (let i=0;i<this.Rooms.length;i++) 
        {
          if (this.Rooms[i].id == this.Room.id) {
              this.Rooms.splice(i,1)
              break
          } 
        }
      }
      else {
        this.Rooms.push(this.Room)
      }
    }
    else {
      MoodsManagerComponent.selectedRoom = this.Room
    }
    this.checkSelect()
  }

}
