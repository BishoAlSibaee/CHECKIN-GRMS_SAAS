import { Component, EventEmitter, Input, Output } from '@angular/core';
import { AppComponent } from 'src/app/app.component';

@Component({
  selector: 'app-sosbutton',
  templateUrl: './sosbutton.component.html',
  styleUrls: ['./sosbutton.component.css']
})
export class SOSButtonComponent {

  value:any
  RedColor = AppComponent.RedColor
  @Input() set data(data:any) {
    if (data != undefined) {
      this.value = data
    }
  }
  @Output() callParentAction = new EventEmitter();

  constructor() { }

  ngOnInit() {

  }

  showSosOrders() {
    this.callParentAction.emit()
  }
}
