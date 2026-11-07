import { ComponentFixture, TestBed } from '@angular/core/testing';

import { DevicesButtonComponent } from './devices-button.component';

describe('DevicesButtonComponent', () => {
  let component: DevicesButtonComponent;
  let fixture: ComponentFixture<DevicesButtonComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ DevicesButtonComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(DevicesButtonComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
