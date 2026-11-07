import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { TempSetpointDialogComponent } from './temp-setpoint-dialog.component';

describe('TempSetpointDialogComponent', () => {
  let component: TempSetpointDialogComponent;
  let fixture: ComponentFixture<TempSetpointDialogComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ TempSetpointDialogComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(TempSetpointDialogComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
