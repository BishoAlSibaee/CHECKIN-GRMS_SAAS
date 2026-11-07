import { Component, EventEmitter, Input, Output } from '@angular/core';
import { AppComponent } from 'src/app/app.component';

@Component({
  selector: 'app-preparing-required-button',
  templateUrl: './preparing-required-button.component.html',
  styleUrls: ['./preparing-required-button.component.css']
})
export class PreparingRequiredButtonComponent {

  vacantx = 0
  BlueColor = AppComponent.BlueColor
  @Input() set data (value:any) {
    this.vacantx = value
  }
  @Output() callParentAction = new EventEmitter();

  constructor() { }
  
  ngOnInit() {}

  showVacantx() {
    this.callParentAction.emit()
  }
}
