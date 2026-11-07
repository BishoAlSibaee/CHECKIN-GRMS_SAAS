import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SetServerDevicesComponent } from './set-server-devices.component';

describe('SetServerDevicesComponent', () => {
  let component: SetServerDevicesComponent;
  let fixture: ComponentFixture<SetServerDevicesComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ SetServerDevicesComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SetServerDevicesComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
