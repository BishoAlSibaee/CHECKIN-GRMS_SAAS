import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SOSButtonComponent } from './sosbutton.component';

describe('SOSButtonComponent', () => {
  let component: SOSButtonComponent;
  let fixture: ComponentFixture<SOSButtonComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ SOSButtonComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SOSButtonComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
