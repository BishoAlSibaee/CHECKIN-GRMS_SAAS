import { Component, EventEmitter, Input, Output } from '@angular/core';
import { AppComponent } from 'src/app/app.component';

@Component({
  selector: 'app-vacant-button',
  templateUrl: './vacant-button.component.html',
  styleUrls: ['./vacant-button.component.css']
})
export class VacantButtonComponent {


  GreenColor = AppComponent.GreenColor
  vacant = 0
  @Input() set data(value:any) {
    this.vacant = value;
  }
  @Output() callParentAction = new EventEmitter<string>(); 

  constructor
  (
    
  ) 
  {

  }

  ngOnInit() {
    if (this.data != null) {
      this.vacant = this.data
    }
  }

  showVacant() {
    this.callParentAction.emit()
  }
}
