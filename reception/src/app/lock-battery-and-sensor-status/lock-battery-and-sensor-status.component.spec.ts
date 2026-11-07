import { ComponentFixture, TestBed } from '@angular/core/testing';

import { LockBatteryAndSensorStatusComponent } from './lock-battery-and-sensor-status.component';

describe('LockBatteryAndSensorStatusComponent', () => {
  let component: LockBatteryAndSensorStatusComponent;
  let fixture: ComponentFixture<LockBatteryAndSensorStatusComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ LockBatteryAndSensorStatusComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(LockBatteryAndSensorStatusComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
