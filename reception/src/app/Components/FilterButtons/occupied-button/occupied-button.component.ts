import { Component, EventEmitter, Inject, Input, Output } from '@angular/core';
import { AppComponent } from 'src/app/app.component';

@Component({
  selector: 'app-occupied-button',
  templateUrl: './occupied-button.component.html',
  styleUrls: ['./occupied-button.component.css']
})
export class OccupiedButtonComponent {

  RedColor = AppComponent.RedColor
  occupied = 0
  @Input() set data(value:any) {
    this.occupied = value;
  }
  @Output() callParentAction = new EventEmitter<string>(); 
  
  constructor
  (
    
  ) 
  {

  }

  ngOnInit() {
    if (this.data != null) {
      this.occupied = this.data
    }
  }

  showOccupied() {
    this.callParentAction.emit()
  }
  
}
