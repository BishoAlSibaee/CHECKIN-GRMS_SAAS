import { ComponentFixture, TestBed } from '@angular/core/testing';

import { OutOfServiceButtonComponent } from './out-of-service-button.component';

describe('OutOfServiceButtonComponent', () => {
  let component: OutOfServiceButtonComponent;
  let fixture: ComponentFixture<OutOfServiceButtonComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ OutOfServiceButtonComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(OutOfServiceButtonComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
