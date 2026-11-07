import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SetpointIntervalComponent } from './setpoint-interval.component';

describe('SetpointIntervalComponent', () => {
  let component: SetpointIntervalComponent;
  let fixture: ComponentFixture<SetpointIntervalComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SetpointIntervalComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SetpointIntervalComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
