import { Component, EventEmitter, Input, Output } from '@angular/core';

@Component({
  selector: 'app-devices-button',
  templateUrl: './devices-button.component.html',
  styleUrls: ['./devices-button.component.css']
})
export class DevicesButtonComponent {

  value = 0
  icon = "./assets/image/power.gif"
  @Input() set data(value: any) {
    this.value = value.value
    this.icon = value.icon
  }
  @Output() callParentAction = new EventEmitter<any>()

  constructor() {}

  ngOnInit() {}

  runParentFunction() {
    this.callParentAction.emit()
  }

}
