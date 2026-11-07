import { Component, EventEmitter, Input, Output } from '@angular/core';

@Component({
  selector: 'app-services-button',
  templateUrl: './services-button.component.html',
  styleUrls: ['./services-button.component.css']
})
export class ServicesButtonComponent {

  value = 0
  icon = "./assets/image/checkout.png"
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
