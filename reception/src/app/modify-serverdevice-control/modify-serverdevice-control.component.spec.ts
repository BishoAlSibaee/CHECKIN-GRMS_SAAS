import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ModifyServerdeviceControlComponent } from './modify-serverdevice-control.component';

describe('ModifyServerdeviceControlComponent', () => {
  let component: ModifyServerdeviceControlComponent;
  let fixture: ComponentFixture<ModifyServerdeviceControlComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ModifyServerdeviceControlComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(ModifyServerdeviceControlComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
