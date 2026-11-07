import { Component, EventEmitter, Output } from '@angular/core';

@Component({
  selector: 'app-home-button',
  templateUrl: './home-button.component.html',
  styleUrls: ['./home-button.component.css']
})
export class HomeButtonComponent {

  @Output() callParentAction = new EventEmitter<string>();

  constructor() {}

  setMainPageAfterBack() 
  {
    this.callParentAction.emit()
  }

}
