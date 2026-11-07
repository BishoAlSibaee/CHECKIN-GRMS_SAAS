import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SetCheckinModeDurationComponent } from './set-checkin-mode-duration.component';

describe('SetCheckinModeDurationComponent', () => {
  let component: SetCheckinModeDurationComponent;
  let fixture: ComponentFixture<SetCheckinModeDurationComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SetCheckinModeDurationComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SetCheckinModeDurationComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
