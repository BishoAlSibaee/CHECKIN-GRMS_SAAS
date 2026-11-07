import { Component, EventEmitter, Input, Output } from '@angular/core';
import { AppComponent } from 'src/app/app.component';

@Component({
  selector: 'app-out-of-service-button',
  templateUrl: './out-of-service-button.component.html',
  styleUrls: ['./out-of-service-button.component.css']
})
export class OutOfServiceButtonComponent {

  oos = 0
  GrayColor = AppComponent.GrayColor
  @Input() set data(value: any) {
    this.oos = value
  }
  @Output() callParentAction = new EventEmitter();

  constructor() { }

  ngOnInit() {}

  showOOS() {
    this.callParentAction.emit()
  }
}
