import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SetCheckoutModeDurationComponent } from './set-checkout-mode-duration.component';

describe('SetCheckoutModeDurationComponent', () => {
  let component: SetCheckoutModeDurationComponent;
  let fixture: ComponentFixture<SetCheckoutModeDurationComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SetCheckoutModeDurationComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SetCheckoutModeDurationComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
