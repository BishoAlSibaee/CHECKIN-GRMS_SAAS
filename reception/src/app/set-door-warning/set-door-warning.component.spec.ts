import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SetDoorWarningComponent } from './set-door-warning.component';

describe('SetDoorWarningComponent', () => {
  let component: SetDoorWarningComponent;
  let fixture: ComponentFixture<SetDoorWarningComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SetDoorWarningComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SetDoorWarningComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
