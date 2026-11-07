import { Component, EventEmitter, Input, Output } from '@angular/core';

@Component({
  selector: 'app-menu-button',
  templateUrl: './menu-button.component.html',
  styleUrls: ['./menu-button.component.css']
})
export class MenuButtonComponent {

  buttonTitle = ""
  @Input() set data(value:any) {
    this.buttonTitle = value
  }
  @Output() callParentAction = new EventEmitter<any>()

  constructor() {}

  ngOnInit() {}

  runParentFunction() {
    this.callParentAction.emit()
  }
}
